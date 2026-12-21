<?php

namespace App\Http\Controllers\Traits;

use App\Support\CostCenterAllocation;

/**
 * Lógica de prorrateo de consumos (outflows) por atributos del centro de costo.
 *
 * La razón social de un consumo se toma del centro de costo asignado en la
 * salida (NO de la factura de origen). Un consumo puede repartirse en varios
 * CC de distintas razones sociales, sucursales o frutales, por eso el monto se
 * prorratea por superficie (hectáreas).
 */
trait OutflowProrationTrait
{
    /**
     * Indica si un consumo coincide con todos los filtros dimensionales activos.
     * Sin filtro devuelve true (todos los consumos cuentan).
     *
     * Requiere el outflow con costCenters.costCenter cargado.
     */
    protected function outflowMatchesCompanyReason($outflow, $company_reason_id, $fruit_ids = null, $branch_ids = null): bool
    {
        if (!$company_reason_id && !$fruit_ids && !$branch_ids) return true;
        return $outflow->costCenters->contains(
            fn($occ) => $this->costCenterMatchesFilters($occ->costCenter, $company_reason_id, $fruit_ids, $branch_ids)
        );
    }

    /**
     * Un centro de costo cumple los filtros activos: razón social, frutal y sucursal.
     * Requiere el costCenter con company_reason_id, fruit_id y branch_id cargados.
     */
    protected function costCenterMatchesFilters($costCenter, $company_reason_id, $fruit_ids = null, $branch_ids = null): bool
    {
        if (!$costCenter) return false;
        if ($company_reason_id && !in_array((int) $costCenter->company_reason_id, (array) $company_reason_id, true)) return false;
        if ($fruit_ids && !in_array((int) $costCenter->fruit_id, (array) $fruit_ids, true)) return false;
        if ($branch_ids && !in_array((int) $costCenter->branch_id, (array) $branch_ids, true)) return false;
        return true;
    }

    /**
     * Calcula el monto de un consumo prorrateado entre sus centros de costo por
     * superficie (hectáreas), considerando solo los que cumplen los filtros.
     *
     * El monto completo (cantidad × precio) es único por consumo; el pivote
     * outflow_cost_center no guarda cantidad por CC, por eso se reparte por
     * superficie. Si la superficie total es 0, se reparte en partes iguales.
     *
     * Requiere el outflow con invoiceProduct, creditDebitNoteItem y
     * costCenters.costCenter cargados.
     */
    protected function proratedOutflowAmount($outflow, $company_reason_id = null, $fruit_ids = null, $branch_ids = null): float
    {
        // Monto completo del consumo (cantidad × precio unitario)
        $unitPrice = 0.0;
        if ($outflow->invoice_product_id && $outflow->invoiceProduct) {
            $unitPrice = (float) $outflow->invoiceProduct->unit_price;
        } elseif ($outflow->credit_debit_note_item_id && $outflow->creditDebitNoteItem) {
            $unitPrice = (float) $outflow->creditDebitNoteItem->unit_price;
        }
        $full = (float) $outflow->quantity * $unitPrice;
        if ($full == 0.0) return 0.0;

        $ccs = $outflow->costCenters;

        // Sin centros de costo: sin filtro aporta completo; con filtro no aporta
        if ($ccs === null || $ccs->isEmpty()) {
            return ($company_reason_id || $fruit_ids || $branch_ids) ? 0.0 : $full;
        }

        // CC que corresponden a los filtros activos (razón social y/o frutal), o todos
        if ($company_reason_id || $fruit_ids || $branch_ids) {
            $matching = $ccs->filter(
                fn($occ) => $this->costCenterMatchesFilters($occ->costCenter, $company_reason_id, $fruit_ids, $branch_ids)
            );
        } else {
            $matching = $ccs;
        }

        if ($matching->isEmpty()) return 0.0;

        // Reparto con la regla única (superficie; partes iguales si todos los CC tienen superficie 0)
        $surfaces = $ccs->map(fn($occ) => (float) ($occ->costCenter->surface ?? 0))->all();
        $total = array_sum($surfaces);
        $count = count($surfaces);

        return $full * $matching->sum(
            fn($occ) => CostCenterAllocation::share((float) ($occ->costCenter->surface ?? 0), $total, $count)
        );
    }
}
