<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionSummaryCostCenter extends Model
{
    protected $fillable = [
        'production_summary_id',
        'cost_center_variety_id',
        'kg_harvested',
        'kg_exported',
    ];

    public function productionSummary()
    {
        return $this->belongsTo(ProductionSummary::class);
    }

    public function costCenterVariety()
    {
        return $this->belongsTo(CostCenterVariety::class);
    }
}
