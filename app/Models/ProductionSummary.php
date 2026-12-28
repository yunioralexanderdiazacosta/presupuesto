<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionSummary extends Model
{
    protected $fillable = [
        'production_id',
        'variety_id',
        'kg_harvested',
        'kg_exported',
        'net_kilo',
        'commercial_cost_per_kg',
        'observations',
    ];

    public function production()
    {
        return $this->belongsTo(Production::class);
    }

    public function variety()
    {
        return $this->belongsTo(Variety::class);
    }

    public function costCenters()
    {
        return $this->hasMany(ProductionSummaryCostCenter::class);
    }

    /**
     * Reemplaza el detalle por cuartel. Los totales de la variedad siempre son la suma del detalle.
     *
     * @param  array<int, array{cost_center_variety_id:int, kg_harvested:float, kg_exported?:float|null}>  $lines
     */
    public function saveDetail(array $lines): void
    {
        $lines = collect($lines)->map(fn($line) => [
            'cost_center_variety_id' => $line['cost_center_variety_id'],
            'kg_harvested' => round((float) $line['kg_harvested'], 2),
            'kg_exported' => round((float) ($line['kg_exported'] ?? 0), 2),
        ]);

        $this->costCenters()->delete();
        $this->costCenters()->createMany($lines->all());
        $this->update([
            'kg_harvested' => $lines->sum('kg_harvested'),
            'kg_exported' => $lines->sum('kg_exported'),
        ]);
    }
}
