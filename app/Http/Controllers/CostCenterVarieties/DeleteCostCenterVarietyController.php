<?php

namespace App\Http\Controllers\CostCenterVarieties;

use App\Http\Controllers\Controller;
use App\Models\CostCenterVariety;
use App\Models\ProductionSummaryCostCenter;
use Illuminate\Validation\ValidationException;

use App\Traits\CheckSeasonLocked;

class DeleteCostCenterVarietyController extends Controller
{
    public function __invoke(CostCenterVariety $costCenterVariety)
    {
        if (ProductionSummaryCostCenter::where('cost_center_variety_id', $costCenterVariety->id)->exists()) {
            throw ValidationException::withMessages([
                'error' => 'No se puede eliminar: tiene kilos registrados en el Ingreso Rápido de Producción.',
            ]);
        }

        $costCenterVariety->delete();
    }
}
