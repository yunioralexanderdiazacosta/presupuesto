<?php

namespace Tests\Unit;

use App\Support\CostCenterAllocation;
use PHPUnit\Framework\TestCase;

class CostCenterAllocationTest extends TestCase
{
    public function test_splits_by_surface_when_there_are_hectares(): void
    {
        $shares = CostCenterAllocation::shares(['a' => 2.0, 'b' => 6.0]);

        $this->assertEqualsWithDelta(0.25, $shares['a'], 1e-9);
        $this->assertEqualsWithDelta(0.75, $shares['b'], 1e-9);
    }

    public function test_splits_equally_when_every_cost_center_has_zero_surface(): void
    {
        $shares = CostCenterAllocation::shares(['lo' => 0, 'trap' => 0, 'bv' => 0]);

        foreach ($shares as $share) {
            $this->assertEqualsWithDelta(1 / 3, $share, 1e-9);
        }
        $this->assertEqualsWithDelta(10000, 10000 * array_sum($shares), 1e-6);
    }

    public function test_five_cost_centers_without_surface_get_a_fifth_each(): void
    {
        $shares = CostCenterAllocation::shares(array_fill(0, 5, 0.0));

        $this->assertEqualsWithDelta(2000, 10000 * $shares[0], 1e-6);
    }

    public function test_a_cost_center_without_surface_gets_nothing_when_others_have_hectares(): void
    {
        $shares = CostCenterAllocation::shares(['personal' => 0, 'c2a' => 2.2]);

        $this->assertSame(0.0, $shares['personal']);
        $this->assertEqualsWithDelta(1.0, $shares['c2a'], 1e-9);
    }

    public function test_a_single_cost_center_receives_everything(): void
    {
        $this->assertSame([1.0], CostCenterAllocation::shares([0]));
        $this->assertSame([1.0], CostCenterAllocation::shares([4.5]));
    }

    public function test_shares_always_add_up_to_one(): void
    {
        foreach ([[1, 2, 3], [0, 0], [0.31, 5.46, 0, 1.01], [7]] as $surfaces) {
            $this->assertEqualsWithDelta(1.0, array_sum(CostCenterAllocation::shares($surfaces)), 1e-9);
        }
    }

    public function test_no_cost_centers_means_no_shares(): void
    {
        $this->assertSame([], CostCenterAllocation::shares([]));
        $this->assertSame(0.0, CostCenterAllocation::share(1.0, 1.0, 0));
    }

    public function test_sql_share_uses_surface_or_count(): void
    {
        $sql = CostCenterAllocation::shareSql('cc.surface', 't');

        $this->assertStringContainsString('t.total_surface', $sql);
        $this->assertStringContainsString('t.cc_count', $sql);
        $this->assertStringContainsString('cc.surface / t.total_surface', $sql);
    }
}
