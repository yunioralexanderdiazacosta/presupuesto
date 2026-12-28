<?php

namespace Tests\Feature;

use App\Http\Controllers\ProfitLossController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Solo corre contra una base de datos "*_test" (con DatabaseTransactions: nada queda guardado).
 * Ejemplo: $env:DB_DATABASE='presupuesto_test'; php artisan test --filter=ProfitLossFuelTest
 */
class ProfitLossFuelTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with(DB::getDatabaseName(), '_test')) {
            $this->markTestSkipped('Estas pruebas solo corren contra una base de datos *_test.');
        }
    }

    public function test_fuel_and_direct_outflows_are_both_counted_once(): void
    {
        $team = 900001;
        $season = 900001;

        // Equipo, temporada y factura no influyen en el cálculo: se omiten sus llaves foráneas
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $costCenter = DB::table('cost_centers')->insertGetId(['name' => 'Cuartel', 'surface' => 10, 'season_id' => $season]);
        DB::table('cost_center_varieties')->insert([
            'cost_center_id' => $costCenter, 'season_id' => $season, 'team_id' => $team,
            'variety_id' => 900001, 'fruit_id' => 900001, 'surface' => 10,
        ]);
        $line = DB::table('invoice_products')->insertGetId(['invoice_id' => 1, 'product_id' => 1, 'unit_price' => 1000, 'amount' => 100]);

        foreach ([null, 900001] as $fuelOutflowId) {
            $outflow = DB::table('outflows')->insertGetId([
                'team_id' => $team, 'season_id' => $season, 'user_id' => 1, 'date' => now(),
                'invoice_product_id' => $line, 'quantity' => 5, 'fuel_outflow_id' => $fuelOutflowId,
            ]);
            DB::table('outflow_cost_center')->insert(['outflow_id' => $outflow, 'cost_center_id' => $costCenter]);
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $method = new ReflectionMethod(ProfitLossController::class, 'getCostsByVariety');
        $method->setAccessible(true);
        $costs = $method->invoke(new ProfitLossController, $season, $team);

        $this->assertSame(10000.0, array_sum(array_column($costs, 'cost_total')));
    }
}
