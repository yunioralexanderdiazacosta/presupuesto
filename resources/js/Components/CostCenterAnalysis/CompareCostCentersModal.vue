<script setup>
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';

const props = defineProps({
    show: Boolean,
    costCenters: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

// Diferencia (%) a partir de la cual se resalta una fila con color
const THRESHOLD = 10;

const n = computed(() => props.costCenters.length);

function fmtNum(val, decimals = 0) {
    if (val === null || val === undefined || isNaN(val)) return '-';
    return Number(val).toLocaleString('es-CL', { maximumFractionDigits: decimals, minimumFractionDigits: decimals });
}

const money = (v) => '$' + fmtNum(v);

// ── Diferencia entre cuarteles ──
// Con 2 cuarteles: B − A (y % sobre A). Con 3 o 4: máximo − mínimo (y % sobre el mínimo).
function spread(values) {
    const nums = values.map(v => Number(v) || 0);
    if (nums.length < 2) return null;

    const max = Math.max(...nums);
    const min = Math.min(...nums);
    const abs = nums.length === 2 ? nums[1] - nums[0] : max - min;
    const base = nums.length === 2 ? nums[0] : min;
    const pct = base !== 0 ? (abs / Math.abs(base)) * 100 : null;
    const significant = pct === null ? abs !== 0 : Math.abs(pct) >= THRESHOLD;

    return { nums, max, min, abs, pct, significant };
}

// Un color por cuartel (el mismo orden que los gráficos del sistema)
const PALETTE = ['#2c7be5', '#00d27a', '#f5803e', '#6f42c1'];
const ccColor = (i) => PALETTE[i % PALETTE.length];

// Marca el valor más alto y el más bajo cuando la diferencia es relevante
function cellTones(values, higherIsBetter, neutral) {
    const sp = spread(values);
    if (!sp || neutral || !sp.significant) return values.map(() => '');
    return sp.nums.map(v => {
        if (v === sp.max) return higherIsBetter ? 'good' : 'bad';
        if (v === sp.min) return higherIsBetter ? 'bad' : 'good';
        return '';
    });
}

function diffCell(values, { fmt, diffFmt, higherIsBetter = false, neutral = false, showPct = true }) {
    const sp = spread(values);
    if (!sp || sp.abs === 0) return { text: '-', sub: '', tone: 'none', icon: '', title: '' };

    const pair = n.value === 2;
    const sign = (v) => (pair ? (v > 0 ? '+' : '−') : '');
    const text = sign(sp.abs) + (diffFmt || fmt)(Math.abs(sp.abs));
    let sub = '';
    if (showPct) sub = sp.pct === null ? 'sin base' : sign(sp.pct) + fmtNum(Math.abs(sp.pct), 1) + '%';

    let tone = 'neutral';
    if (!neutral && sp.significant) {
        tone = pair ? ((higherIsBetter ? sp.abs > 0 : sp.abs < 0) ? 'good' : 'bad') : 'info';
    }
    const icon = pair ? (sp.abs > 0 ? 'fa-arrow-up' : 'fa-arrow-down') : 'fa-arrows-alt-v';

    let title = '';
    if (!pair) {
        const names = props.costCenters.map(c => c.name);
        title = `Mayor: ${names[sp.nums.indexOf(sp.max)]} · Menor: ${names[sp.nums.indexOf(sp.min)]}`;
    }
    return { text, sub, tone, icon, title };
}

// bar: 'max' dibuja cada valor respecto del mayor de la fila; 'pct' lo dibuja como porcentaje (0-100)
function metricRow(key, label, values, opts = {}, subs = []) {
    const tones = cellTones(values, opts.higherIsBetter, opts.neutral);
    const max = Math.max(...values.map(v => Number(v) || 0), 0);
    const barFor = (v) => {
        if (!opts.bar || !v) return null;
        return opts.bar === 'pct' ? Math.min(Number(v), 100) : (max > 0 ? (Number(v) / max) * 100 : null);
    };

    return {
        type: 'metric',
        key,
        label,
        strong: !!opts.strong,
        indent: '0.75rem',
        cells: values.map((v, i) => ({
            text: opts.zeroDash && !v ? '-' : opts.fmt(v),
            muted: !!opts.zeroDash && !v,
            sub: subs[i] || '',
            tone: opts.zeroDash && !v ? '' : tones[i],
            bar: barFor(v),
        })),
        diff: diffCell(values, opts),
    };
}

// ── Árbol de costos: unión de los niveles de todos los cuarteles ──
const surfaces = computed(() => props.costCenters.map(cc => Number(cc.surface) || 0));

const tree = computed(() => {
    const root = new Map();
    const count = n.value;

    props.costCenters.forEach((cc, idx) => {
        (cc.costos_detalle || []).forEach(r => {
            const path = [
                { key: `${r.level1_id ?? 'x'}:${r.level1}`, label: r.level1 },
                { key: `${r.level2_id ?? 'x'}:${r.level2}`, label: r.level2 },
                { key: `${r.level3_id ?? 'x'}:${r.level3}`, label: r.level3 },
                { key: `p${r.product_id ?? 'x'}:${r.producto}`, label: r.producto },
            ];
            let level = root;
            let keyPath = '';
            path.forEach((p, i) => {
                keyPath += '/' + p.key;
                let node = level.get(p.key);
                if (!node) {
                    node = {
                        key: keyPath,
                        label: p.label,
                        depth: i + 1,
                        amounts: Array(count).fill(0),
                        qty: Array(count).fill(0),
                        unit: '',
                        productId: i === 3 ? r.product_id : null,
                        children: new Map(),
                    };
                    level.set(p.key, node);
                }
                node.amounts[idx] += Number(r.monto) || 0;
                node.qty[idx] += Number(r.cantidad) || 0;
                if (i === 3) node.unit = r.unidad;
                level = node.children;
            });
        });
    });

    return decorate(root);
});

// Calcula costo/ha por nodo, ordena por costo y marca si hay diferencia relevante (en el nodo o debajo)
function decorate(map) {
    return [...map.values()]
        .map(node => {
            const children = decorate(node.children);
            const perHa = node.amounts.map((a, i) => (surfaces.value[i] > 0 ? a / surfaces.value[i] : 0));
            const sp = spread(perHa);
            return {
                ...node,
                children,
                perHa,
                relevant: !!sp?.significant || children.some(c => c.relevant),
            };
        })
        .sort((a, b) => b.perHa.reduce((s, v) => s + v, 0) - a.perHa.reduce((s, v) => s + v, 0));
}

// Dosis indicadas en las órdenes ejecutadas, por cuartel y producto
const productDetail = computed(() =>
    props.costCenters.map(cc => {
        const map = new Map();
        (cc.dosis_por_orden || []).forEach(d => {
            const key = String(d.product_id);
            if (!map.has(key)) map.set(key, []);
            map.get(key).push(d);
        });
        return map;
    })
);

function productSubs(node) {
    return node.perHa.map((_, i) => {
        const doses = node.productId != null ? productDetail.value[i].get(String(node.productId)) : null;
        if (doses?.length) {
            const lines = doses.map(d => {
                const dose = d.dosis == null
                    ? 'dosis no disponible'
                    : `${Number(d.dosis).toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 4 })} ${d.unidad || 'unidad'}/${d.base}`;
                const date = d.fecha ? d.fecha.slice(0, 10).split('-').reverse().join('/') : 'fecha no disponible';
                const wetting = d.tipo_orden === 'aplicación'
                    ? ` · Moj: ${d.mojamiento_real == null ? 'no disponible' : `${fmtNum(d.mojamiento_real)} L/ha`}`
                    : '';
                return `Orden #${d.orden_id}, ${date} - ${dose}${wetting}`;
            });
            return `${doses.length} aplic.\n${lines.join('\n')}`;
        }
        if (node.qty[i] > 0 && surfaces.value[i] > 0) {
            return `${fmtNum(node.qty[i] / surfaces.value[i], 2)} ${node.unit}/ha total`.trim();
        }
        return '';
    });
}

// ── Niveles visibles ──
const expanded = ref(new Set());
const depth = ref(1);
const onlyDifferences = ref(false);
const aiLoading = ref(false);
const aiResult = ref(null);
const showAiData = ref(false);
const question = ref('');
const showAllPresence = ref(false);
const selectedCalibres = ref(new Set());

function collectKeys(nodes, maxDepth, out = new Set()) {
    nodes.forEach(node => {
        if (node.depth < maxDepth) out.add(node.key);
        collectKeys(node.children, maxDepth, out);
    });
    return out;
}

function setDepth(d) {
    depth.value = d;
    expanded.value = collectKeys(tree.value, d);
}

function toggleNode(key) {
    const next = new Set(expanded.value);
    next.has(key) ? next.delete(key) : next.add(key);
    expanded.value = next;
    depth.value = 0;
}

watch(() => props.costCenters, () => {
    setDepth(1);
    selectedCalibres.value = new Set();
    aiResult.value = null;
    showAiData.value = false;
    question.value = '';
    showAllPresence.value = false;
}, { immediate: true });

// ── Calibres agrupados: el usuario marca varios y se suman ──
const caliberKey = (value) => String(value).trim().toLowerCase();

function toggleCaliber(key) {
    const next = new Set(selectedCalibres.value);
    next.has(key) ? next.delete(key) : next.add(key);
    selectedCalibres.value = next;
}

function clearCalibres() {
    selectedCalibres.value = new Set();
}

function flatten(nodes, out) {
    nodes.forEach(node => {
        if (onlyDifferences.value && !node.relevant) return;
        out.push(node);
        if (node.children.length && expanded.value.has(node.key)) flatten(node.children, out);
    });
    return out;
}

// ── Análisis con IA ──
const confidenceClass = { alta: 'bg-success', media: 'bg-warning text-dark', baja: 'bg-secondary' };

const suggestedQuestions = [
    '¿Qué agroquímicos no están en el cuartel de mayor kg/ha?',
    'Analiza la incidencia de Dormex en el calibre',
    '¿Qué productos usó solo el cuartel con mayor calibre?',
];

// Con pregunta se muestran solo los productos que no usan todos los cuarteles, salvo que se pidan todos
const presenceRows = computed(() => {
    const rows = aiResult.value?.presencia?.productos ?? [];
    return showAllPresence.value ? rows : rows.filter(r => !r.en_todos);
});

function askSuggested(text) {
    question.value = text;
    analyzeWithAi();
}

async function analyzeWithAi() {
    aiLoading.value = true;
    try {
        const text = question.value.trim();
        const res = await axios.post(route('cost-center-analysis.ai-analysis'), {
            ids: props.costCenters.map(c => c.id),
            ...(text ? { question: text } : {}),
        });
        aiResult.value = res.data;
        showAllPresence.value = false;
    } catch (e) {
        const message = e.response?.status === 429
            ? 'Has pedido varios análisis seguidos. Espera un minuto e intenta de nuevo.'
            : e.response?.data?.errors?.question?.[0] || e.response?.data?.message || 'No se pudo generar el análisis con IA';
        Swal.fire('Error', message, 'error');
    } finally {
        aiLoading.value = false;
    }
}

// Una línea legible con los valores de cada cuartel para una diferencia detectada
function describeDifference(d) {
    const decimals = d.unidad === 'pp' ? 1 : 0;
    const suffix = d.unidad ? ` ${d.unidad}` : '';
    const values = Object.entries(d.valores)
        .map(([name, v]) => `${name}: ${typeof v === 'number' ? fmtNum(v, decimals) + suffix : v}`)
        .join(' · ');
    const pct = d.diferencia_pct !== undefined && d.diferencia_pct !== null ? ` (${fmtNum(d.diferencia_pct, 1)}%)` : '';
    const days = d.diferencia_dias ? ` (${d.diferencia_dias} días de diferencia)` : '';
    return values + pct + days;
}

// ── Filas de la tabla ──
const listText = (arr) => (arr && arr.length ? arr.join(', ') : 'Sin dato');

// Fechas 'YYYY-MM-DD' como dd/mm/aaaa, o como número de día para poder restarlas
const fmtDate = (s) => (s ? s.split('-').reverse().join('/') : 'Sin dato');
const dayNumber = (s) => Math.floor(Date.parse(`${s}T00:00:00Z`) / 86400000);
const fmtDay = (d) => fmtDate(new Date(d * 86400000).toISOString().slice(0, 10));

function textRow(key, label, values) {
    const distinct = new Set(values).size > 1;
    return {
        type: 'metric',
        key,
        label,
        indent: '0.75rem',
        cells: values.map(v => ({ text: v, muted: v === 'Sin dato', sub: '', tone: '', bar: null })),
        diff: { text: distinct ? 'Distinto' : '-', sub: '', tone: distinct ? 'info' : 'none', icon: '', title: '' },
    };
}

const rows = computed(() => {
    if (!n.value) return [];
    const ccs = props.costCenters;
    const out = [];

    out.push({ type: 'section', key: 'sec-ficha', label: 'Ficha del cuartel', icon: 'fa-id-card' });
    out.push(textRow('f-year', 'Año de plantación', ccs.map(c => listText(c.ficha?.anios_plantacion))));
    out.push(textRow('f-age', 'Edad de la plantación', ccs.map(c => (c.ficha?.edad != null ? `${c.ficha.edad} años` : 'Sin dato'))));
    out.push(textRow('f-root', 'Portainjerto', ccs.map(c => listText(c.ficha?.portainjertos))));
    out.push(textRow('f-state', 'Estado de desarrollo', ccs.map(c => listText(c.ficha?.estados_desarrollo))));

    // Cosecha según las fechas de las guías de despacho del cuartel
    out.push({ type: 'section', key: 'sec-harvest', label: 'Cosecha (según guías de despacho)', icon: 'fa-calendar-alt' });
    const harvest = ccs.map(c => c.cosecha);
    out.push(textRow('h-first', 'Inicio de cosecha', harvest.map(h => fmtDate(h?.primera_guia))));
    out.push(textRow('h-last', 'Término de cosecha', harvest.map(h => fmtDate(h?.ultima_guia))));
    out.push(metricRow('h-days', 'Duración de la cosecha', harvest.map(h => h?.dias || 0), { fmt: v => (v ? `${fmtNum(v)} días` : '-'), neutral: true }));
    if (harvest.every(h => h?.fecha_media)) {
        out.push(metricRow(
            'h-mean',
            'Fecha media (ponderada por kg)',
            harvest.map(h => dayNumber(h.fecha_media)),
            { fmt: v => fmtDay(v), diffFmt: v => `${fmtNum(v)} días`, neutral: true, showPct: false, strong: true }
        ));
    } else {
        out.push(textRow('h-mean', 'Fecha media (ponderada por kg)', harvest.map(h => fmtDate(h?.fecha_media))));
    }

    out.push({ type: 'section', key: 'sec-prod', label: 'Producción', icon: 'fa-seedling' });
    out.push(metricRow('surface', 'Superficie (ha)', ccs.map(c => c.surface), { fmt: v => fmtNum(v, 2), neutral: true }));
    out.push(metricRow('kg', 'Kg cosechados', ccs.map(c => c.kg?.total || 0), { fmt: v => fmtNum(v) + ' kg', neutral: true }));
    out.push(metricRow('kgha', 'Kg / Ha', ccs.map(c => c.kg?.per_ha || 0), { fmt: v => fmtNum(v), higherIsBetter: true, strong: true, bar: 'max' }));

    // Calibre: una fila por calibre con su % de los kg clasificados, en el orden del catálogo de cosecha
    const caliberInfo = new Map();
    ccs.forEach(cc => (cc.calibre || []).forEach(c => {
        const key = String(c.value).trim().toLowerCase();
        const current = caliberInfo.get(key);
        const orden = c.orden ?? Infinity;
        if (!current) caliberInfo.set(key, { value: c.value, orden });
        else current.orden = Math.min(current.orden, orden);
    }));
    const calibres = [...caliberInfo.values()]
        .sort((a, b) => (a.orden === b.orden ? String(a.value).localeCompare(String(b.value)) : a.orden - b.orden))
        .map(c => c.value);
    if (calibres.length) {
        out.push({
            type: 'section',
            key: 'sec-cal',
            label: 'Distribución de calibre (% de los kg clasificados)',
            icon: 'fa-chart-pie',
            hint: 'Marca varios calibres para sumarlos',
        });

        const caliberOpts = { fmt: v => fmtNum(v, 1) + '%', diffFmt: v => fmtNum(v, 1) + ' pp', neutral: true, showPct: false, zeroDash: true, bar: 'pct' };
        const foundFor = (value) => ccs.map(cc => (cc.calibre || []).find(c => caliberKey(c.value) === caliberKey(value)));

        // Suma de los calibres marcados, en el orden del catálogo
        const picked = calibres.filter(v => selectedCalibres.value.has(caliberKey(v)));
        if (picked.length) {
            const founds = picked.map(foundFor);
            const pctSum = ccs.map((_, i) => Math.round(founds.reduce((s, f) => s + (f[i]?.pct || 0), 0) * 10) / 10);
            const kgSum = ccs.map((_, i) => founds.reduce((s, f) => s + (f[i]?.kg || 0), 0));
            out.push({
                ...metricRow('cal-group', `Suma: ${picked.join(' + ')}`, pctSum, { ...caliberOpts, strong: true }, kgSum.map(kg => (kg ? fmtNum(kg) + ' kg' : ''))),
                groupRow: true,
            });
        }

        calibres.forEach(value => {
            const found = foundFor(value);
            const key = caliberKey(value);
            out.push({
                ...metricRow(
                    `cal-${value}`,
                    String(value),
                    found.map(f => f?.pct || 0),
                    caliberOpts,
                    found.map(f => (f ? fmtNum(f.kg) + ' kg' : ''))
                ),
                selectable: true,
                caliberKey: key,
                selected: selectedCalibres.value.has(key),
            });
        });
    }

    // Costos: totales y árbol Nivel 1 > 2 > 3 > producto
    out.push({ type: 'section', key: 'sec-cost', label: 'Costo por hectárea', icon: 'fa-dollar-sign' });
    const totalsHa = ccs.map((_, i) => tree.value.reduce((s, node) => s + node.perHa[i], 0));
    const totals = ccs.map((_, i) => tree.value.reduce((s, node) => s + node.amounts[i], 0));
    out.push(metricRow('cost-total-ha', 'Costo total / Ha', totalsHa, { fmt: money, strong: true, bar: 'max' }));
    out.push(metricRow('cost-total', 'Costo total', totals, { fmt: money, neutral: true }));

    // Costo por kg = costo total ÷ kg cosechados; sin kg en algún cuartel no es comparable
    const costPerKg = ccs.map((c, i) => (c.kg?.total > 0 ? totals[i] / c.kg.total : 0));
    const kgRow = metricRow('cost-per-kg', 'Costo por kg', costPerKg, { fmt: v => '$' + fmtNum(v, 0), zeroDash: true, strong: true, bar: 'max' });
    if (costPerKg.some(v => !v)) {
        kgRow.cells.forEach(c => { c.tone = ''; });
        kgRow.diff = { text: '-', sub: 'sin kg en algún cuartel', tone: 'none', icon: '', title: '' };
    }
    out.push(kgRow);

    flatten(tree.value, []).forEach(node => {
        const isProduct = node.depth === 4;
        const row = metricRow(
            node.key,
            node.label,
            node.perHa,
            { fmt: money, zeroDash: true, bar: node.depth === 1 ? 'max' : null },
            isProduct ? productSubs(node) : []
        );
        out.push({
            ...row,
            type: 'node',
            depth: node.depth,
            expandable: node.children.length > 0,
            isOpen: expanded.value.has(node.key),
            indent: `${0.75 + (node.depth - 1) * 1.5}rem`,
        });
    });

    return out;
});

const hasCostRows = computed(() => tree.value.length > 0);

const diffHeader = computed(() => {
    if (n.value === 2) return `${props.costCenters[1].name} vs ${props.costCenters[0].name}`;
    return 'Diferencia (máx − mín)';
});

const levelButtons = [
    { depth: 1, label: 'Nivel 1' },
    { depth: 2, label: 'Nivel 2' },
    { depth: 3, label: 'Nivel 3' },
    { depth: 4, label: 'Productos' },
];

function rowClass(row) {
    return {
        'row-strong': row.strong,
        'row-group': row.groupRow,
        'row-selected': row.selected,
        'row-l1': row.depth === 1,
        'row-l2': row.depth === 2,
        'row-l3': row.depth === 3,
        'row-l4': row.depth === 4,
    };
}
</script>

<template>
    <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,0.35);" v-if="show">
        <div class="modal-dialog modal-fullscreen-lg-down" style="max-width: 1400px; width: 95%;">
            <div class="modal-content" style="background-color: #f8f9fa;">
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title d-flex align-items-center">
                        <i class="fas fa-balance-scale-right text-primary me-2 fs-8"></i>
                        Comparación de Cuarteles
                    </h5>
                    <button type="button" class="btn-close" @click="emit('close')"></button>
                </div>
                <div class="modal-body" style="max-height: 80vh; overflow-y: auto;">
                    <div class="compare-toolbar d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="small text-muted"><i class="fas fa-layer-group me-1"></i>Ver costos hasta:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <button
                                v-for="b in levelButtons"
                                :key="b.depth"
                                type="button"
                                class="btn btn-falcon-default btn-sm"
                                :class="{ active: depth === b.depth }"
                                @click="setDepth(b.depth)"
                            >{{ b.label }}</button>
                        </div>
                        <div class="form-check form-switch ms-md-3 mb-0">
                            <input id="compare-only-diff" v-model="onlyDifferences" type="checkbox" class="form-check-input" />
                            <label for="compare-only-diff" class="form-check-label small">Solo diferencias de {{ THRESHOLD }}% o más</label>
                        </div>
                        <button
                            type="button"
                            class="btn btn-falcon-default btn-sm ms-auto"
                            :disabled="aiLoading"
                            @click="analyzeWithAi"
                        >
                            <span v-if="aiLoading" class="fas fa-spinner fa-spin me-1"></span>
                            <span v-else class="fas fa-robot me-1"></span>
                            {{ aiLoading ? 'Analizando...' : (question.trim() ? 'Preguntar a la IA' : (aiResult ? 'Analizar de nuevo con IA' : 'Analizar con IA')) }}
                        </button>
                    </div>

                    <!-- Pregunta opcional para la IA -->
                    <div class="mb-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fas fa-comment-dots text-primary"></i></span>
                            <input
                                v-model="question"
                                type="text"
                                maxlength="300"
                                class="form-control"
                                placeholder="Pregunta algo sobre estos cuarteles (opcional). Si la dejas vacía, se hace el análisis general."
                                :disabled="aiLoading"
                                @keydown.enter.prevent="!aiLoading && analyzeWithAi()"
                            />
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                            <span class="small text-muted me-1">Sugeridas:</span>
                            <button
                                v-for="q in suggestedQuestions"
                                :key="q"
                                type="button"
                                class="btn btn-falcon-default btn-sm py-0 px-2"
                                style="font-size: 0.75rem;"
                                :disabled="aiLoading"
                                @click="askSuggested(q)"
                            >{{ q }}</button>
                        </div>
                    </div>

                    <!-- Resultado del análisis con IA -->
                    <div v-if="aiResult" class="card compare-card mb-3">
                        <div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">
                            <h6 class="mb-0"><i class="fas fa-robot me-2 text-primary"></i>Análisis con IA</h6>
                            <span class="badge bg-light text-dark border fw-normal">Son hipótesis, no conclusiones</span>
                        </div>
                        <div class="card-body py-2">
                            <div v-if="aiResult.analysis.respuesta" class="alert alert-primary py-2 mb-2">
                                <div class="small fw-semibold mb-1"><i class="fas fa-comment-dots me-1"></i>Respuesta</div>
                                {{ aiResult.analysis.respuesta }}
                            </div>
                            <p v-if="aiResult.analysis.resumen" class="mb-2 fw-semibold">{{ aiResult.analysis.resumen }}</p>

                            <div v-for="(h, i) in aiResult.analysis.hallazgos" :key="i" class="finding p-2 mb-2">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold">{{ h.titulo }}</span>
                                    <span v-if="h.tipo" class="badge bg-light text-dark border fw-normal text-capitalize">{{ h.tipo }}</span>
                                </div>
                                <ul v-if="h.evidencia.length" class="mb-1 ps-3 small">
                                    <li v-for="(e, j) in h.evidencia" :key="j">{{ e }}</li>
                                </ul>
                                <div v-for="(hyp, k) in h.hipotesis" :key="k" class="small mb-1">
                                    <span class="badge me-1" :class="confidenceClass[hyp.confianza]">Confianza {{ hyp.confianza }}</span>
                                    {{ hyp.texto }}
                                </div>
                                <div v-if="h.dato_faltante" class="small text-muted fst-italic">
                                    <i class="fas fa-search me-1"></i>Para confirmarlo faltaría: {{ h.dato_faltante }}
                                </div>
                            </div>

                            <div v-if="aiResult.presencia?.productos?.length" class="mb-2">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="small fw-semibold"><i class="fas fa-vial me-1"></i>Agroquímicos y fertilizantes por cuartel <span class="text-muted fw-normal">(cálculo exacto del sistema)</span></span>
                                    <div class="form-check form-switch mb-0">
                                        <input id="presence-all" v-model="showAllPresence" type="checkbox" class="form-check-input" />
                                        <label for="presence-all" class="form-check-label small">Mostrar también los que usan todos</label>
                                    </div>
                                </div>
                                <div class="table-responsive border rounded" style="max-height: 260px; overflow-y: auto;">
                                    <table class="table table-sm table-striped align-middle mb-0 small">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th>Producto</th>
                                                <th>Tipo</th>
                                                <th v-for="label in aiResult.presencia.cuarteles" :key="label" class="text-center">
                                                    {{ label }}
                                                    <i v-if="label === aiResult.presencia.referencias.mayor_kg_ha" class="fas fa-star text-warning ms-1" title="Mayor kg/ha"></i>
                                                    <i v-if="label === aiResult.presencia.referencias.mayor_pct_2j_o_mayor" class="fas fa-gem text-info ms-1" title="Mayor % de calibre 2J o mayor"></i>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="row in presenceRows" :key="row.tipo + row.producto">
                                                <td class="text-capitalize">{{ row.producto }}</td>
                                                <td class="text-muted">{{ row.tipo }}</td>
                                                <td v-for="label in aiResult.presencia.cuarteles" :key="label" class="text-center">
                                                    <span v-if="row.valores[label] > 0" class="text-success"><i class="fas fa-check fa-xs me-1"></i>{{ row.valores[label] }}</span>
                                                    <span v-else class="text-danger fw-bold">—</span>
                                                </td>
                                            </tr>
                                            <tr v-if="!presenceRows.length">
                                                <td :colspan="2 + aiResult.presencia.cuarteles.length" class="text-center text-muted py-2">Todos los cuarteles usaron los mismos productos.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <small class="text-muted"><i class="fas fa-star text-warning"></i> mayor kg/ha · <i class="fas fa-gem text-info"></i> mayor % de calibre 2J o mayor · el número es la cantidad de aplicaciones.</small>
                            </div>

                            <div v-if="aiResult.analysis.advertencias.length" class="alert alert-warning py-2 small mb-2">
                                <div v-for="(a, i) in aiResult.analysis.advertencias" :key="i">
                                    <i class="fas fa-exclamation-triangle me-1"></i>{{ a }}
                                </div>
                            </div>

                            <button
                                v-if="aiResult.diferencias.length"
                                type="button"
                                class="btn btn-link btn-sm p-0 text-decoration-none"
                                @click="showAiData = !showAiData"
                            >
                                <i class="fas fa-chevron-right fa-xs me-1" :class="{ 'fa-rotate-90': showAiData }"></i>
                                Ver las diferencias que se analizaron ({{ aiResult.diferencias.length }})
                            </button>
                            <ul v-if="showAiData" class="small mt-1 mb-0 ps-3" style="max-height: 220px; overflow-y: auto;">
                                <li v-for="(d, i) in aiResult.diferencias" :key="i">
                                    <strong>{{ d.concepto }}</strong> — {{ describeDifference(d) }}
                                </li>
                            </ul>

                            <small class="text-muted d-block mt-2">
                                Los números los calcula el sistema; la IA solo los interpreta. Se envían únicamente datos agregados de producción y costos de los cuarteles seleccionados (sin proveedores ni facturas), y el texto de tu pregunta si la escribes.
                            </small>
                        </div>
                    </div>

                    <div class="card compare-card table-card mb-2">
                    <table class="table table-sm align-middle mb-0 compare-table">
                        <thead>
                            <tr>
                                <th class="concept-col">Concepto</th>
                                <th v-for="(cc, i) in costCenters" :key="cc.id" class="text-end cc-head" :style="{ borderTopColor: ccColor(i) }">
                                    <div class="fw-bold d-flex align-items-center justify-content-end gap-1">
                                        <span class="cc-dot" :style="{ background: ccColor(i) }"></span>{{ cc.name }}
                                    </div>
                                    <div class="cc-meta">
                                        {{ cc.fruit_name }} · {{ cc.variety_name }}<span v-if="cc.branch_name"> · {{ cc.branch_name }}</span>
                                    </div>
                                </th>
                                <th class="text-end diff-col">
                                    <div class="fw-bold">Diferencia</div>
                                    <div class="cc-meta">{{ diffHeader }}</div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="row in rows" :key="row.key">
                                <tr v-if="row.type === 'section'" class="section-row">
                                    <td :colspan="costCenters.length + 2">
                                        <span class="section-icon"><i class="fas" :class="row.icon"></i></span>{{ row.label }}
                                        <span v-if="row.hint" class="section-hint">{{ row.hint }}</span>
                                    </td>
                                </tr>
                                <tr v-else :class="rowClass(row)">
                                    <td :style="{ paddingLeft: row.indent }" class="label-cell">
                                        <input
                                            v-if="row.selectable"
                                            type="checkbox"
                                            class="form-check-input cal-check"
                                            :checked="row.selected"
                                            :aria-label="`Sumar calibre ${row.label}`"
                                            @change="toggleCaliber(row.caliberKey)"
                                        />
                                        <template v-if="row.groupRow">
                                            <i class="fas fa-layer-group me-2 text-primary"></i>
                                        </template>
                                        <template v-if="row.type === 'node'">
                                            <button
                                                v-if="row.expandable"
                                                type="button"
                                                class="toggle-btn"
                                                :class="{ open: row.isOpen }"
                                                @click="toggleNode(row.key)"
                                            >
                                                <i class="fas fa-chevron-right"></i>
                                            </button>
                                            <span v-else class="toggle-spacer"></span>
                                        </template>
                                        {{ row.label }}
                                        <button v-if="row.groupRow" type="button" class="clear-btn" title="Quitar selección" @click="clearCalibres">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                    <td v-for="(c, i) in row.cells" :key="i" class="text-end value-cell">
                                        <span class="val" :class="[c.tone ? 'val-' + c.tone : '', { 'val-muted': c.muted }]">{{ c.text }}</span>
                                        <div v-if="c.bar !== null" class="mini-bar"><span :style="{ width: c.bar + '%', background: ccColor(i) }"></span></div>
                                        <div v-if="c.sub" class="cell-sub">{{ c.sub }}</div>
                                    </td>
                                    <td class="text-end diff-cell" :title="row.diff.title">
                                        <span class="diff-pill" :class="'tone-' + row.diff.tone">
                                            <i v-if="row.diff.icon && row.diff.tone !== 'none'" class="fas me-1" :class="row.diff.icon"></i>{{ row.diff.text }}
                                        </span>
                                        <div v-if="row.diff.sub" class="cell-sub">{{ row.diff.sub }}</div>
                                    </td>
                                </tr>
                            </template>
                            <tr v-if="!hasCostRows">
                                <td :colspan="costCenters.length + 2" class="text-center text-muted fst-italic py-3">
                                    Sin costos registrados en los cuarteles seleccionados
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>

                    <div class="legend small text-muted">
                        <span class="legend-item"><span class="val val-good">Verde</span> costo más bajo / más kg por hectárea</span>
                        <span class="legend-item"><span class="val val-bad">Rojo</span> costo más alto / menos kg por hectárea</span>
                        <span class="legend-item">Se marca solo si la diferencia es de {{ THRESHOLD }}% o más</span>
                        <span class="legend-item">
                            <i class="fas fa-info-circle me-1"></i>Con 2 cuarteles la diferencia es <strong>{{ costCenters[1]?.name }} − {{ costCenters[0]?.name }}</strong>; con 3 o 4, mayor − menor (pasa el mouse para ver cuáles).
                        </span>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top">
                    <button type="button" class="btn btn-falcon-default btn-sm" @click="emit('close')">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Contenedores */
.compare-toolbar {
    background: #fff;
    border: 1px solid #e3e8f0;
    border-radius: 0.5rem;
    padding: 0.5rem 0.75rem;
}
.compare-card {
    border: 1px solid #e3e8f0;
    border-radius: 0.6rem;
    box-shadow: 0 2px 8px rgba(18, 38, 63, 0.06);
}
.table-card {
    overflow: clip;
}
.finding {
    background: #f7f9fc;
    border: 1px solid #e3e8f0;
    border-left: 4px solid #2c7be5;
    border-radius: 0.4rem;
}

/* Tabla */
.compare-table {
    font-size: 0.8125rem;
    --bs-table-bg: transparent;
}
.compare-table th,
.compare-table td {
    border: 0;
    border-bottom: 1px solid #edf1f7;
    padding: 0.5rem 0.75rem;
}
.compare-table thead th {
    position: sticky;
    top: 0;
    z-index: 3;
    background: #fff;
    border-top: 3px solid #e3e8f0;
    border-bottom: 1px solid #d8e0ec;
    vertical-align: bottom;
    padding-top: 0.6rem;
}
.compare-table .concept-col {
    min-width: 270px;
    color: #5e6e82;
    text-transform: uppercase;
    font-size: 0.7rem;
    letter-spacing: 0.04em;
}
.compare-table .diff-col {
    min-width: 160px;
    background: #f7f9fc;
    border-left: 1px solid #e3e8f0;
}
.cc-dot {
    display: inline-block;
    width: 0.6rem;
    height: 0.6rem;
    border-radius: 50%;
}
.cc-meta {
    font-size: 0.7rem;
    font-weight: 400;
    color: #748194;
}
.compare-table tbody tr:not(.section-row):hover td {
    background: #f3f7ff;
}

/* Encabezados de sección */
.section-row td {
    background: #eef3fb;
    border-left: 4px solid #2c7be5;
    border-bottom: 1px solid #d8e0ec;
    color: #344050;
    font-weight: 700;
    font-size: 0.72rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    padding: 0.55rem 0.75rem;
}
.section-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.5rem;
    height: 1.5rem;
    margin-right: 0.5rem;
    border-radius: 50%;
    background: #2c7be5;
    color: #fff;
    font-size: 0.65rem;
}

