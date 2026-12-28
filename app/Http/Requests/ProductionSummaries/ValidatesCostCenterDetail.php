<?php

namespace App\Http\Requests\ProductionSummaries;

use App\Models\CostCenterVariety;

trait ValidatesCostCenterDetail
{
    private function detailRules(string $prefix = ''): array
    {
        return [
            "{$prefix}cost_centers" => 'required|array|min:1',
            "{$prefix}cost_centers.*.cost_center_variety_id" => 'required|integer',
            "{$prefix}cost_centers.*.kg_harvested" => 'required|numeric|min:0',
            "{$prefix}cost_centers.*.kg_exported" => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'cost_centers.required' => 'Ingresa los kilos por cuartel.',
            '*.cost_centers.required' => 'Ingresa los kilos por cuartel.',
        ];
    }

    /**
     * Cada línea debe ser un cuartel distinto de la misma variedad, en la temporada y equipo activos.
     */
    private function validateDetail($validator, string $key, array $lines, $varietyId): void
    {
        $ids = array_map(fn($line) => (int) ($line['cost_center_variety_id'] ?? 0), $lines);

        $valid = CostCenterVariety::where('season_id', session('season_id'))
            ->where('team_id', $this->user()->team_id)
            ->where('variety_id', $varietyId)
            ->whereIn('id', $ids)
            ->count();

        if ($valid !== count($ids)) {
            $validator->errors()->add($key, 'El detalle por cuartel no corresponde a la variedad o tiene cuarteles repetidos.');
        }
    }
}
