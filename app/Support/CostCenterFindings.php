<?php

namespace App\Support;

/**
 * Detecta, con reglas fijas, las diferencias relevantes entre cuarteles comparados
 * (rendimiento, calibre, costos, productos y ficha de la plantación).
 *
 * Es la base del análisis con IA: los números salen siempre de aquí y la IA solo los interpreta.
 * Recibe los cuarteles tal como los entrega CostCenterComparisonService (como arrays).
 */
class CostCenterFindings
{
    /** Diferencia relativa (%) mínima para considerar relevante un valor */
    public const MIN_PCT = 10;

    /** Diferencia mínima del % de un calibre, en puntos porcentuales */
    public const MIN_PP = 5;

    /** Un costo debe pesar al menos este % del costo total por hectárea promedio */
    public const MIN_WEIGHT_PCT = 2;

    /** Diferencia mínima (en días) entre fechas medias de cosecha para considerarla relevante */
    public const MIN_HARVEST_DAYS = 5;

    private const MAX_LEVEL1 = 4;
    private const MAX_LEVEL2 = 8;
    private const MAX_LEVEL3 = 10;
    private const MAX_PRODUCTS = 12;

    /** Máximo de aplicaciones detalladas por producto y cuartel que se entregan a la IA */
    private const MAX_APPLICATIONS = 10;

    /** Menor a mayor: "2J o mayor" es rango 4 en adelante */
    private const MIN_RANK_2J = 4;

    /**
     * @param  array<int, array>  $costCenters
     * @return array{cuarteles: array, diferencias: array, alertas_datos: array}
     */
    public static function build(array $costCenters): array
    {
        $profiles = self::profiles($costCenters);

        return [
            'cuarteles' => array_map(fn($p) => $p['resumen'], $profiles),
            'diferencias' => self::differences($profiles),
            'alertas_datos' => self::alerts($profiles),
        ];
    }

    /**
     * Rango del calibre de cereza de menor a mayor (L < XL < J < 2J < 3J...). null si no se reconoce.
     */
    public static function caliberRank(string $value): ?int
    {
        $v = strtoupper(trim($value));

        return match (true) {
            $v === 'L' => 1,
            $v === 'XL' => 2,
            $v === 'J' => 3,
            (bool) preg_match('/^(\d+)J$/', $v, $m) => (int) $m[1] + 2,
            default => null,
        };
    }

    private static function profiles(array $costCenters): array
    {
        $names = array_column($costCenters, 'name');
        $duplicated = array_keys(array_filter(array_count_values($names), fn($c) => $c > 1));

        return array_map(function ($cc) use ($duplicated) {
            $label = in_array($cc['name'], $duplicated, true) ? $cc['name'] . ' (#' . $cc['id'] . ')' : $cc['name'];
            $surface = (float) ($cc['surface'] ?? 0);
            $perHa = fn(float $amount) => $surface > 0 ? $amount / $surface : 0.0;

            $level1 = $level2 = $level3 = $products = [];
            $totalCost = 0.0;
            foreach ($cc['costos_detalle'] ?? [] as $row) {
                $amount = (float) $row['monto'];
                $totalCost += $amount;
                $l1 = $row['level1'];
                $l2 = $l1 . ' > ' . $row['level2'];
                $l3 = $l2 . ' > ' . $row['level3'];
                $level1[$l1] = ($level1[$l1] ?? 0) + $amount;
                $level2[$l2] = ($level2[$l2] ?? 0) + $amount;
                $level3[$l3] = ($level3[$l3] ?? 0) + $amount;

                $key = ($row['product_id'] ?? 'x') . ':' . $row['producto'];
                $products[$key]['nombre'] = $row['producto'];
                $products[$key]['product_id'] = $row['product_id'] ?? null;
                $products[$key]['monto'] = ($products[$key]['monto'] ?? 0) + $amount;
            }

            $dosage = [];
            foreach (array_merge($cc['agroquimicos'] ?? [], $cc['fertilizantes'] ?? []) as $sub) {
                foreach ($sub['productos'] ?? [] as $p) {
                    $dosage[(string) $p['product_id']] = [
                        'cantidad_acumulada_por_ha' => $p['dosis_ha'],
                        'unidad' => $p['unidad'],
                        'n_aplicaciones' => $p['n_aplicaciones'],
                    ];
                }
            }

            // Dosis de cada orden con su fecha y, en agroquímicos, el mojamiento real
            $applications = [];
            foreach ($cc['dosis_por_orden'] ?? [] as $d) {
                $application = [
                    'fecha' => !empty($d['fecha']) ? substr((string) $d['fecha'], 0, 10) : null,
                    'tipo' => $d['tipo_orden'],
                    'orden' => $d['orden_id'],
                    'dosis_planificada' => ($d['dosis'] ?? null) === null ? null : (float) $d['dosis'],
                    'unidad_dosis' => (($d['unidad'] ?? '') ?: 'unidad') . '/' . $d['base'],
                ];
                if ($d['tipo_orden'] === 'aplicación') {
                    $application['mojamiento_real_l_ha'] = $d['mojamiento_real'] ?? null;
                }
                $applications[(string) $d['product_id']][] = $application;
            }

            $calibre = [];
            foreach ($cc['calibre'] ?? [] as $c) {
                $calibre[(string) $c['value']] = (float) $c['pct'];
            }

            $kgHa = (float) ($cc['kg']['per_ha'] ?? 0);
            $costHa = $perHa($totalCost);

            return [
                'label' => $label,
                'cc' => $cc,
                'surface' => $surface,
                'kg_total' => (float) ($cc['kg']['total'] ?? 0),
                'kg_ha' => $kgHa,
                'calibre' => $calibre,
                'pct_2j' => self::pct2jOrLarger($calibre),
                'cost_ha' => $costHa,
                'cost_kg' => $kgHa > 0 ? $costHa / $kgHa : null,
                'level1' => array_map($perHa, $level1),
                'level2' => array_map($perHa, $level2),
                'level3' => array_map($perHa, $level3),
                'products' => array_map(fn($p) => $p + ['costo_ha' => $perHa($p['monto'])], $products),
                'dosage' => $dosage,
                'applications' => $applications,
                'resumen' => self::summary($label, $cc, $surface, $kgHa, $costHa, $calibre, $perHa, $level1, $level2),
            ];
        }, $costCenters);
    }

