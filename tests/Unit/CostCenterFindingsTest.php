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

    private function order(int $product, int $order, string $date, float $dose, ?int $wetting = 1500): array
    {
        return ['product_id' => $product, 'orden_id' => $order, 'tipo_orden' => 'aplicación', 'fecha' => $date, 'dosis' => $dose, 'unidad' => 'LT', 'base' => 'ha', 'mojamiento_real' => $wetting];
    }

    private function withProduct(array $orders): array
    {
        return [
            'dosis_por_orden' => $orders,
            'agroquimicos' => [['productos' => [['product_id' => 10, 'producto' => 'Fungicida A', 'dosis_ha' => 1.4, 'unidad' => 'LT', 'n_aplicaciones' => count($orders)]]]],
        ];
    }

    public function test_compares_the_application_program_of_each_product_even_with_similar_cost(): void
    {
        $a = $this->costCenter(1, 'A', $this->withProduct([
            $this->order(10, 3, '2026-01-10', 0.75, 1500),
            $this->order(10, 4, '2026-02-10', 0.65, null),
        ]));
        $b = $this->costCenter(2, 'B', $this->withProduct([$this->order(10, 5, '2026-03-20', 0.75, 2000)]));

        $findings = CostCenterFindings::build([$a, $b]);
        $program = $this->find($findings, 'Programa de aplicación: Fungicida A');

        $this->assertNull($this->find($findings, 'Producto: Fungicida A'));
        $this->assertSame('2 aplic. · dosis prom. 0,7 LT/ha · del 2026-01-10 al 2026-02-10 · mojamiento real prom. 1500 L/ha', $program['valores']['A']);
        $this->assertSame('1 aplic. · dosis prom. 0,75 LT/ha · del 2026-03-20 al 2026-03-20 · mojamiento real prom. 2000 L/ha', $program['valores']['B']);
        $this->assertFalse($program['solo_en_algunos']);
        $this->assertSame(0.65, $program['aplicaciones']['A'][1]['dosis_planificada']);
        $this->assertNull($program['aplicaciones']['A'][1]['mojamiento_real_l_ha']);

        $count = $this->find($findings, 'Número de aplicaciones de agroquímicos (órdenes distintas)');
        $this->assertEquals(['A' => 2, 'B' => 1], $count['valores']);
        $this->assertSame('A', $count['mayor']);
        $this->assertSame(['A' => 1500.0, 'B' => 2000.0], $this->find($findings, 'Mojamiento real promedio de las aplicaciones de agroquímicos')['valores']);
    }

    public function test_flags_a_product_applied_in_only_one_cost_center_and_ignores_identical_programs(): void
    {
        $orders = [$this->order(10, 3, '2026-01-10', 0.75)];
        $only = CostCenterFindings::build([
            $this->costCenter(1, 'A', $this->withProduct($orders)),
            $this->costCenter(2, 'B'),
        ]);
        $program = $this->find($only, 'Programa de aplicación: Fungicida A');
        $this->assertTrue($program['solo_en_algunos']);
        $this->assertSame('sin aplicaciones', $program['valores']['B']);
        $this->assertArrayNotHasKey('B', $program['aplicaciones']);

        $same = CostCenterFindings::build([
            $this->costCenter(1, 'A', $this->withProduct($orders)),
            $this->costCenter(2, 'B', $this->withProduct([$this->order(10, 9, '2026-01-12', 0.75)])),
        ]);
        $this->assertNull($this->find($same, 'Programa de aplicación: Fungicida A'));
    }

    public function test_warns_when_a_cost_center_has_no_processed_production(): void
    {
        $a = $this->costCenter(1, 'A');
        $b = $this->costCenter(2, 'B', ['kg' => ['total' => 0.0, 'per_ha' => 0.0], 'calibre' => []]);

        $alerts = CostCenterFindings::build([$a, $b])['alertas_datos'];

        $this->assertCount(1, array_filter($alerts, fn($m) => str_contains($m, 'B no tiene producción procesada')));
    }

    private function withAgrochemicals(array $products, array $orders = [], array $extra = []): array
    {
        return array_replace_recursive([
            'dosis_por_orden' => $orders,
            'agroquimicos' => [['productos' => $products]],
        ], $extra);
    }

    public function test_lists_exactly_which_products_the_reference_cost_centers_lack_or_use_alone(): void
    {
        $fungicide = ['product_id' => 10, 'producto' => 'Fungicida A', 'dosis_ha' => 1.4, 'unidad' => 'LT', 'n_aplicaciones' => 2];
        $dormex = ['product_id' => 20, 'producto' => 'Dormex', 'dosis_ha' => 1, 'unidad' => 'LT', 'n_aplicaciones' => 1];

        $best = $this->costCenter(1, 'A', $this->withAgrochemicals([$fungicide, $dormex], [], ['kg' => ['total' => 150000.0, 'per_ha' => 15000.0]]));
        $other = $this->costCenter(2, 'B', $this->withAgrochemicals([$fungicide]));

        $findings = CostCenterFindings::build([$best, $other], '¿qué falta?');
        $reference = $findings['consulta']['productos_segun_cuartel_de_referencia']['cuartel_de_mayor_kg_ha'];

        $this->assertSame('A', $findings['presencia']['referencias']['mayor_kg_ha']);
        $this->assertSame(['Dormex (agroquímico)'], $reference['productos_que_solo_uso_este_cuartel']);
        $this->assertSame([], $reference['productos_que_usaron_otros_cuarteles_y_este_no']);
        $this->assertSame('Dormex', $findings['presencia']['productos'][0]['producto']);
        $this->assertFalse($findings['presencia']['productos'][0]['en_todos']);

        // Si el de mayor rendimiento fuera B, Dormex sería un producto que usó A y a B le falta
        $swapped = CostCenterFindings::build([
            $this->costCenter(1, 'A', $this->withAgrochemicals([$fungicide, $dormex])),
            $this->costCenter(2, 'B', $this->withAgrochemicals([$fungicide], [], ['kg' => ['total' => 150000.0, 'per_ha' => 15000.0]])),
        ], '¿qué falta?');
        $missing = $swapped['consulta']['productos_segun_cuartel_de_referencia']['cuartel_de_mayor_kg_ha']['productos_que_usaron_otros_cuarteles_y_este_no'];

        $this->assertSame([['producto' => 'Dormex', 'tipo' => 'agroquímico', 'usado_en' => ['A']]], $missing);
    }

    public function test_product_detail_ignores_the_relevance_filter_and_links_the_application_to_harvest(): void
    {
        $dormex = ['product_id' => 20, 'producto' => 'Dormex', 'dosis_ha' => 1.5, 'unidad' => 'LT', 'n_aplicaciones' => 1];
        $harvest = ['cosecha' => ['n_guias' => 5, 'primera_guia' => '2026-11-25', 'ultima_guia' => '2026-12-10', 'dias' => 16, 'fecha_media' => '2026-12-01']];

        $a = $this->costCenter(1, 'A', $this->withAgrochemicals([$dormex], [$this->order(20, 7, '2026-08-01', 1.5)], $harvest));
        $b = $this->costCenter(2, 'B', $harvest);

        $findings = CostCenterFindings::build([$a, $b], 'Analiza la incidencia de Dormex en el calibre', ['names' => ['dormex', 'cianamida 500 sl'], 'terms' => ['dormex']]);
        $detail = $findings['consulta']['detalle_producto_por_cuartel'];

        $this->assertSame(['dormex'], $findings['consulta']['productos_mencionados']);
        $this->assertTrue($detail['A']['aplicado']);
        $this->assertSame(1, $detail['A']['aplicaciones']);
        $this->assertSame('2026-08-01', $detail['A']['primera_aplicacion']);
        $this->assertSame(122, $detail['A']['dias_primera_aplicacion_a_cosecha_media']);
        $this->assertSame('1.5 LT/ha', $detail['A']['dosis_planificada_promedio']);
        $this->assertFalse($detail['B']['aplicado']);
        $this->assertSame(50.0, $detail['B']['pct_2j_o_mayor']);
    }

    public function test_product_detail_warns_when_no_compared_cost_center_used_the_product(): void
    {
        $findings = CostCenterFindings::build(
            [$this->costCenter(1, 'A'), $this->costCenter(2, 'B')],
            'Analiza Dormex',
            ['names' => ['dormex'], 'terms' => ['dormex']]
        );

        $this->assertArrayHasKey('aviso', $findings['consulta']['detalle_producto_por_cuartel']);
    }

    public function test_without_a_question_no_query_data_is_added(): void
    {
        $findings = CostCenterFindings::build([$this->costCenter(1, 'A'), $this->costCenter(2, 'B')]);

        $this->assertArrayNotHasKey('consulta', $findings);
        $this->assertArrayNotHasKey('presencia', $findings);
    }
}
