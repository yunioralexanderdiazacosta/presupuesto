/**
 * Ayuda en los formularios para respetar la regla de que los centros de costo de un mismo registro
 * sean de una sola categoría (productivo, administrativo o personal).
 * La categoría la define el backend (App\Support\CostCenterKind) y llega en cada opción como `kind`;
 * la validación definitiva siempre es la del servidor.
 */

const KIND_LABELS = {
    productivo: 'productivos',
    administrativo: 'administración',
    personal: 'personales',
};

/** Categoría de la selección actual (la del primer centro de costo elegido), o null si no hay selección */
export function selectedKind(options, selectedIds) {
    const first = (selectedIds || [])[0];
    if (first === undefined) return null;

    return (options || []).find((o) => String(o.value) === String(first))?.kind ?? null;
}

/**
 * Opciones del selector con los centros de costo de otra categoría deshabilitados
 * cuando ya hay alguno elegido.
 */
export function optionsForSelection(options, selectedIds) {
    const kind = selectedKind(options, selectedIds);
    if (!kind) return options || [];

    return (options || []).map((o) => (o.kind && o.kind !== kind ? { ...o, disabled: true } : o));
}

/** Mensaje si los centros de costo elegidos son de distintas categorías; null si están bien */
export function mixedKindMessage(options, selectedIds) {
    const kinds = new Set(
        (selectedIds || [])
            .map((id) => (options || []).find((o) => String(o.value) === String(id))?.kind)
            .filter(Boolean)
    );
    if (kinds.size < 2) return null;

    const labels = [...kinds].map((k) => KIND_LABELS[k] || k).join(' con ');
    return `No se pueden mezclar centros de costo de distinta categoría (${labels}). Selecciona centros de costo de una sola categoría.`;
}