/* Jerarquía de costos */
.label-cell {
    white-space: nowrap;
    color: #344050;
}
.row-strong .label-cell,
.row-strong .val {
    font-weight: 700;
}
.row-l1 td {
    background: #f7f9fc;
}
.row-l1 .label-cell {
    font-weight: 700;
}
.row-l2 .label-cell {
    font-weight: 600;
}
.row-l4 td {
    font-size: 0.76rem;
    background: #fcfdff;
}
.row-l4 .label-cell {
    color: #5e6e82;
}
.toggle-btn {
    width: 1.35rem;
    height: 1.35rem;
    margin-right: 0.35rem;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: #e8eef7;
    color: #5e6e82;
    font-size: 0.6rem;
    line-height: 1;
    transition: background 0.15s, transform 0.15s;
}
.toggle-btn:hover {
    background: #d3e1f7;
    color: #2c7be5;
}
.toggle-btn.open {
    transform: rotate(90deg);
    background: #2c7be5;
    color: #fff;
}
.toggle-spacer {
    display: inline-block;
    width: 1.7rem;
}
.cal-check {
    margin: 0 0.6rem 0 0;
    vertical-align: middle;
    cursor: pointer;
}
.row-selected td {
    background: #f0f6ff;
}
.row-group td {
    background: #fff8e6;
    border-top: 1px solid #f2d98a;
    border-bottom: 1px solid #f2d98a;
}
.clear-btn {
    width: 1.3rem;
    height: 1.3rem;
    margin-left: 0.5rem;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: #f2d98a;
    color: #7a5b00;
    font-size: 0.6rem;
    line-height: 1;
}
.clear-btn:hover {
    background: #e6c35c;
}
.section-hint {
    margin-left: 0.75rem;
    font-weight: 400;
    font-size: 0.7rem;
    letter-spacing: 0;
    text-transform: none;
    color: #748194;
}

