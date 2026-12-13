<?php

namespace Tests\Unit;

use App\Support\CostCenterFindings;
use PHPUnit\Framework\TestCase;

class CostCenterFindingsTest extends TestCase
{
    private function costCenter(int $id, string $name, array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => $id,
            'name' => $name,
            'surface' => 10.0,
            'fruit_name' => 'Cerezos',
            'variety_name' => 'Santina',
            'branch_name' => null,
            'ficha' => ['anios_plantacion' => [2018], 'edad' => 8, 'portainjertos' => ['Colt'], 'estados_desarrollo' => ['produccion']],
            'kg' => ['total' => 100000.0, 'per_ha' => 10000.0],
            'calibre' => [
                ['value' => '2J', 'kg' => 50, 'pct' => 50.0],
                ['value' => 'J', 'kg' => 50, 'pct' => 50.0],
            ],
            'costos_detalle' => [[
                'level1_id' => 1, 'level1' => 'Costos Directos',
                'level2_id' => 2, 'level2' => 'Agroquimicos',
                'level3_id' => 3, 'level3' => 'Fungicidas',
                'product_id' => 10, 'producto' => 'Fungicida A', 'unidad' => 'LT',
                'cantidad' => 10, 'monto' => 1000000.0,
            ]],
            'agroquimicos' => [],
            'fertilizantes' => [],
        ], $overrides);
    }

    private function find(array $findings, string $concepto): ?array
    {
        foreach ($findings['diferencias'] as $d) {
            if ($d['concepto'] === $concepto) {
                return $d;
            }
        }

        return null;
    }

    public function test_caliber_rank_orders_from_small_to_large(): void
    {
        $this->assertTrue(CostCenterFindings::caliberRank('L') < CostCenterFindings::caliberRank('XL'));
        $this->assertTrue(CostCenterFindings::caliberRank('XL') < CostCenterFindings::caliberRank('J'));
        $this->assertTrue(CostCenterFindings::caliberRank('J') < CostCenterFindings::caliberRank('2J'));
        $this->assertTrue(CostCenterFindings::caliberRank('2J') < CostCenterFindings::caliberRank('5J'));
        $this->assertNull(CostCenterFindings::caliberRank('Desconocido'));
    }

    public function test_flags_kg_per_hectare_and_share_of_2j_or_larger(): void
    {
        $a = $this->costCenter(1, 'A');
        $b = $this->costCenter(2, 'B', [
            'kg' => ['total' => 150000.0, 'per_ha' => 15000.0],
            'calibre' => [['pct' => 80.0], ['pct' => 20.0]],
        ]);

        $findings = CostCenterFindings::build([$a, $b]);

        $kg = $this->find($findings, 'Kg por hectárea');
        $this->assertSame('B', $kg['mayor']);
        $this->assertSame(50.0, $kg['diferencia_pct']);

        // A: 50% en 2J o mayor; B: 80% en 2J (la lista de calibres se reemplaza por posición)
        $big = $this->find($findings, '% de la fruta en calibre 2J o mayor');
        $this->assertSame(30.0, $big['diferencia_abs']);
        $this->assertSame('B', $big['mayor']);
    }

    public function test_ignores_differences_below_the_threshold(): void
    {
        $a = $this->costCenter(1, 'A');
        $b = $this->costCenter(2, 'B', ['kg' => ['total' => 104000.0, 'per_ha' => 10400.0]]);

        $findings = CostCenterFindings::build([$a, $b]);

        $this->assertNull($this->find($findings, 'Kg por hectárea'));
    }

    public function test_flags_a_product_applied_in_only_one_cost_center(): void
    {
        $a = $this->costCenter(1, 'A');
        $b = $this->costCenter(2, 'B', ['costos_detalle' => [
            ['level1_id' => 1, 'level1' => 'Costos Directos', 'level2_id' => 2, 'level2' => 'Agroquimicos', 'level3_id' => 3, 'level3' => 'Fungicidas',
                'product_id' => 10, 'producto' => 'Fungicida A', 'unidad' => 'LT', 'cantidad' => 10, 'monto' => 1000000.0],
            ['level1_id' => 1, 'level1' => 'Costos Directos', 'level2_id' => 4, 'level2' => 'Fertilizantes', 'level3_id' => 5, 'level3' => 'Calcio',
                'product_id' => 20, 'producto' => 'Calcio B', 'unidad' => 'KG', 'cantidad' => 5, 'monto' => 900000.0],
        ]]);

        $findings = CostCenterFindings::build([$a, $b]);

        $product = $this->find($findings, 'Producto: Calcio B');
        $this->assertTrue($product['solo_en_algunos']);
        $this->assertSame('B', $product['mayor']);
        $this->assertNull($this->find($findings, 'Producto: Fungicida A'));
    }

    public function test_flags_harvest_timing_only_when_dates_differ_enough(): void
    {
        $harvest = fn(string $mean, string $first, string $last, int $days) => ['cosecha' => [
            'n_guias' => 5, 'primera_guia' => $first, 'ultima_guia' => $last, 'dias' => $days, 'fecha_media' => $mean,
        ]];

        $a = $this->costCenter(1, 'A', $harvest('2026-12-01', '2026-11-25', '2026-12-10', 16));
        $b = $this->costCenter(2, 'B', $harvest('2026-12-14', '2026-12-08', '2026-12-28', 21));
        $near = $this->costCenter(3, 'C', $harvest('2026-12-03', '2026-11-27', '2026-12-12', 16));

        $far = CostCenterFindings::build([$a, $b]);
        $mean = $this->find($far, 'Fecha media de cosecha (según guías de despacho, ponderada por kg)');
        $this->assertSame(13, $mean['diferencia_dias']);
        $this->assertSame('B', $mean['mayor']);
        $this->assertNotNull($this->find($far, 'Período de cosecha (inicio a término)'));

        $close = CostCenterFindings::build([$a, $near]);
        $this->assertNull($this->find($close, 'Fecha media de cosecha (según guías de despacho, ponderada por kg)'));
        $this->assertNull($this->find($close, 'Período de cosecha (inicio a término)'));
    }

    public function test_sends_each_application_with_its_date_dose_and_wetting_to_the_ai(): void
    {
        $a = $this->costCenter(1, 'A', [
            'dosis_por_orden' => [
                ['product_id' => 10, 'orden_id' => 3, 'tipo_orden' => 'aplicación', 'fecha' => '2026-01-10', 'dosis' => '0.7500', 'unidad' => 'LT', 'base' => 'ha', 'mojamiento_real' => 1500],
                ['product_id' => 10, 'orden_id' => 4, 'tipo_orden' => 'aplicación', 'fecha' => '2026-02-10', 'dosis' => '0.6500', 'unidad' => 'LT', 'base' => 'ha', 'mojamiento_real' => null],
            ],
            'agroquimicos' => [['productos' => [['product_id' => 10, 'dosis_ha' => 1.4, 'unidad' => 'LT', 'n_aplicaciones' => 2]]]],
        ]);
        $b = $this->costCenter(2, 'B', ['costos_detalle' => [[
            'level1_id' => 1, 'level1' => 'Costos Directos', 'level2_id' => 2, 'level2' => 'Agroquimicos', 'level3_id' => 3, 'level3' => 'Fungicidas',
            'product_id' => 10, 'producto' => 'Fungicida A', 'unidad' => 'LT', 'cantidad' => 20, 'monto' => 2000000.0,
        ]]]);

        $product = $this->find(CostCenterFindings::build([$a, $b]), 'Producto: Fungicida A');

        $this->assertSame(
            ['fecha' => '2026-01-10', 'tipo' => 'aplicación', 'orden' => 3, 'dosis_planificada' => 0.75, 'unidad_dosis' => 'LT/ha', 'mojamiento_real_l_ha' => 1500],
            $product['aplicaciones']['A'][0]
        );
        $this->assertSame(0.65, $product['aplicaciones']['A'][1]['dosis_planificada']);
        $this->assertNull($product['aplicaciones']['A'][1]['mojamiento_real_l_ha']);
        $this->assertArrayNotHasKey('B', $product['aplicaciones']);
        $this->assertSame(2, $product['consumo_acumulado']['A']['n_aplicaciones']);
    }

    public function test_warns_when_a_cost_center_has_no_processed_production(): void
    {
        $a = $this->costCenter(1, 'A');
        $b = $this->costCenter(2, 'B', ['kg' => ['total' => 0.0, 'per_ha' => 0.0], 'calibre' => []]);

        $alerts = CostCenterFindings::build([$a, $b])['alertas_datos'];

        $this->assertCount(1, array_filter($alerts, fn($m) => str_contains($m, 'B no tiene producción procesada')));
    }
}
