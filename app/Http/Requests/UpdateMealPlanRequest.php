<?php

namespace App\Http\Requests;

use App\Enums\MealPlanKind;
use App\Enums\MealType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMealPlanRequest extends FormRequest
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
            'meal_date' => ['sometimes', 'required', 'date'],
            'meal_type' => ['sometimes', 'required', Rule::enum(MealType::class)],
            'kind' => ['sometimes', 'required', Rule::enum(MealPlanKind::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_locked' => ['nullable', 'boolean'],
            'dishes' => ['nullable', 'array'],
            'dishes.*' => [
                'required',
                'array',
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
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meal_date' => 'meal date',
            'meal_type' => 'meal type',
            'kind' => 'plan type',
        ];
    }
}
