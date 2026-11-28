<?php

namespace Tests\Feature;

use App\Models\ProductionDispatch;
use App\Models\ProductionLot;
use App\Models\ProductionProcess;
use App\Http\Controllers\ProductionAnalysis\ClassificationAnalysisController;
use App\Http\Requests\ProductionProcesses\FormProductionProcessRequest;
use App\Services\ProductionProcessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Tests\TestCase;

class ProductionProcessServiceTest extends TestCase
{
    private ProductionProcessService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Base en memoria con solo las tablas del módulo (las migraciones del proyecto son para MySQL)
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('production_dispatches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('team_id');
            $t->unsignedBigInteger('season_id');
            $t->string('status')->default('dispatched');
            $t->date('process_date')->nullable();
            foreach (['kg_dispatched', 'kg_received', 'kg_exported', 'kg_national', 'kg_industrial', 'kg_waste'] as $c) {
                $t->decimal($c, 12, 2)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('production_lots', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('production_dispatch_id');
            $t->unsignedBigInteger('team_id');
            $t->unsignedBigInteger('season_id');
            $t->string('lot_number');
            $t->date('reception_date')->nullable();
            $t->decimal('kg_received', 12, 2);
            $t->text('observations')->nullable();
            $t->string('status')->default('received');
            $t->date('process_date')->nullable();
            foreach (['kg_to_process', 'kg_exported', 'kg_national', 'kg_industrial', 'kg_waste'] as $c) {
                $t->decimal($c, 12, 2)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('production_processes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('team_id');
            $t->unsignedBigInteger('season_id');
            $t->string('process_number');
            $t->date('process_date');
            foreach (['kg_to_process', 'kg_exported', 'kg_national', 'kg_industrial', 'kg_waste'] as $c) {
                $t->decimal($c, 12, 2)->default(0);
            }
            $t->timestamps();
        });
        Schema::create('production_process_lots', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('production_process_id');
            $t->unsignedBigInteger('production_lot_id');
            foreach (['kg_to_process', 'kg_exported', 'kg_national', 'kg_industrial', 'kg_waste'] as $c) {
                $t->decimal($c, 12, 2)->default(0);
            }
            $t->timestamps();
        });
        Schema::create('production_dispatch_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('production_dispatch_id');
            $t->unsignedBigInteger('production_lot_id');
            $t->unsignedBigInteger('production_process_id')->nullable();
            $t->string('classification_type');
            $t->string('classification_value');
            $t->string('color_value')->nullable();
            $t->decimal('kg', 12, 2);
            $t->decimal('percentage', 5, 2)->nullable();
            $t->integer('boxes')->nullable();
            $t->timestamps();
        });

        $this->service = new ProductionProcessService();
    }

    private function lot(int $dispatchId, string $number, float $kg): ProductionLot
    {
        return ProductionLot::create([
            'production_dispatch_id' => $dispatchId,
            'team_id' => 1,
            'season_id' => 1,
            'lot_number' => $number,
            'kg_received' => $kg,
            'status' => 'received',
        ]);
    }

    private function dispatch(): ProductionDispatch
    {
        return ProductionDispatch::create(['team_id' => 1, 'season_id' => 1, 'kg_dispatched' => 1000, 'status' => 'received']);
    }

    private function payload(array $lots, array $overrides = []): array
    {
        return $overrides + [
            'process_number' => '45',
            'process_date' => '2026-11-19',
            'kg_exported' => 300,
            'kg_national' => 50,
            'lots' => $lots,
            'items' => [
                ['classification_type' => 'caliber', 'classification_value' => 'J', 'kg' => 300, 'boxes' => null],
            ],
        ];
    }

