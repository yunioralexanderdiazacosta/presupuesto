<?php

namespace Tests\Feature;

use App\Models\Estimate;
use App\Models\EstimateStatus;
use App\Models\Fruit;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Solo corre contra una base de datos "*_test" (con DatabaseTransactions: nada queda guardado).
 * Ejemplo: $env:DB_DATABASE='presupuesto_test'; php artisan test --filter=EstimateSeasonTest
 */
class EstimateSeasonTest extends TestCase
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

        return [$user, $season, $fruit];
    }

    public function test_estimate_names_are_unique_per_season(): void
    {
        [$user, $first, $fruit] = $this->tenant();
        $second = Season::create(['name' => 'Siguiente', 'team_id' => $user->team_id]);
        $payload = ['name' => 'Poda', 'fruit_id' => $fruit->id];
        $this->actingAs($user);

        $this->withSession(['season_id' => $first->id])->postJson(route('estimate-status.store'), $payload)->assertOk();
        $this->withSession(['season_id' => $first->id])->postJson(route('estimate-status.store'), $payload)
            ->assertJsonValidationErrorFor('name');
        $this->withSession(['season_id' => $second->id])->postJson(route('estimate-status.store'), $payload)->assertOk();

        $this->assertSame(
            [$first->id, $second->id],
            EstimateStatus::where('fruit_id', $fruit->id)->orderBy('id')->pluck('season_id')->map(fn ($id) => (int) $id)->all()
        );
    }

    public function test_estimates_of_another_team_cannot_be_deleted(): void
    {
        [$user, $season] = $this->tenant();
        [$other, $otherSeason, $otherFruit] = $this->tenant();

        // La variedad por cuartel no influye en el borrado: se omite su llave foránea
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $estimate = Estimate::create([
            'cost_center_variety_id' => 1, 'kilos_ha' => 100, 'observations' => '',
            'season_id' => $otherSeason->id, 'team_id' => $other->team_id,
        ]);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->actingAs($user)->withSession(['season_id' => $season->id])
            ->deleteJson(route('estimates.delete', $estimate->id))
            ->assertNotFound();

        $this->assertModelExists($estimate);
    }
}
