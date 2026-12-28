<?php

use App\Support\CostCenterAllocation;
use App\Support\ProportionalSplit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_summary_cost_centers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_summary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cost_center_variety_id')->constrained()->cascadeOnDelete();
            $table->decimal('kg_harvested', 12, 2)->default(0);
            $table->decimal('kg_exported', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['production_summary_id', 'cost_center_variety_id'], 'ps_cost_center_unique');
        });

        DB::transaction(fn() => $this->splitExistingSummaries());
    }

    public function down(): void
    {
        Schema::dropIfExists('production_summary_cost_centers');
    }

    /**
     * Los resúmenes ya cargados solo tienen el total por variedad: se reparte por hectáreas
     * entre los cuarteles de esa variedad en la temporada.
     */
    private function splitExistingSummaries(): void
    {
        $summaries = DB::table('production_summaries as ps')
            ->join('productions as p', 'p.id', '=', 'ps.production_id')
            ->get(['ps.id', 'ps.variety_id', 'ps.kg_harvested', 'ps.kg_exported', 'p.season_id', 'p.team_id']);

        foreach ($summaries as $summary) {
            $surfaces = DB::table('cost_center_varieties')
                ->where('season_id', $summary->season_id)
                ->where('team_id', $summary->team_id)
                ->where('variety_id', $summary->variety_id)
                ->pluck('surface', 'id')
                ->all();

            $shares = CostCenterAllocation::shares($surfaces);
            $harvested = ProportionalSplit::split((float) $summary->kg_harvested, $shares);
            $exported = ProportionalSplit::split((float) $summary->kg_exported, $shares);

            foreach (array_keys($shares) as $costCenterVarietyId) {
                if ($harvested[$costCenterVarietyId] <= 0 && $exported[$costCenterVarietyId] <= 0) {
                    continue;
                }

                DB::table('production_summary_cost_centers')->insert([
                    'production_summary_id' => $summary->id,
                    'cost_center_variety_id' => $costCenterVarietyId,
                    'kg_harvested' => $harvested[$costCenterVarietyId],
                    'kg_exported' => $exported[$costCenterVarietyId],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
