<?php

namespace Tests\Unit;

use App\Services\CostCenterComparisonService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CostCenterComparisonDosesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.comparison_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);
        DB::setDefaultConnection('comparison_test');

        Schema::create('units', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('name');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('unit_id')->nullable();
        });
        foreach (['application_orders', 'fertilizer_orders'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->integer('team_id');
                $table->integer('season_id');
                $table->string('date');
                $table->integer('volume')->nullable();
            });
        }
        Schema::create('cost_centers', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->decimal('surface', 10, 2);
        });
        Schema::create('application_order_cost_center', function (Blueprint $table) {
            $table->integer('application_order_id');
            $table->integer('cost_center_id');
        });
        Schema::create('application_order_product', function (Blueprint $table) {
            $table->integer('application_order_id');
            $table->integer('product_id');
            $table->integer('unit_id')->nullable();
            $table->string('tipo_dosis');
            $table->decimal('dosis_por_100', 10, 4)->nullable();
            $table->decimal('dosis_por_hectarea', 10, 4)->nullable();
        });
        Schema::create('fertilizer_order_product', function (Blueprint $table) {
            $table->integer('fertilizer_order_id');
            $table->integer('product_id');
            $table->integer('unit_id')->nullable();
            $table->decimal('dosis_por_hectarea', 10, 2)->nullable();
        });
        Schema::create('agrochemical_outflows', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('application_order_id');
            $table->integer('product_id');
            $table->integer('team_id');
            $table->integer('season_id');
            $table->integer('cost_center_id');
            $table->string('date');
            $table->decimal('maquinadas', 10, 2)->nullable();
        });
        Schema::create('fertilizer_outflows', function (Blueprint $table) {
            $table->integer('fertilizer_order_id');
            $table->integer('product_id');
            $table->integer('team_id');
            $table->integer('season_id');
            $table->integer('cost_center_id');
            $table->string('date');
        });
        Schema::create('fertilizer_order_cost_center', function (Blueprint $table) {
            $table->integer('fertilizer_order_id');
            $table->integer('cost_center_id');
        });

        DB::table('units')->insert(['id' => 1, 'name' => 'LT']);
        DB::table('products')->insert(['id' => 10, 'unit_id' => 1]);
    }

    private function doses(int $costCenter): array
    {
        $method = new \ReflectionMethod(CostCenterComparisonService::class, 'getDosisPorOrden');
        $method->setAccessible(true);

        return $method->invoke(new CostCenterComparisonService(), 1, 2, $costCenter)->all();
    }

    public function test_agrochemical_doses_are_per_executed_order_and_keep_the_original_base(): void
    {
        DB::table('application_orders')->insert([
            ['id' => 1, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-01-01'],
            ['id' => 2, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-02-01'],
            ['id' => 3, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-03-01'],
            ['id' => 4, 'team_id' => 9, 'season_id' => 2, 'date' => '2026-04-01'],
            ['id' => 5, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-02-02'],
        ]);
        DB::table('application_order_product')->insert([
            ['application_order_id' => 1, 'product_id' => 10, 'unit_id' => null, 'tipo_dosis' => 'por_hectarea', 'dosis_por_100' => null, 'dosis_por_hectarea' => 0.75],
            ['application_order_id' => 2, 'product_id' => 10, 'unit_id' => 1, 'tipo_dosis' => 'por_100_litros', 'dosis_por_100' => 0.0125, 'dosis_por_hectarea' => null],
            ['application_order_id' => 3, 'product_id' => 10, 'unit_id' => 1, 'tipo_dosis' => 'por_hectarea', 'dosis_por_100' => null, 'dosis_por_hectarea' => 0.65],
            ['application_order_id' => 4, 'product_id' => 10, 'unit_id' => 1, 'tipo_dosis' => 'por_hectarea', 'dosis_por_100' => null, 'dosis_por_hectarea' => 2],
            ['application_order_id' => 5, 'product_id' => 10, 'unit_id' => 1, 'tipo_dosis' => 'por_hectarea', 'dosis_por_100' => null, 'dosis_por_hectarea' => 0.65],
        ]);
        DB::table('agrochemical_outflows')->insert([
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-10'],
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-10'],
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-11'],
            ['application_order_id' => 2, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-02-10'],
            ['application_order_id' => 3, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 6, 'date' => '2026-03-10'],
            ['application_order_id' => 4, 'product_id' => 10, 'team_id' => 9, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-04-10'],
            ['application_order_id' => 5, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-02-11'],
        ]);

        $doses = $this->doses(5);

        $this->assertCount(4, $doses);
        $this->assertEquals([1, 1, 2, 5], array_column($doses, 'orden_id'));
        $this->assertSame(['2026-01-10', '2026-01-11', '2026-02-10', '2026-02-11'], array_column($doses, 'fecha'));
        $this->assertEquals([0.75, 0.75, 0.0125, 0.65], array_column($doses, 'dosis'));
        $this->assertSame(['ha', 'ha', '100 L', 'ha'], array_column($doses, 'base'));
        $this->assertSame(['LT', 'LT', 'LT', 'LT'], array_column($doses, 'unidad'));
    }

    public function test_fertilizer_dose_is_shown_for_each_cost_center_in_the_executed_order(): void
    {
        DB::table('fertilizer_orders')->insert([
            ['id' => 8, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-01-01'],
            ['id' => 9, 'team_id' => 1, 'season_id' => 3, 'date' => '2026-01-02'],
        ]);
        DB::table('fertilizer_order_product')->insert([
            ['fertilizer_order_id' => 8, 'product_id' => 10, 'unit_id' => 1, 'dosis_por_hectarea' => 0.65],
            ['fertilizer_order_id' => 9, 'product_id' => 10, 'unit_id' => 1, 'dosis_por_hectarea' => 2],
        ]);
        DB::table('fertilizer_order_cost_center')->insert([
            ['fertilizer_order_id' => 8, 'cost_center_id' => 5],
            ['fertilizer_order_id' => 8, 'cost_center_id' => 6],
            ['fertilizer_order_id' => 9, 'cost_center_id' => 6],
        ]);
        DB::table('fertilizer_outflows')->insert([
            ['fertilizer_order_id' => 8, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-05'],
            ['fertilizer_order_id' => 8, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-05'],
            ['fertilizer_order_id' => 9, 'product_id' => 10, 'team_id' => 1, 'season_id' => 3, 'cost_center_id' => 6, 'date' => '2026-01-06'],
        ]);

        $doses = $this->doses(6);

        $this->assertCount(1, $doses);
        $this->assertEquals(8, $doses[0]['orden_id']);
        $this->assertEquals(0.65, $doses[0]['dosis']);
        $this->assertSame('2026-01-05', $doses[0]['fecha']);
        $this->assertSame('fertilización', $doses[0]['tipo_orden']);
        $this->assertSame([], $this->doses(7));
    }

    public function test_actual_wetting_uses_order_surface_and_recorded_equipment_loads(): void
    {
        DB::table('cost_centers')->insert([
            ['id' => 5, 'surface' => 10],
            ['id' => 6, 'surface' => 30],
            ['id' => 7, 'surface' => 0],
        ]);
        DB::table('application_orders')->insert([
            ['id' => 1, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-01-01', 'volume' => 2000],
            ['id' => 2, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-01-01', 'volume' => 2000],
            ['id' => 3, 'team_id' => 1, 'season_id' => 2, 'date' => '2026-01-01', 'volume' => null],
        ]);
        DB::table('application_order_cost_center')->insert([
            ['application_order_id' => 1, 'cost_center_id' => 5],
            ['application_order_id' => 1, 'cost_center_id' => 6],
            ['application_order_id' => 2, 'cost_center_id' => 7],
            ['application_order_id' => 3, 'cost_center_id' => 5],
        ]);
        foreach ([1, 2, 3] as $orderId) {
            DB::table('application_order_product')->insert([
                'application_order_id' => $orderId, 'product_id' => 10, 'unit_id' => 1,
                'tipo_dosis' => 'por_hectarea', 'dosis_por_hectarea' => 0.75,
            ]);
        }
        DB::table('agrochemical_outflows')->insert([
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-10', 'maquinadas' => 3],
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-10', 'maquinadas' => 3],
            ['application_order_id' => 1, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-11', 'maquinadas' => 2],
            ['application_order_id' => 2, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-12', 'maquinadas' => 3],
            ['application_order_id' => 3, 'product_id' => 10, 'team_id' => 1, 'season_id' => 2, 'cost_center_id' => 5, 'date' => '2026-01-13', 'maquinadas' => 3],
        ]);

        $doses = $this->doses(5);

        $this->assertCount(4, $doses);
        $this->assertSame([150.0, 100.0, null, null], array_column($doses, 'mojamiento_real'));
    }
}
