<?php

namespace App\Http\Requests\ProductionSummaries;

use App\Models\ProductionSummary;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionSummaryRequest extends FormRequest
{
    use ValidatesCostCenterDetail;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'observations'  => 'nullable|string',
        ] + $this->detailRules();
    }

    public function after(): array
    {
        return [function ($validator) {
            $summary = ProductionSummary::find($this->route('id'));
            if ($validator->errors()->isNotEmpty() || !$summary) {
                return;
            }

            $this->validateDetail($validator, 'cost_centers', $this->input('cost_centers'), $summary->variety_id);
        }];
    }
}
