<?php

namespace App\Services;

use App\Models\AgrochemicalOutflow;
use App\Models\CostCenter;
use App\Models\CostCenterVariety;
use App\Models\FertilizerOutflow;
use App\Models\FruitClassificationType;
use App\Support\ApplicationMojamiento;
use App\Support\DispatchAllocation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * Datos comparables de varios cuarteles de una temporada: ficha, producción, calibre y costos.
 * Los usan la ventana de comparación y el análisis con IA, para que ambos vean exactamente lo mismo.
 */
class CostCenterComparisonService
{
    /**
     * @param  Collection<int, int>  $ids
     * @return Collection<int, array>|null  null cuando algún cuartel no pertenece al equipo y temporada
     */
    public function build($teamId, $seasonId, Collection $ids): ?Collection
    {
        $costCenters = CostCenter::with(['fruit:id,name', 'variety:id,name', 'branch:id,name', 'developmentState:id,name'])
            ->whereIn('id', $ids)
            ->where('season_id', $seasonId)
            ->whereHas('season', fn($q) => $q->where('team_id', $teamId))
            ->get()
            ->keyBy('id');

        if ($costCenters->count() !== $ids->count()) {
            return null;
        }

        return $ids->map(function ($id) use ($costCenters, $teamId, $seasonId) {
            $cc = $costCenters[$id];
            $surface = (float) $cc->surface;

            return [
                'id' => $cc->id,
                'name' => $cc->name,
                'surface' => $surface,
                'fruit_name' => $cc->fruit->name ?? 'Sin frutal',
                'variety_name' => $cc->variety->name ?? 'Sin variedad',
                'branch_name' => $cc->branch->name ?? null,
                'ficha' => $this->getFicha($cc, $teamId, $seasonId),
                'cosecha' => $this->getCosecha($teamId, $seasonId, $id),
                'kg' => $this->getKilos($teamId, $seasonId, $id, $surface),
                'calibre' => $this->getCalibre($teamId, $seasonId, $id, $cc->fruit_id),
                'costos_detalle' => $this->getCostosDetalle($teamId, $seasonId, $id),
                'agroquimicos' => $this->getAgroquimicosDetalle($teamId, $seasonId, $id, $surface),
                'fertilizantes' => $this->getFertilizantesDetalle($teamId, $seasonId, $id, $surface),
                'dosis_por_orden' => $this->getDosisPorOrden($teamId, $seasonId, $id),
            ];
        })->values();
    }

    /**
     * Cuándo se cosechó el cuartel, según las fechas de sus guías de despacho (procesadas o no).
     * La fecha media pondera cada guía por los kg que despachó de ese cuartel.
     */
    private function getCosecha($teamId, $seasonId, $ccId): array
    {
        $rows = DB::table('production_dispatch_cost_centers as pdcc')
            ->join('production_dispatches as d', 'd.id', '=', 'pdcc.production_dispatch_id')
            ->join('cost_center_varieties as v', 'v.id', '=', 'pdcc.cost_center_variety_id')
            ->where('d.team_id', $teamId)
            ->where('d.season_id', $seasonId)
            ->where('v.cost_center_id', $ccId)
            ->whereNotNull('d.dispatch_date')
            ->get(['d.id', 'd.dispatch_date', 'pdcc.kg_dispatched']);

        if ($rows->isEmpty()) {
            return ['n_guias' => 0, 'primera_guia' => null, 'ultima_guia' => null, 'dias' => null, 'fecha_media' => null];
        }

        $dates = $rows->map(fn($r) => Carbon::parse($r->dispatch_date)->startOfDay());
        $first = $dates->min();
        $last = $dates->max();

        $kg = $rows->sum(fn($r) => (float) $r->kg_dispatched);
        $weighted = $kg > 0
            ? $rows->sum(fn($r) => Carbon::parse($r->dispatch_date)->startOfDay()->timestamp * (float) $r->kg_dispatched) / $kg
            : $dates->avg(fn($d) => $d->timestamp);

        return [
            'n_guias' => $rows->pluck('id')->unique()->count(),
            'primera_guia' => $first->toDateString(),
            'ultima_guia' => $last->toDateString(),
            'dias' => $first->diffInDays($last) + 1,
            'fecha_media' => Carbon::createFromTimestamp((int) round($weighted))->startOfDay()->toDateString(),
        ];
    }

