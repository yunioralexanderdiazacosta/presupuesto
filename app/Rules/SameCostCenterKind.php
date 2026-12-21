<?php

namespace App\Rules;

use App\Support\CostCenterKind;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Los centros de costo de un mismo registro (salida, tarja, bono, hora extra) deben ser de una sola categoría:
 * productivos, administración o personales. Mezclarlos no tiene un reparto objetivo del costo.
 */
class SameCostCenterKind implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Acepta ids sueltos o filas con `cost_center_id` (como en las órdenes de aplicación)
        $ids = collect((array) $value)
            ->map(fn($item) => is_array($item) ? ($item['cost_center_id'] ?? null) : $item)
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (count($ids) < 2) {
            return;
        }

        $kinds = array_values(array_unique(CostCenterKind::forIds($ids)));
        if (count($kinds) > 1) {
            $labels = implode(' con ', array_map([CostCenterKind::class, 'label'], $kinds));
            $fail("No se pueden mezclar centros de costo de distinta categoría ({$labels}). Selecciona centros de costo de una sola categoría.");
        }
    }
}
