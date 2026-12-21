/**
 * Regla única para repartir un monto entre los centros de costo a los que está imputado.
 * Equivale a App\Support\CostCenterAllocation (PHP); si se cambia una, cambiar la otra.
 *
 *  - Si algún CC tiene superficie: reparto proporcional a la superficie (un CC de 0 ha recibe 0).
 *  - Si todos tienen superficie 0 (administración, personales...): partes iguales (monto ÷ n).
 *
 * Siempre se reparte el 100%: la suma de las partes es el monto, sin repetir ni perder nada.
 */

const toNumber = (value) => Number(value) || 0;

/** Parte (0 a 1) de un CC, dadas la superficie total y la cantidad de CC de la imputación */
export function allocationShare(surface, totalSurface, count) {
    if (count <= 0) return 0;
    return totalSurface > 0 ? toNumber(surface) / totalSurface : 1 / count;
}

/** Partes (0 a 1) de cada CC de la lista, en el mismo orden */
export function allocationShares(surfaces) {
    const total = surfaces.reduce((sum, s) => sum + toNumber(s), 0);
    return surfaces.map((s) => allocationShare(s, total, surfaces.length));
}

/**
 * Parte (0 a 1) del CC `costCenterId` dentro de los CC de una imputación ({ id, surface }).
 * Devuelve null si ese CC no forma parte de la imputación.
 */
export function costCenterShare(costCenters, costCenterId) {
    const list = costCenters || [];
    const index = list.findIndex((cc) => String(cc.id) === String(costCenterId));
    if (index === -1) return null;

    return allocationShares(list.map((cc) => cc.surface))[index];
}
