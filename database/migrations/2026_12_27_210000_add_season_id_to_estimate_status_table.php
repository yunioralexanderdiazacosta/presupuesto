<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimate_status', function (Blueprint $table) {
            $table->foreignId('season_id')->nullable()->after('fruit_id')->constrained('seasons')->cascadeOnDelete();
        });

        DB::transaction(function () {
            $this->assignSeasonsFromEstimates();
            $this->assignSeasonsToUnusedNames();
        });
    }

    public function down(): void
    {
        // Los nombres separados por temporada quedan como registros independientes
        Schema::table('estimate_status', function (Blueprint $table) {
            $table->dropConstrainedForeignId('season_id');
        });
    }

    /**
     * Cada nombre queda en la temporada donde tiene datos; si tiene datos en varias, se duplica.
     * Los dashboards toman como estimación más reciente la de mayor id, así que dentro de cada
     * temporada los ids deben conservar el orden original.
     */
    private function assignSeasonsFromEstimates(): void
    {
        $usage = DB::table('estimates')
            ->whereNotNull('estimate_status_id')
            ->select('season_id', 'estimate_status_id')
            ->distinct()
            ->orderBy('season_id')
            ->orderBy('estimate_status_id')
            ->get()
            ->groupBy('season_id');

        $claimed = [];
        $replaced = [];

        foreach ($usage as $seasonId => $rows) {
            $previousId = 0;

            foreach ($rows as $row) {
                $id = $row->estimate_status_id;

                if (!isset($claimed[$id]) && $id > $previousId) {
                    DB::table('estimate_status')->where('id', $id)->update(['season_id' => $seasonId]);
                    $claimed[$id] = true;
                    $previousId = $id;
                    continue;
                }

                $copy = (array) DB::table('estimate_status')->find($id);
                unset($copy['id']);
                $copy['season_id'] = $seasonId;
                $previousId = DB::table('estimate_status')->insertGetId($copy);

                DB::table('estimates')
                    ->where('estimate_status_id', $id)
                    ->where('season_id', $seasonId)
                    ->update(['estimate_status_id' => $previousId]);
                $replaced[$id] = true;
            }
        }

        // Originales que quedaron sin datos porque su temporada recibió una copia
        DB::table('estimate_status')->whereIn('id', array_keys(array_diff_key($replaced, $claimed)))->delete();
    }

    /**
     * Nombres sin datos: van a la temporada del equipo que existía cuando se crearon.
     */
    private function assignSeasonsToUnusedNames(): void
    {
        $unused = DB::table('estimate_status as es')
            ->join('fruits as f', 'f.id', '=', 'es.fruit_id')
            ->whereNull('es.season_id')
            ->get(['es.id', 'es.created_at', 'f.team_id']);

        foreach ($unused as $status) {
            $seasons = DB::table('seasons')->where('team_id', $status->team_id)->orderByDesc('id')->get(['id', 'created_at']);
            $season = $seasons->first(fn ($s) => $status->created_at && $s->created_at <= $status->created_at)
                ?? $seasons->first();

            if ($season) {
                DB::table('estimate_status')->where('id', $status->id)->update(['season_id' => $season->id]);
            }
        }
    }
};
