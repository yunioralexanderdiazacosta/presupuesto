<script setup>
import { computed } from 'vue';
import ExportExcelButton from '@/Components/ExportExcelButton.vue';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    catalog: { type: Array, default: () => [] },
    fruitId: { type: [String, Number], default: '' },
});

const norm = value => String(value ?? '').trim().toLowerCase();
const fmt = value => Number(value || 0).toLocaleString('es-CL', { maximumFractionDigits: 2 });
const entries = computed(() => props.rows.flatMap(row => row.color_caliber || []));

function values(type) {
    const result = new Map();
    props.catalog.filter(c => String(c.fruit_id) === String(props.fruitId) && c.type === type)
        .forEach(c => result.set(norm(c.value), c.value));
    entries.value.forEach(item => {
        const value = item[type];
        if (value && !result.has(norm(value))) result.set(norm(value), value);
    });
    return [...result.entries()].map(([key, label]) => ({ key, label }));
}

const colors = computed(() => values('color'));
const calibers = computed(() => values('caliber'));
const cells = computed(() => {
    const result = new Map();
    entries.value.forEach(item => {
        const key = JSON.stringify([norm(item.color), norm(item.caliber)]);
        result.set(key, (result.get(key) || 0) + Number(item.kg || 0));
    });
    return result;
});
const kg = (color, caliber) => cells.value.get(JSON.stringify([color, caliber])) || 0;
const rowTotal = color => calibers.value.reduce((sum, caliber) => sum + kg(color, caliber.key), 0);
const colTotal = caliber => colors.value.reduce((sum, color) => sum + kg(color.key, caliber), 0);
const total = computed(() => colors.value.reduce((sum, color) => sum + rowTotal(color.key), 0));
const exported = computed(() => props.rows.reduce((sum, row) => sum + Number(row.kg_exported || 0), 0));
const withoutCross = computed(() => Math.max(0, exported.value - total.value));
const excelHeaders = computed(() => [
    { label: 'Color', key: 'color' },
    ...calibers.value.map((c, i) => ({ label: c.label, key: `c${i}`, type: 'number' })),
    { label: 'Total kg', key: 'total', type: 'number' },
]);
const excelData = computed(() => [
    ...colors.value.map(color => ({
        color: color.label,
        ...Object.fromEntries(calibers.value.map((caliber, i) => [`c${i}`, kg(color.key, caliber.key)])),
        total: rowTotal(color.key),
    })),
    {
        color: 'Total',
        ...Object.fromEntries(calibers.value.map((caliber, i) => [`c${i}`, colTotal(caliber.key)])),
        total: total.value,
    },
]);
</script>

<template>
    <div v-if="colors.length && calibers.length" class="card border mt-4">
        <div class="card-header py-2 d-flex justify-content-between align-items-center gap-2">
            <h6 class="mb-0"><i class="fas fa-th me-2"></i>Cruce color y calibre</h6>
            <ExportExcelButton v-if="total > 0" :data="excelData" :headers="excelHeaders"
                filename="Clasificacion_color_calibre.xlsx" class="btn btn-falcon-default btn-sm" />
        </div>
        <div class="card-body">
            <div class="small text-muted mb-2">
                Los filtros de sucursal, razón social, especie y variedad también se aplican a este cruce.
                Exportados: {{ fmt(exported) }} kg · Con cruce: {{ fmt(total) }} kg · Sin cruce: {{ fmt(withoutCross) }} kg.
                Los kilos sin cruce incluyen procesos anteriores y clasificaciones incompletas.
            </div>
            <div v-if="total <= 0" class="alert alert-info mb-0">No hay kilos registrados con el cruce de color y calibre para esta selección.</div>
            <div v-else class="table-responsive">
                <table class="table table-sm table-bordered fs-10 mb-0">
                    <thead class="table-light"><tr>
                        <th>Color</th><th v-for="caliber in calibers" :key="caliber.key" class="text-end">{{ caliber.label }}</th><th class="text-end">Total kg</th>
                    </tr></thead>
                    <tbody><tr v-for="color in colors" :key="color.key">
                        <th>{{ color.label }}</th>
                        <td v-for="caliber in calibers" :key="caliber.key" class="text-end">{{ fmt(kg(color.key, caliber.key)) }}</td>
                        <td class="text-end fw-bold">{{ fmt(rowTotal(color.key)) }}</td>
                    </tr></tbody>
                    <tfoot><tr class="table-secondary fw-bold">
                        <td>Total kg</td><td v-for="caliber in calibers" :key="caliber.key" class="text-end">{{ fmt(colTotal(caliber.key)) }}</td><td class="text-end">{{ fmt(total) }}</td>
                    </tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</template>