    /** % de los kg con calibre 2J o mayor, sobre los calibres reconocibles */
    private static function pct2jOrLarger(array $calibre): ?float
    {
        $total = $big = 0.0;
        foreach ($calibre as $value => $pct) {
            $rank = self::caliberRank((string) $value);
            if ($rank === null) {
                continue;
            }
            $total += $pct;
            if ($rank >= self::MIN_RANK_2J) {
                $big += $pct;
            }
        }

        return $total > 0 ? round($big / $total * 100, 1) : null;
    }

    private static function summary(string $label, array $cc, float $surface, float $kgHa, float $costHa, array $calibre, \Closure $perHa, array $level1, array $level2): array
    {
        $big = self::pct2jOrLarger($calibre);
        $ficha = $cc['ficha'] ?? [];

        return [
            'nombre' => $label,
            'frutal' => $cc['fruit_name'] ?? null,
            'variedad' => $cc['variety_name'] ?? null,
            'sucursal' => $cc['branch_name'] ?? null,
            'superficie_ha' => round($surface, 2),
            'anios_plantacion' => $ficha['anios_plantacion'] ?? [],
            'edad_anios' => $ficha['edad'] ?? null,
            'portainjertos' => $ficha['portainjertos'] ?? [],
            'estados_desarrollo' => $ficha['estados_desarrollo'] ?? [],
            'cosecha_segun_guias' => $cc['cosecha'] ?? null,
            'kg_total' => round((float) ($cc['kg']['total'] ?? 0)),
            'kg_ha' => round($kgHa),
            'calibre_pct' => $calibre,
            'pct_2j_o_mayor' => $big,
            'costo_total_ha' => round($costHa),
            'costo_por_kg' => $kgHa > 0 ? round($costHa / $kgHa) : null,
            'costo_ha_por_categoria' => array_map(fn($v) => round($perHa($v)), $level2),
        ];
    }

