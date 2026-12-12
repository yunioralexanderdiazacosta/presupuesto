<?php

namespace App\Http\Controllers\CostCenterAnalysis;

use App\Http\Controllers\Controller;
use App\Http\Requests\CostCenterAnalysis\CompareCostCentersRequest;
use App\Services\CostCenterComparisonService;
use Illuminate\Support\Facades\Auth;

class CompareCostCentersController extends Controller
{
    public function __invoke(CompareCostCentersRequest $request, CostCenterComparisonService $comparison)
    {
        $costCenters = $comparison->build(
            Auth::user()->team_id,
            session('season_id'),
            collect($request->validated('ids'))->map(fn($v) => (int) $v)->values()
        );

        if ($costCenters === null) {
            return response()->json(['message' => 'Uno o más cuarteles no son válidos para esta temporada.'], 422);
        }

        return response()->json(['cost_centers' => $costCenters]);
    }
}
