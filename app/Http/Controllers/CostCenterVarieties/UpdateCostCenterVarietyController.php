<?php

namespace App\Http\Controllers\CostCenterVarieties;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormCostCenterVarietyRequest;
use App\Models\CostCenter;
use App\Models\CostCenterVariety;
use App\Models\ProductionSummaryCostCenter;
use Illuminate\Validation\ValidationException;

use App\Traits\CheckSeasonLocked;

class UpdateCostCenterVarietyController extends Controller
{
    public function __invoke(CostCenterVariety $costCenterVariety, FormCostCenterVarietyRequest $request)
    {
        // Validar que la suma de superficies (excluyendo el registro actual) no supere la del cuartel
        $costCenter  = CostCenter::findOrFail($request->cost_center_id);
        $existingSum = CostCenterVariety::where('cost_center_id', $request->cost_center_id)
            ->where('season_id', $costCenterVariety->season_id)
            ->where('id', '!=', $costCenterVariety->id)
            ->sum('surface');
        $newTotal = round($existingSum + $request->surface, 4);
        if ($newTotal > $costCenter->surface) {
            throw ValidationException::withMessages([
                'surface' => "La suma de superficies ({$newTotal} ha) supera la superficie total del cuartel ({$costCenter->surface} ha).",
            ]);
        }

        if ((int) $request->variety_id !== (int) $costCenterVariety->variety_id
            && ProductionSummaryCostCenter::where('cost_center_variety_id', $costCenterVariety->id)->exists()) {
            throw ValidationException::withMessages([
                'variety_id' => 'No se puede cambiar la variedad: tiene kilos registrados en el Ingreso Rápido de Producción.',
            ]);
        }

        $costCenterVariety->update([
            'cost_center_id'       => $request->cost_center_id,
            'variety_id'           => $request->variety_id,
            'fruit_id'             => $request->fruit_id,
            'rootstock_id'         => $request->rootstock_id ?: null,
            'development_state_id' => $request->development_state_id ?: null,
            'surface'              => $request->surface,
            'year_plantation'      => $request->year_plantation ?: null,
            'observations'         => $request->observations,
        ]);
    }
}
