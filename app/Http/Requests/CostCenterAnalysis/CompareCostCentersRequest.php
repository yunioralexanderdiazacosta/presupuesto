<?php

namespace App\Http\Requests\CostCenterAnalysis;

use Illuminate\Foundation\Http\FormRequest;

class CompareCostCentersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => 'required|array|min:2|max:4',
            'ids.*' => 'required|integer|distinct',
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
            'ids.min' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
            'ids.max' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
        ];
    }
}