    /**
     * Datos de la plantación que ayudan a explicar diferencias de rendimiento y calibre.
     * Un cuartel puede tener varias variedades, cada una con su propio año, portainjerto y estado.
     */
    private function getFicha(CostCenter $cc, $teamId, $seasonId): array
    {
        $varieties = CostCenterVariety::with(['rootstock:id,name', 'developmentState:id,name'])
            ->where('cost_center_id', $cc->id)
            ->where('season_id', $seasonId)
            ->where('team_id', $teamId)
            ->get();

        $unique = fn(Collection $values) => $values->filter()->unique()->values()->all();

        $years = $unique($varieties->pluck('year_plantation'));
        if (!$years && $cc->year_plantation) {
            $years = [(int) $cc->year_plantation];
        }

        $states = $unique($varieties->map(fn($v) => $v->developmentState->name ?? null));
        if (!$states && $cc->developmentState) {
            $states = [$cc->developmentState->name];
        }

        return [
            'anios_plantacion' => $years,
            'edad' => $years ? now()->year - min($years) : null,
            'portainjertos' => $unique($varieties->map(fn($v) => $v->rootstock->name ?? null)),
            'estados_desarrollo' => $states,
        ];
    }

    private function getKilos($teamId, $seasonId, $ccId, $surface)
    {
        $ccvIds = DB::table('cost_center_varieties')->where('cost_center_id', $ccId)->pluck('id');

        $total = (float) DB::table('production_dispatches')
            ->join('production_dispatch_cost_centers as pdcc', 'pdcc.production_dispatch_id', '=', 'production_dispatches.id')
            ->where('production_dispatches.team_id', $teamId)
            ->where('production_dispatches.season_id', $seasonId)
            ->where('production_dispatches.status', 'processed')
            ->whereIn('pdcc.cost_center_variety_id', $ccvIds)
            ->sum('pdcc.kg_dispatched');

        return [
            'total' => round($total, 2),
            'per_ha' => $surface > 0 ? round($total / $surface, 2) : 0,
        ];
    }

    /**
     * Calibres del cuartel en el orden del catálogo de clasificaciones del frutal (el mismo del módulo de cosecha).
     * Los valores que ya no están en el catálogo van al final, por orden alfabético.
     */
    private function getCalibre($teamId, $seasonId, $ccId, $fruitId)
    {
        $ccvIds = DB::table('cost_center_varieties')->where('cost_center_id', $ccId)->pluck('id');

        // Cada guía aporta al cuartel en proporción a los kg que despachó de él
        $share = DispatchAllocation::SHARE_SQL;
        $rows = DB::table('production_dispatch_items')
            ->join('production_dispatches', 'production_dispatches.id', '=', 'production_dispatch_items.production_dispatch_id')
            ->join('production_dispatch_cost_centers as pdcc', 'pdcc.production_dispatch_id', '=', 'production_dispatches.id')
            ->where('production_dispatches.team_id', $teamId)
            ->where('production_dispatches.season_id', $seasonId)
            ->where('production_dispatches.status', 'processed')
            ->whereIn('pdcc.cost_center_variety_id', $ccvIds)
            ->where('production_dispatch_items.classification_type', 'caliber')
            ->selectRaw("production_dispatch_items.classification_value, SUM(production_dispatch_items.kg * {$share}) as kg")
            ->groupBy('production_dispatch_items.classification_value')
            ->get();

        $norm = fn($v) => mb_strtolower(trim((string) $v));
        $position = [];
        FruitClassificationType::where('team_id', $teamId)
            ->where('fruit_id', $fruitId)
            ->where('type', 'caliber')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('value')
            ->each(function ($value) use (&$position, $norm) {
                $position[$norm($value)] ??= count($position);
            });

        $total = (float) $rows->sum('kg');

        return $rows
            ->map(fn($r) => [
                'value' => $r->classification_value,
                'orden' => $position[$norm($r->classification_value)] ?? null,
                'kg' => round((float) $r->kg, 2),
                'pct' => $total > 0 ? round(((float) $r->kg / $total) * 100, 1) : 0,
            ])
            ->sort(fn($a, $b) => [$a['orden'] ?? PHP_INT_MAX, $a['value']] <=> [$b['orden'] ?? PHP_INT_MAX, $b['value']])
            ->values();
    }