    public function test_one_process_over_three_lots_of_two_dispatches_is_prorated_per_lot(): void
    {
        $d1 = $this->dispatch();
        $d2 = $this->dispatch();
        $a = $this->lot($d1->id, 'A', 50);
        $b = $this->lot($d1->id, 'B', 200);
        $c = $this->lot($d2->id, 'C', 100);

        $process = $this->service->save(null, $this->payload([
            ['id' => $a->id, 'kg' => 50], ['id' => $b->id, 'kg' => 200], ['id' => $c->id, 'kg' => 100],
        ]), 1, 1);

        $this->assertEquals(350, $process->kg_to_process);
        $this->assertEquals([42.86, 171.43, 85.71], $process->items()->orderBy('production_lot_id')->pluck('kg')->map(fn($v) => (float) $v)->all());
        $this->assertEquals(300, $process->items()->sum('kg'));

        $this->assertEquals([7.14, 28.57, 14.29], $process->allocations()->orderBy('production_lot_id')->pluck('kg_national')->map(fn($v) => (float) $v)->all());

        $b->refresh();
        $this->assertSame('processed', $b->status);
        $this->assertEquals(200, $b->kg_to_process);
        $this->assertEquals(171.43, $b->items()->first()->kg);

        // Los totales de cada guía salen de sus propios lotes
        $this->assertEquals(250, $d1->fresh()->kg_received);
        $this->assertEquals(100, $d2->fresh()->kg_received);
        $this->assertSame('processed', $d2->fresh()->status);
    }

    public function test_color_caliber_combinations_are_prorated_without_exceeding_each_lots_exported_kilos(): void
    {
        $d = $this->dispatch();
        $a = $this->lot($d->id, 'A', 1);
        $b = $this->lot($d->id, 'B', 1);
        $c = $this->lot($d->id, 'C', 1);

        $process = $this->service->save(null, $this->payload([
            ['id' => $a->id, 'kg' => 1], ['id' => $b->id, 'kg' => 1], ['id' => $c->id, 'kg' => 1],
        ], [
            'kg_exported' => 0.02,
            'kg_national' => 0,
            'items' => [
                ['classification_type' => 'caliber', 'classification_value' => 'J', 'color_value' => 'Light', 'kg' => 0.01],
                ['classification_type' => 'caliber', 'classification_value' => 'J', 'color_value' => 'Dark', 'kg' => 0.01],
            ],
        ]), 1, 1);

        $this->assertEquals(0.01, $process->items()->where('color_value', 'Light')->sum('kg'));
        $this->assertEquals(0.01, $process->items()->where('color_value', 'Dark')->sum('kg'));
        foreach ($process->allocations as $allocation) {
            $this->assertLessThanOrEqual(
                (float) $allocation->kg_exported,
                (float) $process->items()->where('production_lot_id', $allocation->production_lot_id)->sum('kg')
            );
        }
    }

    public function test_old_independent_classifications_are_preserved_when_editing(): void
    {
        $d = $this->dispatch();
        $lot = $this->lot($d->id, 'A', 100);
        $items = [
            ['classification_type' => 'caliber', 'classification_value' => 'J', 'kg' => 60],
            ['classification_type' => 'color', 'classification_value' => 'Light', 'kg' => 60],
        ];
        $data = $this->payload([['id' => $lot->id, 'kg' => 100]], ['kg_exported' => 60, 'kg_national' => 0, 'items' => $items]);
        $process = $this->service->save(null, $data, 1, 1);
        $this->service->save($process, $data, 1, 1);

        $this->assertEquals(60, $process->items()->where('classification_type', 'color')->whereNull('color_value')->sum('kg'));
        $this->assertEquals(60, $process->items()->where('classification_type', 'caliber')->whereNull('color_value')->sum('kg'));
    }

