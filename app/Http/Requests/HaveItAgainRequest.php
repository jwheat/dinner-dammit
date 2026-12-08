<?php

namespace App\Http\Requests;

use App\Enums\MealType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HaveItAgainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'source_meal_plan_id' => ['required', 'integer', 'exists:meal_plans,id'],
            'meal_date' => ['required', 'date'],
            'meal_type' => ['required', Rule::enum(MealType::class)],
            'dishes' => ['nullable', 'array'],
            'dishes.*' => [
                'required',
                'array',
                'min:1',
                'max' => 8,
            ],
            'dishes.*.name' => ['required', 'string', 'max:160'],
            'dishes.*.role' => ['required', 'string', Rule::in([
                'main',
                'complete',
                'side',
                'dessert',
                'appetizer',
                'salad',
                'soup',
                'other',
            ])],
            'dishes.*.description' => ['nullable', 'string', 'max:2000'],
            'replace' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_meal_plan_id' => 'source meal',
            'meal_date' => 'meal date',
            'meal_type' => 'meal type',
        ];
    }
}