    /**
     * Costo prorrateado del cuartel con la jerarquía completa: Nivel 1 > Nivel 2 > Nivel 3 > producto.
     * Devuelve filas planas (una por producto) para que el frontend arme el árbol comparativo
     * uniendo los niveles de todos los cuarteles. Lo sin nivel asignado queda como "Sin clasificar".
     */
    private function getCostosDetalle($teamId, $seasonId, $ccId)
    {
        $shareExpr = "
            CASE
                WHEN cost_centers.surface = 0 THEN outflows.quantity
                ELSE cost_centers.surface * (outflows.quantity / NULLIF(surface_totals.total_surface, 0))
            END
        ";
        $unitPriceExpr = 'COALESCE(invoice_products.unit_price, credit_debit_note_items.unit_price, fuel_invoice_products.unit_price, 0)';
        $productIdExpr = 'COALESCE(invoice_products.product_id, credit_debit_note_items.product_id, fuel_invoice_products.product_id)';
        $amountExpr = "($shareExpr) * $unitPriceExpr";

        $surfaceTotalsSubquery = DB::table('outflow_cost_center')
            ->join('cost_centers', 'outflow_cost_center.cost_center_id', '=', 'cost_centers.id')
            ->select('outflow_cost_center.outflow_id', DB::raw('SUM(cost_centers.surface) as total_surface'))
            ->groupBy('outflow_cost_center.outflow_id');

        $rows = DB::table('outflows')
            ->join('outflow_cost_center', 'outflows.id', '=', 'outflow_cost_center.outflow_id')
            ->join('cost_centers', 'outflow_cost_center.cost_center_id', '=', 'cost_centers.id')
            ->leftJoinSub($surfaceTotalsSubquery, 'surface_totals', fn($j) => $j->on('outflows.id', '=', 'surface_totals.outflow_id'))
            ->leftJoin('invoice_products', 'outflows.invoice_product_id', '=', 'invoice_products.id')
            ->leftJoin('credit_debit_note_items', 'outflows.credit_debit_note_item_id', '=', 'credit_debit_note_items.id')
            ->leftJoin('fuel_outflows', 'outflows.fuel_outflow_id', '=', 'fuel_outflows.id')
            ->leftJoin('invoice_products as fuel_invoice_products', 'fuel_outflows.invoice_product_id', '=', 'fuel_invoice_products.id')
            ->leftJoin('level3s', 'outflows.level3_id', '=', 'level3s.id')
            ->leftJoin('level2s', 'level3s.level2_id', '=', 'level2s.id')
            ->leftJoin('level1s', 'level2s.level1_id', '=', 'level1s.id')
            ->leftJoin('products', fn($j) => $j->whereRaw("products.id = $productIdExpr"))
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->where('outflows.team_id', $teamId)
            ->where('outflows.season_id', $seasonId)
            ->where('cost_centers.id', $ccId)
            ->selectRaw("
                level1s.id as level1_id, level1s.name as level1_name,
                level2s.id as level2_id, level2s.name as level2_name,
                level3s.id as level3_id, level3s.name as level3_name,
                products.id as product_id, products.name as product_name, units.name as unit_name,
                COALESCE(SUM($shareExpr), 0) as quantity,
                COALESCE(SUM($amountExpr), 0) as amount
            ")
            ->groupBy('level1s.id', 'level1s.name', 'level2s.id', 'level2s.name', 'level3s.id', 'level3s.name', 'products.id', 'products.name', 'units.name')
            ->havingRaw("COALESCE(SUM($amountExpr), 0) <> 0")
            ->get();

        return $rows->map(fn($r) => [
            'level1_id' => $r->level1_id,
            'level1' => ucwords((string) ($r->level1_name ?? 'sin clasificar')),
            'level2_id' => $r->level2_id,
            'level2' => ucwords((string) ($r->level2_name ?? 'sin clasificar')),
            'level3_id' => $r->level3_id,
            'level3' => ucwords((string) ($r->level3_name ?? 'sin clasificar')),
            'product_id' => $r->product_id,
            'producto' => $r->product_name ?? 'Sin producto',
            'unidad' => $r->unit_name ?? '',
            'cantidad' => round((float) $r->quantity, 3),
            'monto' => round((float) $r->amount, 2),
        ])->values();
    }

    private function getAgroquimicosDetalle($teamId, $seasonId, $ccId, $surface)
    {
        $rows = AgrochemicalOutflow::where('team_id', $teamId)
            ->where('season_id', $seasonId)
            ->where('cost_center_id', $ccId)
            ->with(['product.level3', 'product.unit'])
            ->get();

        return $this->buildProductDetail($rows, 'application_order_id', $surface);
    }

    private function getFertilizantesDetalle($teamId, $seasonId, $ccId, $surface)
    {
        $rows = FertilizerOutflow::where('team_id', $teamId)
            ->where('season_id', $seasonId)
            ->where('cost_center_id', $ccId)
            ->with(['product.level3', 'product.unit'])
            ->get();

        return $this->buildProductDetail($rows, 'fertilizer_order_id', $surface);
    }

    private function getDosisPorOrden($teamId, $seasonId, $ccId): Collection
    {
        $aplicaciones = DB::table('agrochemical_outflows')
            ->where('team_id', $teamId)
            ->where('season_id', $seasonId)
            ->where('cost_center_id', $ccId)
            ->select('application_order_id', 'product_id', 'date')
            ->selectRaw('MIN(id) as first_outflow_id')
            ->groupBy('application_order_id', 'product_id', 'date');

        $superficies = DB::table('application_order_cost_center as cc')
            ->join('cost_centers as c', 'c.id', '=', 'cc.cost_center_id')
            ->join('application_orders as orden', 'orden.id', '=', 'cc.application_order_id')
            ->where('orden.team_id', $teamId)
            ->where('orden.season_id', $seasonId)
            ->select('cc.application_order_id')
            ->selectRaw('SUM(c.surface) as surface')
            ->groupBy('cc.application_order_id');

        $agroquimicos = DB::table('application_order_product as op')
            ->join('application_orders as o', 'o.id', '=', 'op.application_order_id')
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->leftJoin('units as u', 'u.id', '=', DB::raw('COALESCE(op.unit_id, p.unit_id)'))
            ->joinSub($aplicaciones, 'a', function ($join) {
                $join->on('a.application_order_id', '=', 'o.id')
                    ->on('a.product_id', '=', 'op.product_id');
            })
            ->join('agrochemical_outflows as salida', 'salida.id', '=', 'a.first_outflow_id')
            ->leftJoinSub($superficies, 's', 's.application_order_id', '=', 'o.id')
            ->where('o.team_id', $teamId)
            ->where('o.season_id', $seasonId)
            ->select('op.product_id', 'o.id as orden_id', 'a.date as fecha', 'op.tipo_dosis', 'op.dosis_por_100', 'op.dosis_por_hectarea', 'u.name as unidad', 'salida.maquinadas', 'o.volume', 's.surface')
            ->get()
            ->map(fn($row) => [
                'product_id' => $row->product_id,
                'orden_id' => $row->orden_id,
                'tipo_orden' => 'aplicación',
                'fecha' => $row->fecha,
                'dosis' => $row->tipo_dosis === 'por_100_litros' ? $row->dosis_por_100 : $row->dosis_por_hectarea,
                'unidad' => $row->unidad,
                'base' => $row->tipo_dosis === 'por_100_litros' ? '100 L' : 'ha',
                'mojamiento_real' => $row->maquinadas !== null && $row->volume !== null
                    ? ApplicationMojamiento::real((float) $row->maquinadas, (float) $row->volume, (float) $row->surface)
                    : null,
            ]);

        $salidasFertilizantes = DB::table('fertilizer_outflows')
            ->where('team_id', $teamId)
            ->where('season_id', $seasonId)
            ->select('fertilizer_order_id', 'product_id', 'date')
            ->distinct();

        $fertilizantes = DB::table('fertilizer_order_product as op')
            ->join('fertilizer_orders as o', 'o.id', '=', 'op.fertilizer_order_id')
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->leftJoin('units as u', 'u.id', '=', DB::raw('COALESCE(op.unit_id, p.unit_id)'))
            ->joinSub($salidasFertilizantes, 'f', function ($join) {
                $join->on('f.fertilizer_order_id', '=', 'o.id')
                    ->on('f.product_id', '=', 'op.product_id');
            })
            ->where('o.team_id', $teamId)
            ->where('o.season_id', $seasonId)
            ->whereExists(function ($query) use ($ccId) {
                $query->selectRaw('1')->from('fertilizer_order_cost_center as cc')
                    ->whereColumn('cc.fertilizer_order_id', 'o.id')
                    ->where('cc.cost_center_id', $ccId);
            })
            ->select('op.product_id', 'o.id as orden_id', 'f.date as fecha', 'op.dosis_por_hectarea', 'u.name as unidad')
            ->get()
            ->map(fn($row) => [
                'product_id' => $row->product_id,
                'orden_id' => $row->orden_id,
                'tipo_orden' => 'fertilización',
                'fecha' => $row->fecha,
                'dosis' => $row->dosis_por_hectarea,
                'unidad' => $row->unidad,
                'base' => 'ha',
            ]);

        return $agroquimicos->concat($fertilizantes)
            ->sortBy([['fecha', 'asc'], ['orden_id', 'asc']])
            ->values();
    }

    /**
     * Agrupa registros de salida (agroquímicos o fertilizantes) por subfamilia (Level3) y producto,
     * calculando cantidad total, dosis por hectárea y número de aplicaciones.
     */
    private function buildProductDetail(Collection $rows, string $orderField, float $surface): Collection
    {
        $bySubfamily = $rows->groupBy(fn($r) => $r->product->level3->name ?? 'Sin subfamilia');

        return $bySubfamily->map(function (Collection $items, $subfamiliaName) use ($surface, $orderField) {
            $byProduct = $items->groupBy('product_id');

            $productos = $byProduct->map(function (Collection $productItems) use ($surface, $orderField) {
                $qty = (float) $productItems->sum('quantity');
                $unitName = $productItems->first()->product->unit->name ?? '';

                return [
                    'product_id' => $productItems->first()->product_id,
                    'producto' => $productItems->first()->product->name ?? 'Sin nombre',
                    'unidad' => $unitName,
                    'cantidad_total' => round($qty, 2),
                    'dosis_ha' => $surface > 0 ? round($qty / $surface, 3) : 0,
                    'n_aplicaciones' => $productItems->pluck($orderField)->filter()->unique()->count(),
                ];
            })->values()->sortByDesc('cantidad_total')->values();

            $subQty = (float) $items->sum('quantity');

            return [
                'subfamilia' => $subfamiliaName,
                'cantidad_total' => round($subQty, 2),
                'dosis_ha' => $surface > 0 ? round($subQty / $surface, 3) : 0,
                'n_aplicaciones' => $items->pluck($orderField)->filter()->unique()->count(),
                'productos' => $productos,
            ];
        })->values()->sortByDesc('cantidad_total')->values();
    }
}
