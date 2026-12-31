<?php

namespace Tests\Feature;

use App\Models\Fruit;
use App\Models\ProductionSummary;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Models\Variety;
use App\Support\DispatchAllocation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Solo corre contra una base de datos "*_test" (con DatabaseTransactions: nada queda guardado).
 * Ejemplo: $env:DB_DATABASE='presupuesto_test'; php artisan test --filter=ProductionSummaryDetailTest
 */
class ProductionSummaryDetailTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with(DB::getDatabaseName(), '_test')) {
            $this->markTestSkipped('Estas pruebas solo corren contra una base de datos *_test.');
        }

        $this->withoutMiddleware();
    }

    /** @return array{user:User, season:Season, variety:Variety, cuarteles:int[]} */
    private function tenant(): array
    {
        $user = User::create([
            'name' => 'Usuario', 'username' => uniqid('u'), 'email' => uniqid() . '@example.test',
            'password' => bcrypt('secret'), 'status' => 1,
        ]);
        $team = Team::create(['name' => uniqid('team'), 'user_id' => $user->id]);
        $user->update(['team_id' => $team->id]);
        $season = Season::create(['name' => 'Temporada', 'team_id' => $team->id]);
        $fruit = Fruit::create(['name' => 'Cerezos', 'team_id' => $team->id]);
        $variety = Variety::create(['name' => 'Lapins', 'fruit_id' => $fruit->id, 'team_id' => $team->id]);

        // El centro de costo no influye en estas pruebas: se omite su llave foránea
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $cuarteles = array_map(fn($surface) => DB::table('cost_center_varieties')->insertGetId([
            'cost_center_id' => 1, 'season_id' => $season->id, 'team_id' => $team->id,
            'variety_id' => $variety->id, 'fruit_id' => $fruit->id, 'surface' => $surface,
        ]), [1, 3]);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        return compact('user', 'season', 'variety', 'cuarteles');
    }

    private function actingIn(array $tenant): static
    {
        return $this->actingAs($tenant['user'])->withSession(['season_id' => $tenant['season']->id]);
    }

    public function test_variety_totals_are_the_sum_of_the_cuartel_detail(): void
    {
        $tenant = $this->tenant();
        [$first, $second] = $tenant['cuarteles'];

        $this->actingIn($tenant)->postJson(route('production-summaries.store'), [[
            'variety_id' => $tenant['variety']->id,
            'kg_harvested' => 999999,
            'cost_centers' => [
                ['cost_center_variety_id' => $first, 'kg_harvested' => 100, 'kg_exported' => 80],
                ['cost_center_variety_id' => $second, 'kg_harvested' => 250.5, 'kg_exported' => 200],
            ],
        ]])->assertOk();

        $summary = ProductionSummary::where('variety_id', $tenant['variety']->id)->sole();
        $this->assertSame(350.5, (float) $summary->kg_harvested);
        $this->assertSame(280.0, (float) $summary->kg_exported);
        $this->assertCount(2, $summary->costCenters);
    }

    public function test_guide_harvest_uses_received_kg_split_between_cuarteles(): void
    {
        $tenant = $this->tenant();
        [$first, $second] = $tenant['cuarteles'];
        $owner = ['team_id' => $tenant['user']->team_id, 'season_id' => $tenant['season']->id];

        // La exportadora, el packing y el centro de costo no influyen: se omiten sus llaves foráneas
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $dispatch = DB::table('production_dispatches')->insertGetId($owner + [
            'exporter_id' => 1, 'packing_house_id' => 1, 'dispatch_date' => '2026-12-01',
            'guide_number' => '1', 'kg_dispatched' => 10000, 'status' => 'processed',
        ]);
        foreach ([$first => 6000, $second => 4000] as $ccv => $kg) {
            DB::table('production_dispatch_cost_centers')->insert([
                'production_dispatch_id' => $dispatch, 'cost_center_variety_id' => $ccv, 'kg_dispatched' => $kg,
            ]);
        }
        DB::table('production_lots')->insert($owner + [
            'production_dispatch_id' => $dispatch, 'lot_number' => 'L1', 'reception_date' => '2026-12-02', 'kg_received' => 10500,
        ]);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->actingIn($tenant)->get(route('production-summaries.index'))->assertInertia(fn($page) => $page
            ->where("guideKg.{$first}.harvested", fn($kg) => abs($kg - 6300) < 0.01)
            ->where("guideKg.{$second}.harvested", fn($kg) => abs($kg - 4200) < 0.01));

        // Los dos cuarteles de prueba pertenecen al centro de costo 1
        $byCostCenter = DispatchAllocation::receivedByCostCenter($owner['team_id'], $owner['season_id'], [1]);
        $this->assertEqualsWithDelta(10500, $byCostCenter->get(1), 0.01);
    }

    public function test_saving_requires_detail_from_the_same_variety(): void
    {
        $tenant = $this->tenant();
        $other = $this->tenant();
        $record = ['variety_id' => $tenant['variety']->id, 'kg_harvested' => 100];

        $this->actingIn($tenant)->postJson(route('production-summaries.store'), [$record])
            ->assertJsonValidationErrorFor('0.cost_centers');

        $record['cost_centers'] = [['cost_center_variety_id' => $other['cuarteles'][0], 'kg_harvested' => 100]];
        $this->actingIn($tenant)->postJson(route('production-summaries.store'), [$record])
            ->assertJsonValidationErrorFor('0.cost_centers');

        $this->assertSame(0, ProductionSummary::where('variety_id', $tenant['variety']->id)->count());
    }

    public function test_another_team_cannot_delete_a_summary(): void
    {
        $owner = $this->tenant();
        $this->actingIn($owner)->postJson(route('production-summaries.store'), [[
            'variety_id' => $owner['variety']->id,
            'cost_centers' => [['cost_center_variety_id' => $owner['cuarteles'][0], 'kg_harvested' => 100]],
        ]])->assertOk();
        $summary = ProductionSummary::where('variety_id', $owner['variety']->id)->sole();

        $this->actingIn($this->tenant())->deleteJson(route('production-summaries.delete', $summary->id))->assertNotFound();

        $this->assertModelExists($summary);
    }
}
