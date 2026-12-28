<?php

namespace App\Http\Requests\ProductionSummaries;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductionSummaryRequest extends FormRequest
{
    use ValidatesCostCenterDetail;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            '*.variety_id'    => 'required|exists:varieties,id',
            '*.observations'  => 'nullable|string',
        ] + $this->detailRules('*.');
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ($this->all() as $index => $record) {
                $this->validateDetail($validator, "{$index}.cost_centers", $record['cost_centers'], $record['variety_id']);
            }
        }];
    }
}
