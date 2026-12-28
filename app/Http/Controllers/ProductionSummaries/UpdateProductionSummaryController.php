<?php

namespace App\Http\Controllers\ProductionSummaries;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductionSummaries\UpdateProductionSummaryRequest;
use App\Models\ProductionSummary;

use App\Traits\CheckSeasonLocked;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UpdateProductionSummaryController extends Controller
{
    use CheckSeasonLocked;

    public function __invoke($id, UpdateProductionSummaryRequest $request)
    {
        $this->abortIfSeasonLocked();
        $summary = ProductionSummary::whereHas('production', fn($q) => $q
            ->where('season_id', session('season_id'))
            ->where('team_id', Auth::user()->team_id))
            ->find($id);

        if (!$summary) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Resumen no encontrado.'], 404);
            }
            return redirect()->back()->with('error', 'Resumen no encontrado.');
        }

        DB::transaction(function () use ($summary, $request) {
            $summary->net_kilo      = $request->net_kilo ?? null;
            $summary->commercial_cost_per_kg = $request->commercial_cost_per_kg ?? 0;
            $summary->observations  = $request->observations ?? '';
            $summary->save();
            $summary->saveDetail($request->input('cost_centers'));
        });

        $message = 'Resumen de producción actualizado correctamente.';
        if ($request->wantsJson()) {
            return response()->json(['success' => $message]);
        }
        return redirect()->back()->with('success', $message);
    }
}
