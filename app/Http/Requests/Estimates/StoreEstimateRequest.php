<?php

namespace App\Http\Requests\Estimates;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEstimateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $seasonId = session('season_id');

        return [
            '*.estimate_status_id' => ['required', Rule::exists('estimate_status', 'id')->where('season_id', $seasonId)],
            '*.kilos_ha' => 'required|integer|min:0',
            '*.cost_center_variety_id' => ['required', Rule::exists('cost_center_varieties', 'id')
                ->where('season_id', $seasonId)
                ->where('team_id', $this->user()->team_id)],
            '*.observations' => 'nullable|string',
        ];
    }
}
