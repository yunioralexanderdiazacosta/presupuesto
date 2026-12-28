<?php

namespace App\Http\Controllers;

use App\Models\ProductionSummary;
use App\Models\Contract;
use App\Models\CostCenterVariety;
use App\Models\Variety;
use App\Models\Fruit;
use App\Models\DevelopmentState;
use App\Support\CostCenterAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ProfitLossController extends Controller
{
    public function index()
    {
        $season_id = session('season_id');
        $user = Auth::user();
        $team_id = $user->team_id;

        if (!$season_id) {
            return redirect()->route('select.budget');
        }

        $adminUser = \App\Models\User::where('team_id', $team_id)->role('Admin')->first();
        $dollarPrice = (float) ($adminUser?->dollar_price ?? 970);

        $branch_id = request('branch_id') === 'none' ? 'none' : ((int) request('branch_id') ?: null);

        try {
            $fruits = $this->getFruits($season_id, $team_id);
            $devStates = $this->getDevelopmentStates($season_id, $team_id, $branch_id);
            $varieties = $this->getVarieties($season_id, $team_id);
            $income = $this->getIncomeData($season_id, $team_id, $branch_id);
            $costs = $this->getCostsByVariety($season_id, $team_id, $branch_id);
            $surfaces = $this->getSurfaces($season_id, $team_id, $branch_id);
            $adminShares = $this->getAdminShares($season_id, $team_id, $branch_id);
            $branches = $this->getBranches($season_id);
        } catch (\Exception $e) {
            Log::error('ProfitLoss: ' . $e->getMessage());
            $fruits = [];
            $devStates = [];
            $varieties = [];
            $income = [];
            $costs = [];
            $surfaces = [];
            $adminShares = [];
            $branches = [];
        }

        return Inertia::render('ProfitLoss/Index', [
            'dollarPrice' => $dollarPrice,
            'isAdmin'     => $user->hasRole('Admin'),
            'fruits'      => $fruits,
            'developmentStates' => $devStates,
            'varieties'   => $varieties,
            'income'      => $income,
            'costs'       => $costs,
            'surfaces'    => $surfaces,
            'adminShares' => $adminShares,
            'branches'    => $branches,
            'activeBranchId' => (string) $branch_id,
        ]);
    }

    private function getFruits($season_id, $team_id)
    {
        $fruitIds = CostCenterVariety::where('season_id', $season_id)
            ->where('team_id', $team_id)
            ->distinct()
            ->pluck('fruit_id');

        return Fruit::whereIn('id', $fruitIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($f) => ['value' => $f->id, 'label' => $f->name])
            ->toArray();
    }

    private function getDevelopmentStates($season_id, $team_id, $branch_id = null)
    {
        // IDs desde CostCenterVariety
        $idsFromCCV = $this->filterBranchByCostCenter(
            CostCenterVariety::where('season_id', $season_id)->where('team_id', $team_id),
            $branch_id
        )
            ->whereNotNull('development_state_id')
            ->distinct()
            ->pluck('development_state_id');

        // IDs desde CostCenters con consumos o remuneraciones
        $idsFromCC = collect($this->getCostCenterAmounts($season_id, $team_id, $branch_id))
            ->pluck('development_state_id')
            ->filter();

        $allIds = $idsFromCCV->merge($idsFromCC)->unique();

        return DevelopmentState::whereIn('id', $allIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($d) => ['value' => $d->id, 'label' => $d->name])
            ->toArray();
    }

    private function getVarieties($season_id, $team_id)
    {
        $idsFromCCV = CostCenterVariety::where('season_id', $season_id)
            ->where('team_id', $team_id)
            ->pluck('variety_id');

        $idsFromPS = ProductionSummary::whereHas('production', function ($q) use ($season_id, $team_id) {
                $q->where('season_id', $season_id)->where('team_id', $team_id);
            })->pluck('variety_id');

        $allIds = $idsFromCCV->merge($idsFromPS)->unique();

        return Variety::whereIn('id', $allIds)
            ->with('fruit:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'fruit_id'])
            ->map(fn($v) => [
                'id'         => $v->id,
                'name'       => $v->name,
                'fruit_id'   => $v->fruit_id,
                'fruit_name' => $v->fruit?->name ?? '',
            ])
            ->toArray();
    }

    private function getIncomeData($season_id, $team_id, $branch_id = null)
    {
        $summaries = ProductionSummary::whereHas('production', function ($q) use ($season_id, $team_id) {
                $q->where('season_id', $season_id)->where('team_id', $team_id);
            })->get();

        // Con sucursal, los kilos salen del detalle por cuartel; el precio es el de la variedad
        if ($branch_id) {
            $branchKg = $this->filterBranch(
                DB::table('production_summary_cost_centers as d')
                    ->join('cost_center_varieties as ccv', 'd.cost_center_variety_id', '=', 'ccv.id')
                    ->join('cost_centers as cc', 'ccv.cost_center_id', '=', 'cc.id')
                    ->whereIn('d.production_summary_id', $summaries->pluck('id')),
                $branch_id
            )
                ->selectRaw('d.production_summary_id as id, SUM(d.kg_harvested) as harvested, SUM(d.kg_exported) as exported')
                ->groupBy('d.production_summary_id')
                ->get()
                ->keyBy('id');

            $summaries = $summaries->whereIn('id', $branchKg->keys()->all())->each(function ($ps) use ($branchKg) {
                $ps->kg_harvested = $branchKg[$ps->id]->harvested;
                $ps->kg_exported = $branchKg[$ps->id]->exported;
            });
        }

        return $summaries
            ->map(function ($ps) {
                $exported = (float) ($ps->kg_exported ?? 0);
                $harvested = (float) ($ps->kg_harvested ?? 0);
                $netKilo = (float) ($ps->net_kilo ?? 0);
                $commercialCostPerKg = (float) ($ps->commercial_cost_per_kg ?? 0);
                $commercialKg = max(0, $harvested - $exported);
                $exportReturn = $exported * $netKilo;
                $commercialDiscount = $commercialKg > 0 && $commercialCostPerKg > 0
                    ? $commercialKg * $commercialCostPerKg : 0;

                return [
                    'variety_id'   => $ps->variety_id,
                    'kg_harvested' => round($harvested),
                    'kg_exported'  => round($exported),
                    'commercial_kg' => round($commercialKg),
                    'net_kilo'     => $netKilo,
                    'commercial_cost_per_kg' => $commercialCostPerKg,
                    'income_usd'   => round($exportReturn, 2),
                    'commercial_cost_usd' => round($commercialDiscount, 2),
                ];
            })
            ->keyBy('variety_id')
            ->toArray();
    }

    /**
     * Costo imputado a cada centro de costo (consumos más remuneraciones), ya repartido por superficie
     * entre los CC de cada registro. Con sucursal, solo sus centros de costo.
     *
     * @return array<int, array{development_state_id:int|null, total:float, no_inv:float}>
     */
    private function getCostCenterAmounts($season_id, $team_id, $branch_id = null): array
    {
        $rows = $this->getOutflowRows($season_id, $team_id)
            ->concat($this->getPayrollRows($season_id, $team_id));

        $costCenters = $this->filterBranch(
            DB::table('cost_centers')->whereIn('id', $rows->pluck('cost_center_id')->unique()),
            $branch_id
        )->get(['id', 'development_state_id'])->keyBy('id');

        $amounts = [];
        foreach ($rows as $row) {
            if (!$costCenter = $costCenters->get($row->cost_center_id)) {
                continue;
            }
            $amounts[$costCenter->id] ??= ['development_state_id' => $costCenter->development_state_id, 'total' => 0.0, 'no_inv' => 0.0];
            $amounts[$costCenter->id]['total'] += (float) $row->total;
            $amounts[$costCenter->id]['no_inv'] += (float) $row->no_inv;
        }

        return $amounts;
    }

    /** Consumos por centro de costo (incluye combustible, que también se registra en outflows) */
    private function getOutflowRows($season_id, $team_id)
    {
        $share = CostCenterAllocation::shareSql('cc.surface', 'st');
        $amount = "o.quantity * COALESCE(ip.unit_price, cdni.unit_price, 0) * {$share}";

        return DB::table('outflows as o')
            ->join('outflow_cost_center as occ', 'o.id', '=', 'occ.outflow_id')
            ->join('cost_centers as cc', 'occ.cost_center_id', '=', 'cc.id')
            ->leftJoin('operations as op', 'o.operation_id', '=', 'op.id')
            ->leftJoin('invoice_products as ip', 'o.invoice_product_id', '=', 'ip.id')
            ->leftJoin('credit_debit_note_items as cdni', 'o.credit_debit_note_item_id', '=', 'cdni.id')
            ->leftJoinSub(CostCenterAllocation::totalsSubquery('outflow_cost_center', 'outflow_id'), 'st', 'o.id', '=', 'st.outflow_id')
            ->where('o.season_id', $season_id)
            ->where('o.team_id', $team_id)
            ->selectRaw("
                occ.cost_center_id,
                COALESCE(SUM({$amount}), 0) as total,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(op.name, '')) NOT LIKE '%inversion%' THEN {$amount} ELSE 0 END), 0) as no_inv
            ")
            ->groupBy('occ.cost_center_id')
            ->get();
    }

    /**
     * Remuneraciones por centro de costo: haberes (tarjas, bonos y horas extra), con el mismo criterio del
     * módulo de remuneraciones. Los anticipos y descuentos no son costo: solo cambian el líquido a pagar.
     */
    private function getPayrollRows($season_id, $team_id)
    {
        $contractIds = Contract::where('team_id', $team_id)->pluck('id');
        $sources = [
            ['daily_yields', 'daily_yield_cost_center', 'daily_yield_id',
                'COALESCE(p.amount, 0) + COALESCE(p.bonus_amount, 0) + COALESCE(p.target_price_bonus, 0)'],
            ['monthly_bonuses', 'monthly_bonus_cost_centers', 'monthly_bonus_id', 'COALESCE(p.amount, 0)'],
            ['overtime_hours', 'overtime_hour_cost_centers', 'overtime_hour_id',
                'ROUND(p.hours * p.base_salary_snapshot * p.hourly_rate_factor_snapshot * p.overtime_multiplier_snapshot)'],
        ];

        return collect($sources)->flatMap(function ($source) use ($season_id, $team_id, $contractIds) {
            [$table, $pivot, $key, $amount] = $source;
            $share = CostCenterAllocation::shareSql('cc.surface', 'st');

            return DB::table("{$table} as p")
                ->join("{$pivot} as pcc", "pcc.{$key}", '=', 'p.id')
                ->join('cost_centers as cc', 'pcc.cost_center_id', '=', 'cc.id')
                ->leftJoinSub(CostCenterAllocation::totalsSubquery($pivot, $key), 'st', "st.{$key}", '=', 'p.id')
                ->where('p.team_id', $team_id)
                ->where('cc.season_id', $season_id)
                ->when(
                    $table === 'daily_yields',
                    fn($q) => $q->where('p.season_id', $season_id),
                    // Bonos y horas extra antiguos pueden no tener temporada
                    fn($q) => $q->where(fn($s) => $s->where('p.season_id', $season_id)->orWhereNull('p.season_id'))
                        ->whereIn('p.contract_id', $contractIds)
                )
                ->selectRaw("pcc.cost_center_id, COALESCE(SUM(({$amount}) * {$share}), 0) as total")
                ->groupBy('pcc.cost_center_id')
                ->get()
                ->map(fn($row) => (object) ['cost_center_id' => $row->cost_center_id, 'total' => $row->total, 'no_inv' => $row->total]);
        });
    }

    /**
     * Costos por variedad:
     * 1. Costo de cada CC → sus variedades (por superficie de cada cuartel-variedad)
     * 2. Administración → prorrateada a las variedades por superficie
     */
    private function getCostsByVariety($season_id, $team_id, $branch_id = null)
    {
        $amounts = $this->getCostCenterAmounts($season_id, $team_id, $branch_id);

        $costCenterVarieties = CostCenterVariety::where('season_id', $season_id)
            ->where('team_id', $team_id)
            ->get(['cost_center_id', 'variety_id', 'development_state_id', 'surface']);

        $costs = [];
        foreach ($costCenterVarieties->whereIn('cost_center_id', array_keys($amounts))->groupBy('cost_center_id') as $costCenterId => $items) {
            $totalSurface = $items->sum('surface');
            foreach ($items as $item) {
                $ratio = $totalSurface > 0 ? $item->surface / $totalSurface : 0;
                $key = "{$item->variety_id}-{$item->development_state_id}";
                $costs[$key] ??= [
                    'variety_id'           => (int) $item->variety_id,
                    'development_state_id' => (int) $item->development_state_id,
                    'cost_total'           => 0.0,
                    'cost_no_inv'          => 0.0,
                    'is_admin'             => false,
                ];
                $costs[$key]['cost_total'] += $amounts[$costCenterId]['total'] * $ratio;
                $costs[$key]['cost_no_inv'] += $amounts[$costCenterId]['no_inv'] * $ratio;
            }
        }

        $results = array_map(
            fn($cost) => ['cost_total' => round($cost['cost_total'], 2), 'cost_no_inv' => round($cost['cost_no_inv'], 2)] + $cost,
            array_values($costs)
        );

        // Distribuir admin igual que OutflowsDashboard:
        // Paso 1: Prorratear admin a cada dev_state no-admin por superficie CC
        // Paso 2: Dentro de cada dev_state, distribuir a variedades por su superficie CCV
        $adminAmounts = collect($amounts)->whereIn('development_state_id', $this->getAdminDevStateIds()->all());
        $adminTotal = $adminAmounts->sum('total');
        $adminNoInv = $adminAmounts->sum('no_inv');

        $ccSurfacesByDevState = $this->getProductiveSurfacesByDevState($season_id, $branch_id);
        $totalCCSurface = $ccSurfacesByDevState->sum();

        if ($adminAmounts->isEmpty() || $totalCCSurface <= 0) {
            return $results;
        }

        // Obtener superficie total por variedad Y dev_state para prorrateo correcto
        $ccvByState = $this->filterBranchByCostCenter(
            CostCenterVariety::where('season_id', $season_id)->where('team_id', $team_id),
            $branch_id
        )
            ->select('variety_id', 'development_state_id', DB::raw('SUM(surface) as total_surface'))
            ->groupBy('variety_id', 'development_state_id')
            ->get()
            ->groupBy('development_state_id');

        foreach ($ccSurfacesByDevState as $devStateId => $ccSurface) {
            $stateRatio = $ccSurface / $totalCCSurface;
            $stateVarieties = $ccvByState->get($devStateId, collect());
            $stateCCVTotal = $stateVarieties->sum('total_surface');
            if ($stateCCVTotal <= 0) {
                continue;
            }

            foreach ($stateVarieties as $sv) {
                $varietyRatio = $sv->total_surface / $stateCCVTotal;
                $results[] = [
                    'variety_id'           => (int) $sv->variety_id,
                    'development_state_id' => (int) $devStateId,
                    'cost_total'           => round($adminTotal * $stateRatio * $varietyRatio, 2),
                    'cost_no_inv'          => round($adminNoInv * $stateRatio * $varietyRatio, 2),
                    'is_admin'             => true,
                ];
            }
        }

        return $results;
    }

    /**
     * Admin shares por dev_state: misma lógica que OutflowsDashboard
     * admin_total * (cc_surface_state / cc_surface_total)
     */
    private function getAdminShares($season_id, $team_id, $branch_id = null)
    {
        $adminTotal = collect($this->getCostCenterAmounts($season_id, $team_id, $branch_id))
            ->whereIn('development_state_id', $this->getAdminDevStateIds()->all())
            ->sum('no_inv');

        $ccSurfaces = $this->getProductiveSurfacesByDevState($season_id, $branch_id);
        $totalCCSurface = $ccSurfaces->sum();

        $shares = [];
        if ($totalCCSurface > 0 && $adminTotal > 0) {
            foreach ($ccSurfaces as $devStateId => $surface) {
                $shares[] = [
                    'development_state_id' => (int) $devStateId,
                    'admin_share' => round($adminTotal * ($surface / $totalCCSurface), 2),
                ];
            }
        }

        return $shares;
    }

    private function getAdminDevStateIds()
    {
        return DB::table('development_states')
            ->whereRaw("LOWER(REPLACE(name, 'ó', 'o')) LIKE '%administracion%'")
            ->pluck('id');
    }

    private function getProductiveSurfacesByDevState($season_id, $branch_id = null)
    {
        return $this->filterBranch(DB::table('cost_centers'), $branch_id)
            ->where('season_id', $season_id)
            ->whereNotNull('development_state_id')
            ->whereNotIn('development_state_id', $this->getAdminDevStateIds())
            ->where('surface', '>', 0)
            ->select('development_state_id', DB::raw('SUM(surface) as total_surface'))
            ->groupBy('development_state_id')
            ->pluck('total_surface', 'development_state_id');
    }

    private function getSurfaces($season_id, $team_id, $branch_id = null)
    {
        return $this->filterBranchByCostCenter(
            CostCenterVariety::where('season_id', $season_id)->where('team_id', $team_id),
            $branch_id
        )
            ->select('variety_id', 'fruit_id', 'development_state_id', DB::raw('SUM(surface) as surface'))
            ->groupBy('variety_id', 'fruit_id', 'development_state_id')
            ->get()
            ->map(fn($row) => [
                'variety_id'           => $row->variety_id,
                'fruit_id'             => $row->fruit_id,
                'development_state_id' => $row->development_state_id,
                'surface'              => (float) $row->surface,
            ])
            ->toArray();
    }

    /** Sucursales con centros de costo en la temporada */
    private function getBranches($season_id): array
    {
        return DB::table('cost_centers as cc')
            ->leftJoin('branches as b', 'cc.branch_id', '=', 'b.id')
            ->where('cc.season_id', $season_id)
            ->select('cc.branch_id', 'b.name')
            ->distinct()
            ->orderBy('b.name')
            ->get()
            ->map(fn($row) => ['value' => (string) ($row->branch_id ?? 'none'), 'label' => $row->name ?? 'Sin sucursal'])
            ->toArray();
    }

    /** $branch_id: null = todas, 'none' = sin sucursal */
    private function filterBranch($query, $branch_id)
    {
        if ($branch_id === 'none') {
            return $query->whereNull('branch_id');
        }

        return $branch_id ? $query->where('branch_id', $branch_id) : $query;
    }

    private function filterBranchByCostCenter($query, $branch_id)
    {
        return $branch_id ? $query->whereHas('costCenter', fn($q) => $this->filterBranch($q, $branch_id)) : $query;
    }
}
