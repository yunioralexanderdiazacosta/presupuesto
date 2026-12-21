<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Regla única para repartir un monto (consumo, tarja, bono, hora extra) entre los centros de costo
 * a los que está imputado. Todo el sistema debe usar esta regla; no replicarla.
 *
 *  - Si algún centro de costo tiene superficie: el reparto es proporcional a la superficie
 *    (un CC de 0 ha recibe 0).
 *  - Si todos tienen superficie 0 (administración, personales...): reparto en partes iguales (monto ÷ n).
 *
 * Siempre se reparte exactamente el 100%: la suma de las partes es el monto, sin repetir ni perder nada.
 * La utilidad equivalente para el frontend es resources/js/utils/costCenterAllocation.js.
 */
class CostCenterAllocation
{
    /** Parte (0 a 1) que le corresponde a un CC, dadas la superficie total y la cantidad de CC de la imputación */
    public static function share(float $surface, float $totalSurface, int $count): float
    {
        if ($count <= 0) {
            return 0.0;
        }

        return $totalSurface > 0 ? $surface / $totalSurface : 1 / $count;
    }

    /**
     * Partes (0 a 1) de cada CC conservando las claves de entrada.
     *
     * @param  array<int|string, float|int|null>  $surfaces
     * @return array<int|string, float>
     */
    public static function shares(array $surfaces): array
    {
        $total = array_sum(array_map(fn($s) => (float) $s, $surfaces));
        $count = count($surfaces);

        return array_map(fn($s) => self::share((float) $s, $total, $count), $surfaces);
    }

    /**
     * Expresión SQL de la parte (0 a 1) de un CC. Requiere las columnas de la subconsulta de totales
     * creada con totalsSubquery(): total de superficie y cantidad de CC de cada imputación.
     */
    public static function shareSql(string $surfaceColumn, string $totalsAlias): string
    {
        return "(CASE WHEN COALESCE({$totalsAlias}.total_surface, 0) > 0"
            . " THEN {$surfaceColumn} / {$totalsAlias}.total_surface"
            . " ELSE 1.0 / NULLIF({$totalsAlias}.cc_count, 0) END)";
    }

    /**
     * Subconsulta con la superficie total y la cantidad de CC de cada imputación (una fila por $keyColumn).
     * Se une con leftJoinSub y se usa con shareSql().
     */
    public static function totalsSubquery(string $pivotTable, string $keyColumn, string $costCenterColumn = 'cost_center_id'): Builder
    {
        return DB::table($pivotTable)
            ->join('cost_centers as alloc_cc', "{$pivotTable}.{$costCenterColumn}", '=', 'alloc_cc.id')
            ->select("{$pivotTable}.{$keyColumn}", DB::raw('SUM(alloc_cc.surface) as total_surface'), DB::raw('COUNT(*) as cc_count'))
            ->groupBy("{$pivotTable}.{$keyColumn}");
    }
}
