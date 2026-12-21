<?php

namespace Tests\Unit;

use App\Support\CostCenterKind;
use PHPUnit\Framework\TestCase;

class CostCenterKindTest extends TestCase
{
    public function test_classifies_development_states_by_name(): void
    {
        $this->assertSame(CostCenterKind::ADMINISTRATIVE, CostCenterKind::fromStateName('administracion'));
        $this->assertSame(CostCenterKind::ADMINISTRATIVE, CostCenterKind::fromStateName('Administración'));
        $this->assertSame(CostCenterKind::PERSONAL, CostCenterKind::fromStateName('personales'));
        $this->assertSame(CostCenterKind::PERSONAL, CostCenterKind::fromStateName('  Personal '));
    }

    public function test_every_other_state_and_a_missing_state_are_productive(): void
    {
        foreach (['produccion', 'producción', 'año 0', 'año 1', 'año 4', '', null] as $name) {
            $this->assertSame(CostCenterKind::PRODUCTIVE, CostCenterKind::fromStateName($name), (string) $name);
        }
    }

    public function test_labels_are_readable(): void
    {
        $this->assertSame('administración', CostCenterKind::label(CostCenterKind::ADMINISTRATIVE));
        $this->assertSame('personales', CostCenterKind::label(CostCenterKind::PERSONAL));
        $this->assertSame('productivos', CostCenterKind::label(CostCenterKind::PRODUCTIVE));
    }
}
