<?php

namespace App\Support;

use App\Models\CostCenter;
use Illuminate\Support\Str;

/**
 * Categoría de un centro de costo según su estado de desarrollo (tabla global development_states):
 *  - administrativo: "administracion"
 *  - personal: "personales"
 *  - productivo: todo lo demás (produccion, año 0 al año 4...) y los CC sin estado
 *
 * Se decide por el nombre del estado, igual que el resto del sistema, para que crear un estado nuevo
 * (ej. "personales") funcione sin configuración adicional. Es el único lugar donde se define.
 */
class CostCenterKind
{
    public const PRODUCTIVE = 'productivo';
    public const ADMINISTRATIVE = 'administrativo';
    public const PERSONAL = 'personal';

    public static function fromStateName(?string $name): string
    {
        $normalized = Str::ascii(mb_strtolower(trim((string) $name)));

        return match (true) {
            str_contains($normalized, 'administracion') => self::ADMINISTRATIVE,
            str_contains($normalized, 'personal') => self::PERSONAL,
            default => self::PRODUCTIVE,
        };
    }

    /** Nombre legible para mensajes al usuario */
    public static function label(string $kind): string
    {
        return match ($kind) {
            self::ADMINISTRATIVE => 'administración',
            self::PERSONAL => 'personales',
            default => 'productivos',
        };
    }

    /**
     * Categoría de cada centro de costo indicado.
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, string> id => categoría
     */
    public static function forIds(array $ids): array
    {
        return CostCenter::with('developmentState:id,name')
            ->whereIn('id', $ids)
            ->get(['id', 'development_state_id'])
            ->mapWithKeys(fn($cc) => [$cc->id => self::fromStateName($cc->developmentState?->name)])
            ->all();
    }
}