    private static function differences(array $profiles): array
    {
        $out = [];
        $avgCost = self::average(array_column($profiles, 'cost_ha'));
        $minAmount = $avgCost * self::MIN_WEIGHT_PCT / 100;

        $push = function (?array $entry) use (&$out) {
            if ($entry) {
                $out[] = $entry;
            }
        };

        $values = fn(string $key) => array_combine(array_column($profiles, 'label'), array_column($profiles, $key));

        $push(self::compare('rendimiento', 'Kg por hectárea', 'kg/ha', $values('kg_ha'), 0));
        $push(self::compare('costo', 'Costo total por hectárea', '$/ha', $values('cost_ha'), 0));
        $push(self::compare('costo', 'Costo por kg', '$/kg', array_filter($values('cost_kg'), fn($v) => $v !== null), 0));

        foreach (self::fichaDifferences($profiles) as $entry) {
            $out[] = $entry;
        }
        foreach (self::harvestDifferences($profiles) as $entry) {
            $out[] = $entry;
        }

        // Calibre: % de 2J o mayor y cada calibre, en puntos porcentuales
        $pct2j = array_filter($values('pct_2j'), fn($v) => $v !== null);
        $push(self::compare('calibre', '% de la fruta en calibre 2J o mayor', 'pp', $pct2j, 1, true));

        $caliberKeys = [];
        foreach ($profiles as $p) {
            $caliberKeys = array_unique(array_merge($caliberKeys, array_keys($p['calibre'])));
        }
        foreach ($caliberKeys as $key) {
            $byCc = [];
            foreach ($profiles as $p) {
                $byCc[$p['label']] = $p['calibre'][$key] ?? 0.0;
            }
            $push(self::compare('calibre', 'Calibre ' . $key, 'pp', $byCc, 1, true));
        }

        $out = array_merge(
            $out,
            self::levelDifferences($profiles, 'level1', 'Categoría nivel 1', $minAmount, self::MAX_LEVEL1),
            self::levelDifferences($profiles, 'level2', 'Categoría nivel 2', $minAmount, self::MAX_LEVEL2),
            self::levelDifferences($profiles, 'level3', 'Categoría nivel 3', $minAmount, self::MAX_LEVEL3),
            self::productDifferences($profiles, $minAmount)
        );

        return $out;
    }

    private static function levelDifferences(array $profiles, string $level, string $title, float $minAmount, int $limit): array
    {
        $keys = [];
        foreach ($profiles as $p) {
            $keys = array_unique(array_merge($keys, array_keys($p[$level])));
        }

        $entries = [];
        foreach ($keys as $key) {
            $byCc = [];
            foreach ($profiles as $p) {
                $byCc[$p['label']] = $p[$level][$key] ?? 0.0;
            }
            if ((max($byCc) - min($byCc)) < $minAmount) {
                continue;
            }
            if ($entry = self::compare('costo', "$title: $key", '$/ha', $byCc, 0)) {
                $entries[] = $entry;
            }
        }

        return self::top($entries, $limit);
    }

    private static function productDifferences(array $profiles, float $minAmount): array
    {
        $keys = [];
        foreach ($profiles as $p) {
            $keys = array_unique(array_merge($keys, array_keys($p['products'])));
        }

        $entries = [];
        foreach ($keys as $key) {
            $byCc = $detail = $applications = [];
            $name = null;
            foreach ($profiles as $p) {
                $product = $p['products'][$key] ?? null;
                $byCc[$p['label']] = $product['costo_ha'] ?? 0.0;
                if ($product) {
                    $name = $product['nombre'];
                    $dose = $p['dosage'][(string) ($product['product_id'] ?? '')] ?? null;
                    if ($dose) {
                        $detail[$p['label']] = $dose;
                    }
                    $list = $p['applications'][(string) ($product['product_id'] ?? '')] ?? null;
                    if ($list) {
                        $applications[$p['label']] = array_slice($list, 0, self::MAX_APPLICATIONS);
                    }
                }
            }
            if ((max($byCc) - min($byCc)) < $minAmount) {
                continue;
            }

            $onlyInSome = min($byCc) == 0.0;
            $entry = self::compare('producto', "Producto: $name", '$/ha', $byCc, 0, false, $onlyInSome);
            if ($entry) {
                $entry['solo_en_algunos'] = $onlyInSome;
                if ($detail) {
                    $entry['consumo_acumulado'] = $detail;
                }
                if ($applications) {
                    $entry['aplicaciones'] = $applications;
                }
                $entries[] = $entry;
            }
        }

        return self::top($entries, self::MAX_PRODUCTS);
    }

    /**
     * Momento y duración de la cosecha según las guías de despacho: cosechar antes o después,
     * o en más o menos días, puede explicar diferencias de calibre y de kilos.
     */
    private static function harvestDifferences(array $profiles): array
    {
        $out = [];
        $harvest = [];
        foreach ($profiles as $p) {
            if (!empty($p['resumen']['cosecha_segun_guias']['fecha_media'])) {
                $harvest[$p['label']] = $p['resumen']['cosecha_segun_guias'];
            }
        }
        if (count($harvest) < 2) {
            return $out;
        }

        $days = array_map(fn($h) => (int) (strtotime($h['fecha_media']) / 86400), $harvest);
        $spreadDays = max($days) - min($days);
        if ($spreadDays >= self::MIN_HARVEST_DAYS) {
            $out[] = [
                'tipo' => 'cosecha',
                'concepto' => 'Fecha media de cosecha (según guías de despacho, ponderada por kg)',
                'valores' => array_map(fn($h) => $h['fecha_media'], $harvest),
                'mayor' => array_search(max($days), $days),
                'menor' => array_search(min($days), $days),
                'diferencia_dias' => $spreadDays,
            ];
        }

        $duration = array_map(fn($h) => $h['dias'], $harvest);
        if ($entry = self::compare('cosecha', 'Duración de la cosecha (días entre inicio y término)', 'días', $duration, 0)) {
            $out[] = $entry;
        }

        if ($out) {
            $out[] = [
                'tipo' => 'cosecha',
                'concepto' => 'Período de cosecha (inicio a término)',
                'valores' => array_map(fn($h) => $h['primera_guia'] . ' a ' . $h['ultima_guia'], $harvest),
            ];
        }

        return $out;
    }

