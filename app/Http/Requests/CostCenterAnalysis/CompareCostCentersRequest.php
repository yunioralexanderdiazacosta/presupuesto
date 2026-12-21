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
            'question' => 'nullable|string|max:300',
        ];
    }

    public function messages(): array
    {
        return [
            'question.max' => 'La pregunta no puede superar los 300 caracteres.',
            'ids.required' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
            'ids.min' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
            'ids.max' => 'Debes seleccionar entre 2 y 4 cuarteles para comparar.',
        ];
    }
}
