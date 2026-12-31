// Saldo de cada línea de stock entre las tarjetas de salida abiertas sobre ella.
// Se suma en centésimas para no arrastrar errores de decimales.
const toCents = value => Math.round((Number(value) || 0) * 100);

export const stockLineKey = card => card.invoice_product_id
    ? `factura-${card.invoice_product_id}`
    : `nota_debito-${card.credit_debit_note_item_id}`;

export function lineBalances(cards) {
    const lines = {};

    for (const card of cards) {
        const key = stockLineKey(card);
        lines[key] ??= { available: toCents(card.stock_original), assigned: 0 };
        lines[key].assigned += toCents(card.quantity);
    }

    return Object.fromEntries(Object.entries(lines).map(([key, { available, assigned }]) => {
        const remaining = available - assigned;

        return [key, {
            available: available / 100,
            assigned: assigned / 100,
            remaining: remaining / 100,
            // Una línea negativa (Impuesto Específico) se reparte con cantidades negativas
            exceeded: available < 0 ? remaining > 0 : remaining < 0,
        }];
    }));
}

export function missingCardFields(card) {
    const missing = [];
    if (!Number(card.quantity)) missing.push('cantidad');
    if (!card.cost_center_ids?.length) missing.push('centro de costo');
    return missing;
}
