<?php

namespace App\Http\Controllers\CostCenterAnalysis;

use App\Http\Controllers\Controller;
use App\Http\Requests\CostCenterAnalysis\CompareCostCentersRequest;
use App\Services\CostCenterAiAnalysisService;
use App\Services\CostCenterComparisonService;
use App\Services\CostCenterQuestionProducts;
use App\Support\CostCenterFindings;
use Illuminate\Support\Facades\Auth;

class AnalyzeCostCentersWithAiController extends Controller
{
    public function __invoke(
        CompareCostCentersRequest $request,
        CostCenterComparisonService $comparison,
        CostCenterAiAnalysisService $ai,
        CostCenterQuestionProducts $questionProducts
    ) {
        $teamId = Auth::user()->team_id;
        $costCenters = $comparison->build(
            $teamId,
            session('season_id'),
            collect($request->validated('ids'))->map(fn($v) => (int) $v)->values()
        );

        if ($costCenters === null) {
            return response()->json(['message' => 'Uno o más cuarteles no son válidos para esta temporada.'], 422);
        }

        $question = trim(preg_replace('/\s+/u', ' ', (string) $request->validated('question', '')));
        $focus = $question !== '' ? $questionProducts->resolve($question, $teamId) : [];

        // Las diferencias se calculan con reglas fijas; la IA solo las interpreta
        $findings = CostCenterFindings::build(json_decode(json_encode($costCenters), true), $question ?: null, $focus);

        // Sin diferencias relevantes y sin pregunta no hay nada que explicar, así que no se consulta a la IA
        if ($question === '' && empty($findings['diferencias'])) {
            return response()->json([
                'analysis' => [
                    'resumen' => 'No se detectaron diferencias relevantes entre los cuarteles seleccionados.',
                    'hallazgos' => [],
                    'advertencias' => $findings['alertas_datos'],
                ],
                'diferencias' => [],
            ]);
        }

        try {
            $analysis = $ai->analyze($findings, $question ?: null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'analysis' => $analysis,
            'diferencias' => $findings['diferencias'],
            'presencia' => $findings['presencia'] ?? null,
        ]);
    }
}
