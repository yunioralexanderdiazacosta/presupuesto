const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { parse, compileScript } = require('@vue/compiler-sfc');
const { transformSync } = require('esbuild');
const Vue = require('vue');

function loadComponent(path) {
    const filename = resolve(path);
    const descriptor = parse(readFileSync(filename, 'utf8'), { filename }).descriptor;
    const compiled = compileScript(descriptor, { id: filename, inlineTemplate: true });
    const code = transformSync(compiled.content, { format: 'cjs', loader: 'js' }).code;
    const moduleResult = { exports: {} };
    new Function('require', 'module', 'exports', code)(
        name => name === '@vueform/multiselect' ? Vue.defineComponent({ render: () => null }) : require(name),
        moduleResult,
        moduleResult.exports,
    );
    return moduleResult.exports.default;
}

const ProcessForm = loadComponent('resources/js/Components/ProductionDispatches/ProcessForm.vue');
const PendingLotWarning = loadComponent('resources/js/Components/ProductionDispatches/PendingLotWarning.vue');

global.document = { activeElement: null };

function node(type, text = '') {
    return {
        tag: type, text, children: [], parent: null, props: {}, style: {}, events: {},
        addEventListener(event, handler) { this.events[event] = handler; },
        removeEventListener(event) { delete this.events[event]; },
    };
}

const renderer = Vue.createRenderer({
    createElement: type => node(type),
    createText: text => node('#text', text),
    createComment: text => node('#comment', text),
    setText: (el, text) => { el.text = text; },
    setElementText: (el, text) => { el.text = text; el.children = []; },
    patchProp: (el, key, oldValue, value) => { el.props[key] = value; el[key] = value; },
    insert: (el, parent, anchor) => {
        if (el.parent) {
            const oldIndex = el.parent.children.indexOf(el);
            if (oldIndex >= 0) el.parent.children.splice(oldIndex, 1);
        }
        el.parent = parent;
        const index = anchor ? parent.children.indexOf(anchor) : -1;
        if (index < 0) parent.children.push(el);
        else parent.children.splice(index, 0, el);
    },
    remove: el => {
        if (el.parent) el.parent.children.splice(el.parent.children.indexOf(el), 1);
        el.parent = null;
    },
    parentNode: el => el.parent,
    nextSibling: el => el.parent?.children[el.parent.children.indexOf(el) + 1] || null,
});

function descendants(root) {
    return [root, ...root.children.flatMap(descendants)];
}

async function mount(classifications, processes = []) {
    const form = Vue.reactive({ process_id: null, process_number: '', process_date: '', kg_exported: '', kg_national: '', kg_industrial: '', kg_waste: '', lots: [], items: [] });
    const lot = { id: 1, lot_number: 'A', kg_received: 100, kg_to_process: processes.length ? 100 : 0 };
    const dispatch = { cost_centers: [{ cost_center_variety: { fruit_id: 1 } }], lots: [lot] };
    const root = node('root');
    const app = renderer.createApp(ProcessForm, { form, dispatch, lot, classifications: { 1: classifications }, dispatches: [dispatch], processes });
    const component = app.mount(root);
    await Vue.nextTick();
    await Vue.nextTick();
    return { app, root, form, component };
}

const catalog = {
    color: [{ value: 'Light' }, { value: 'Dark' }],
    caliber: [{ value: 'J' }, { value: 'XL' }],
};

test('la matriz solo con color y calibre permite escribir en todas las combinaciones', async () => {
    const { app, root, form } = await mount(catalog);
    const inputs = descendants(root).filter(el => el.tag === 'input' && el.props['aria-label']);
    assert.equal(inputs.length, 4);
    const input = inputs.find(el => el.props['aria-label'] === 'Light J kg');
    input.value = '25';
    input.events.input({ target: input });
    await Vue.nextTick();
    assert.equal(form.items.find(item => item.color_value === 'Light' && item.classification_value === 'J').kg, 25);
    app.unmount();
});

test('un proceso anterior conserva sus valores y permite habilitar el cruce', async () => {
    const process = {
        id: 55, process_number: '55', process_date: '2026-11-28', kg_exported: 60,
        allocations: [{ production_lot_id: 1, kg_to_process: 100 }],
        items: [
            { classification_type: 'caliber', classification_value: 'J', kg: 60 },
            { classification_type: 'color', classification_value: 'Light', kg: 60 },
        ],
    };
    const { app, root, form } = await mount(catalog, [process]);
    assert.equal(form.items.filter(item => item.kg === 60).length, 2);
    assert.equal(descendants(root).filter(el => el.tag === 'input' && el.props['aria-label']).length, 0);
    const button = descendants(root).find(el => el.tag === 'button' && el.text.includes('Ingresar cruce'));
    button.props.onClick();
    await Vue.nextTick();
    assert.equal(descendants(root).filter(el => el.tag === 'input' && el.props['aria-label']).length, 4);
    app.unmount();
});

test('si solo existe calibre se mantiene la entrada independiente', async () => {
    const { app, root, form } = await mount({ caliber: [{ value: 'J' }] });
    assert.equal(descendants(root).filter(el => el.tag === 'input' && el.props['aria-label']).length, 0);
    assert.equal(form.items.filter(item => item.classification_type === 'caliber').length, 1);
    app.unmount();
});

test('el aviso de kilos pendientes es rojo sin impedir guardar una matriz incompleta', async () => {
    const { app, root, form, component } = await mount(catalog);
    form.kg_exported = 100;
    form.items[0].kg = 25;
    await Vue.nextTick();

    const warning = descendants(root).find(el => el.text.includes('Faltan 75 kg por repartir.'));
    assert.ok(warning);
    assert.match(warning.props.class, /text-danger/);
    assert.equal(component.anyTypeExceeded(), false);
    assert.equal(component.emptyLegacyMatrix(), false);

    form.items[0].kg = 100;
    await Vue.nextTick();
    assert.equal(descendants(root).some(el => el.text.includes('kg por repartir.')), false);
    app.unmount();
});

test('no permite guardar si exportación, comercial, industrial y descarte no suman los kilos a proceso', async () => {
    const { app, form, component } = await mount(catalog);
    assert.equal(form.lots[0].kg, 100);

    form.kg_exported = 10;
    await Vue.nextTick();
    assert.equal(component.kgBreakdownMismatch, true);

    form.kg_exported = 60;
    form.kg_national = 30;
    form.kg_industrial = 5;
    form.kg_waste = 5;
    await Vue.nextTick();
    assert.equal(component.kgBreakdownMismatch, false);

    form.kg_waste = 6;
    await Vue.nextTick();
    assert.equal(component.kgBreakdownMismatch, true);
    app.unmount();
});

test('el aviso compara los kilos del lote con los resultados acumulados de sus procesos', async () => {
    const root = node('root');
    const lot = Vue.reactive({ kg_received: '45900.00', kg_exported: '10000.00', kg_national: 0, kg_industrial: 0, kg_waste: 0 });
    const app = renderer.createApp(PendingLotWarning, { lot });
    app.mount(root);
    await Vue.nextTick();

    let text = descendants(root).map(el => el.text).join(' ');
    assert.match(text, /Falta procesar 35\.900 kg del lote/);

    lot.kg_exported = '30000.00';
    lot.kg_national = '5000.00';
    lot.kg_industrial = '5000.00';
    lot.kg_waste = '5900.00';
    await Vue.nextTick();
    text = descendants(root).map(el => el.text).join(' ');
    assert.doesNotMatch(text, /Falta procesar/);
    app.unmount();
});
