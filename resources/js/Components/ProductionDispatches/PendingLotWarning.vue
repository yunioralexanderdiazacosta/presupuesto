<script setup>
import { computed } from 'vue';

const props = defineProps({
    lot: { type: Object, required: true },
});

const cents = value => Math.round(Number(value || 0) * 100);
const pending = computed(() => cents(props.lot.kg_received) -
    ['kg_exported', 'kg_national', 'kg_industrial', 'kg_waste']
        .reduce((sum, field) => sum + cents(props.lot[field]), 0));
</script>

<template>
    <div v-if="pending > 0" class="small text-danger mt-1 text-wrap"
        title="Diferencia entre los kilos recepcionados y los kilos asignados a exportación, comercial, industrial y descarte en todos los procesos del lote.">
        <i class="fas fa-exclamation-triangle me-1"></i>
        Falta procesar {{ (pending / 100).toLocaleString('es-CL') }} kg del lote
    </div>
</template>