    private static function fichaDifferences(array $profiles): array
    {
        $out = [];
        $fields = [
            'anios_plantacion' => 'Año de plantación',
            'portainjertos' => 'Portainjerto',
            'estados_desarrollo' => 'Estado de desarrollo',
        ];

        foreach ($fields as $key => $title) {
            $byCc = [];
            foreach ($profiles as $p) {
                $list = $p['resumen'][$key];
                $byCc[$p['label']] = $list ? implode(', ', $list) : 'sin dato';
            }
            if (count(array_unique($byCc)) > 1) {
                $out[] = ['tipo' => 'ficha', 'concepto' => $title, 'valores' => $byCc];
            }
        }

        $ages = array_filter(array_combine(array_column($profiles, 'label'), array_map(fn($p) => $p['resumen']['edad_anios'], $profiles)), fn($v) => $v !== null);
        if ($ages && (max($ages) - min($ages)) >= 3) {
            $out[] = ['tipo' => 'ficha', 'concepto' => 'Edad de la plantación (años)', 'valores' => $ages];
        }

        return $out;
    }

    /**
     * Compara un mismo concepto entre cuarteles. Devuelve null si la diferencia no es relevante.
     * Con puntos porcentuales ($pp) la diferencia es absoluta; si no, relativa al menor valor.
     */
    private static function compare(string $tipo, string $concepto, string $unidad, array $values, int $decimals, bool $pp = false, bool $force = false): ?array
    {
        if (count($values) < 2) {
            return null;
        }

        $max = max($values);
        $min = min($values);
        $abs = $max - $min;
        $pct = $min != 0 ? $abs / abs($min) * 100 : null;
        $significant = $pp ? $abs >= self::MIN_PP : ($force || ($pct === null ? $abs != 0 : $pct >= self::MIN_PCT));

        if (!$significant || $abs == 0) {
            return null;
        }

        $entry = [
            'tipo' => $tipo,
            'concepto' => $concepto,
            'unidad' => $unidad,
            'valores' => array_map(fn($v) => round($v, $decimals), $values),
            'mayor' => array_search($max, $values),
            'menor' => array_search($min, $values),
            'diferencia_abs' => round($abs, $decimals),
        ];
        if (!$pp) {
            $entry['diferencia_pct'] = $pct === null ? null : round($pct, 1);
        }

        return $entry;
    }

    /** Se queda con las mayores diferencias absolutas */
    private static function top(array $entries, int $limit): array
    {
        usort($entries, fn($a, $b) => $b['diferencia_abs'] <=> $a['diferencia_abs']);

        return array_slice($entries, 0, $limit);
    }

    private static function alerts(array $profiles): array
    {
        $alerts = [];

        foreach ($profiles as $p) {
            $name = $p['label'];
            if ($p['surface'] <= 0) {
                $alerts[] = "$name no tiene superficie registrada: no se pueden calcular valores por hectárea.";
            }
            if ($p['kg_total'] <= 0) {
                $alerts[] = "$name no tiene producción procesada: sus kg/ha y su calibre no son comparables.";
            } elseif (!$p['calibre']) {
                $alerts[] = "$name tiene producción pero no tiene clasificación de calibre.";
            }
            if ($p['cost_ha'] <= 0) {
                $alerts[] = "$name no tiene costos registrados en la temporada.";
            }
        }

        $fruits = array_unique(array_column(array_column($profiles, 'cc'), 'fruit_name'));
        if (count($fruits) > 1) {
            $alerts[] = 'Se están comparando frutales distintos (' . implode(', ', $fruits) . '); las diferencias pueden deberse a la especie.';
        }
        $varieties = array_unique(array_column(array_column($profiles, 'cc'), 'variety_name'));
        if (count($fruits) === 1 && count($varieties) > 1) {
            $alerts[] = 'Se están comparando variedades distintas (' . implode(', ', $varieties) . '); parte de la diferencia puede ser genética.';
        }

        return $alerts;
    }

    private static function average(array $values): float
    {
        return $values ? array_sum($values) / count($values) : 0.0;
    }
}
