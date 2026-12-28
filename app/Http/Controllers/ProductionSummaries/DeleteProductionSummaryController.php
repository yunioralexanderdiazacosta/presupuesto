<?php

namespace App\Http\Controllers\ProductionSummaries;

use App\Http\Controllers\Controller;
use App\Models\ProductionSummary;

use App\Traits\CheckSeasonLocked;
use Illuminate\Support\Facades\Auth;

class DeleteProductionSummaryController extends Controller
{
    use CheckSeasonLocked;

    public function __invoke($id)
    {
        $this->abortIfSeasonLocked();
        $summary = ProductionSummary::whereHas('production', fn($q) => $q
            ->where('season_id', session('season_id'))
            ->where('team_id', Auth::user()->team_id))
            ->find($id);

        if ($summary) {
            $summary->delete();
            $message = 'Resumen de producción eliminado correctamente.';
            if (request()->wantsJson()) {
                return response()->json(['success' => $message]);
            }
            return redirect()->back()->with('success', $message);
        }

        $errorMsg = 'Resumen no encontrado.';
        if (request()->wantsJson()) {
            return response()->json(['error' => $errorMsg], 404);
        }
        return redirect()->back()->with('error', $errorMsg);
    }
}
