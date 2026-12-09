<?php

namespace App\Http\Requests;

use App\Enums\MealPlanKind;
use App\Enums\MealType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMealPlanRequest extends FormRequest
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
        $kind = (string) $this->input('kind');
        $isHome = $kind === MealPlanKind::Home->value;
        $isNoMeal = $kind === MealPlanKind::NoMeal->value;

        // MVP §3: a home meal needs dishes; leftovers and eating out may carry
        // optional dishes; a no-meal slot carries none.
        return [
            'meal_date' => ['required', 'date'],
            'meal_type' => ['required', Rule::enum(MealType::class)],
            'kind' => ['required', Rule::enum(MealPlanKind::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'dishes' => array_values(array_filter([
                'array',
                Rule::requiredIf($isHome),
                Rule::prohibitedIf($isNoMeal),
                $isHome ? 'min:1' : null,
            ])),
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