/* Valores */
.value-cell .val,
.legend .val {
    display: inline-block;
    padding: 0.05rem 0.55rem;
    border-radius: 999px;
    font-variant-numeric: tabular-nums;
}
.val-good {
    background: rgba(0, 210, 122, 0.14);
    color: #00864e;
    font-weight: 600;
}
.val-bad {
    background: rgba(230, 55, 87, 0.12);
    color: #c4254a;
    font-weight: 600;
}
.val-muted {
    color: #b6c1d2;
}
.cell-sub {
    margin-top: 1px;
    font-size: 0.68rem;
    color: #748194;
    white-space: pre-line;
}
.mini-bar {
    width: 100%;
    max-width: 120px;
    height: 4px;
    margin: 4px 0 0 auto;
    border-radius: 4px;
    background: #edf1f7;
    overflow: hidden;
}
.mini-bar span {
    display: block;
    height: 100%;
    border-radius: 4px;
}

/* Columna de diferencia */
.compare-table .diff-cell {
    background: #f7f9fc;
    border-left: 1px solid #e3e8f0;
}
.diff-pill {
    display: inline-block;
    padding: 0.1rem 0.6rem;
    border-radius: 999px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
.tone-good {
    background: rgba(0, 210, 122, 0.16);
    color: #00864e;
}
.tone-bad {
    background: rgba(230, 55, 87, 0.14);
    color: #c4254a;
}
.tone-info {
    background: rgba(44, 123, 229, 0.14);
    color: #1f5fbf;
}
.tone-neutral {
    background: #eef1f6;
    color: #5e6e82;
}
.tone-none {
    color: #b6c1d2;
    font-weight: 400;
}

/* Leyenda */
.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem 1.25rem;
    padding: 0.25rem 0.25rem 0;
}
.legend-item {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
</style>