    public function test_analysis_combines_historical_and_matrix_totals_without_inventing_a_cross(): void
    {
        Schema::create('fruits', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->string('name');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->unsignedBigInteger('season_id'); $t->string('name');
        });
        Schema::create('company_reasons', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->string('name');
        });
        Schema::create('cost_centers', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedBigInteger('branch_id')->nullable(); $t->unsignedBigInteger('company_reason_id')->nullable();
        });
        Schema::create('varieties', function (Blueprint $t) {
            $t->id(); $t->string('name');
        });
        Schema::create('cost_center_varieties', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->unsignedBigInteger('season_id');
            $t->unsignedBigInteger('cost_center_id'); $t->unsignedBigInteger('variety_id');
            $t->unsignedBigInteger('fruit_id'); $t->decimal('surface', 8, 2);
        });
        Schema::create('production_dispatch_cost_centers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('production_dispatch_id'); $t->unsignedBigInteger('cost_center_variety_id');
            $t->decimal('kg_dispatched', 12, 2);
        });
        Schema::create('fruit_classification_types', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->unsignedBigInteger('fruit_id');
            $t->string('type'); $t->string('value'); $t->integer('sort_order');
        });
        Schema::create('classification_groups', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('team_id'); $t->unsignedBigInteger('fruit_id');
            $t->string('classification_type'); $t->string('name'); $t->text('values'); $t->integer('sort_order');
        });

        DB::table('fruits')->insert(['id' => 1, 'team_id' => 1, 'name' => 'Cereza']);
        DB::table('cost_centers')->insert(['id' => 1, 'name' => 'Cuartel']);
        DB::table('varieties')->insert(['id' => 1, 'name' => 'Variedad']);
        DB::table('cost_center_varieties')->insert([
            'id' => 1, 'team_id' => 1, 'season_id' => 1, 'cost_center_id' => 1, 'variety_id' => 1, 'fruit_id' => 1, 'surface' => 1,
        ]);
        $dispatch = $this->dispatch();
        $dispatch->update(['status' => 'processed', 'kg_dispatched' => 100, 'kg_exported' => 100]);
        $lot = $this->lot($dispatch->id, 'A', 100);
        DB::table('production_dispatch_cost_centers')->insert([
            'production_dispatch_id' => $dispatch->id, 'cost_center_variety_id' => 1, 'kg_dispatched' => 100,
        ]);
        foreach ([
            ['classification_type' => 'caliber', 'classification_value' => 'J', 'color_value' => 'Light', 'kg' => 10],
            ['classification_type' => 'caliber', 'classification_value' => 'J', 'color_value' => null, 'kg' => 30],
            ['classification_type' => 'color', 'classification_value' => 'Light', 'color_value' => null, 'kg' => 20],
        ] as $item) {
            DB::table('production_dispatch_items')->insert($item + ['production_dispatch_id' => $dispatch->id, 'production_lot_id' => $lot->id]);
        }

        session(['season_id' => 1]);
        Auth::shouldReceive('user')->andReturn((object) ['team_id' => 1]);
        Inertia::shouldReceive('render')->once()->withArgs(function ($component, $props) {
            $row = $props['rows']->first();
            $this->assertSame('ProductionAnalysis/Classifications', $component);
            $this->assertEquals(40, $row['classifications']['caliber']->first()['kg']);
            $this->assertEquals(30, $row['classifications']['color']->first()['kg']);
            $this->assertCount(1, $row['color_caliber']);
            $this->assertEquals(10, $row['color_caliber']->first()['kg']);
            return true;
        });

        (new ClassificationAnalysisController())();
    }

    public function test_process_validation_rejects_mixed_duplicate_and_excess_matrix_entries(): void
    {
        Schema::create('production_dispatch_cost_centers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('production_dispatch_id'); $t->unsignedBigInteger('cost_center_variety_id');
        });
        Schema::create('cost_center_varieties', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('fruit_id');
        });
        $dispatch = $this->dispatch();
        $lot = $this->lot($dispatch->id, 'A', 100);
        DB::table('cost_center_varieties')->insert(['id' => 1, 'fruit_id' => 1]);
        DB::table('production_dispatch_cost_centers')->insert(['production_dispatch_id' => $dispatch->id, 'cost_center_variety_id' => 1]);
        session(['season_id' => 1]);
        Auth::shouldReceive('user')->andReturn((object) ['team_id' => 1]);

        $matrixItem = ['classification_type' => 'caliber', 'classification_value' => 'J', 'color_value' => 'Light', 'kg' => 60];
        foreach ([
            [$matrixItem, ['classification_type' => 'color', 'classification_value' => 'Light', 'kg' => 10]],
            [$matrixItem, $matrixItem],
            [$matrixItem, ['classification_type' => 'caliber', 'classification_value' => 'XL', 'color_value' => 'Dark', 'kg' => 50]],
        ] as $items) {
            $data = $this->payload([['id' => $lot->id, 'kg' => 100]], [
                'kg_exported' => 100, 'kg_national' => 0, 'items' => $items,
            ]);
            $request = FormProductionProcessRequest::create('/', 'POST', $data);
            $validator = Validator::make($data, $request->rules());
            $request->withValidator($validator);
            $this->assertTrue($validator->fails());
            $this->assertTrue($validator->errors()->has('items'));
        }

        foreach ([60, 120] as $kgExported) {
            $data = $this->payload([['id' => $lot->id, 'kg' => 100]], [
                'kg_exported' => $kgExported, 'kg_national' => 0, 'items' => [],
            ]);
            $request = FormProductionProcessRequest::create('/', 'POST', $data);
            $validator = Validator::make($data, $request->rules());
            $request->withValidator($validator);
            $this->assertTrue($validator->errors()->has('kg_exported'), "kg_exported={$kgExported} debe rechazarse");
        }

        $data = $this->payload([['id' => $lot->id, 'kg' => 100]], [
            'kg_exported' => 60, 'kg_national' => 40, 'items' => [],
        ]);
        $request = FormProductionProcessRequest::create('/', 'POST', $data);
        $validator = Validator::make($data, $request->rules());
        $request->withValidator($validator);
        $this->assertFalse($validator->fails());
    }

    public function test_lot_can_join_a_second_process_with_its_remaining_balance_and_results_accumulate(): void
    {
        $d = $this->dispatch();
        $lot = $this->lot($d->id, 'A', 100);

        $this->service->save(null, $this->payload([['id' => $lot->id, 'kg' => 60]], ['process_number' => '45', 'kg_exported' => 40, 'kg_national' => 20, 'items' => []]), 1, 1);
        $this->service->save(null, $this->payload([['id' => $lot->id, 'kg' => 40]], ['process_number' => '46', 'kg_exported' => 30, 'kg_national' => 10, 'items' => []]), 1, 1);

        $lot->refresh();
        $this->assertEquals(100, $lot->kg_to_process);
        $this->assertEquals(70, $lot->kg_exported);
        $this->assertEquals(30, $lot->kg_national);
        $this->assertSame(2, $lot->allocations()->count());
    }

    public function test_editing_a_process_to_drop_a_lot_returns_it_to_received(): void
    {
        $d = $this->dispatch();
        $a = $this->lot($d->id, 'A', 100);
        $b = $this->lot($d->id, 'B', 100);

        $process = $this->service->save(null, $this->payload([['id' => $a->id, 'kg' => 100], ['id' => $b->id, 'kg' => 100]]), 1, 1);
        $this->service->save($process, $this->payload([['id' => $a->id, 'kg' => 100]], ['kg_exported' => 100, 'kg_national' => 0, 'items' => []]), 1, 1);

        $this->assertSame('received', $b->fresh()->status);
        $this->assertNull($b->fresh()->kg_to_process);
        $this->assertSame('processed', $a->fresh()->status);
        $this->assertSame(1, ProductionProcess::find($process->id)->allocations()->count());
        $this->assertSame(0, DB::table('production_dispatch_items')->where('production_lot_id', $b->id)->count());
    }

    public function test_deleting_a_process_releases_its_lots(): void
    {
        $d = $this->dispatch();
        $a = $this->lot($d->id, 'A', 100);

        $process = $this->service->save(null, $this->payload([['id' => $a->id, 'kg' => 100]], ['kg_exported' => 100, 'kg_national' => 0, 'items' => []]), 1, 1);
        $this->service->delete($process);

        $this->assertSame('received', $a->fresh()->status);
        $this->assertSame('received', $d->fresh()->status);
        $this->assertNull($d->fresh()->kg_exported);
    }

    public function test_refresh_after_lots_removed_recalculates_or_removes_the_process(): void
    {
        $d = $this->dispatch();
        $a = $this->lot($d->id, 'A', 100);
        $b = $this->lot($d->id, 'B', 100);

        $process = $this->service->save(null, $this->payload([['id' => $a->id, 'kg' => 100], ['id' => $b->id, 'kg' => 100]], ['kg_exported' => 100, 'kg_national' => 100, 'items' => []]), 1, 1);

        DB::table('production_process_lots')->where('production_lot_id', $b->id)->delete();
        $this->service->refreshAfterLotsRemoved([$process->id]);
        $this->assertEquals(100, $process->fresh()->kg_to_process);
        $this->assertEquals(50, $process->fresh()->kg_exported);

        DB::table('production_process_lots')->delete();
        $this->service->refreshAfterLotsRemoved([$process->id]);
        $this->assertNull(ProductionProcess::find($process->id));
    }
}
