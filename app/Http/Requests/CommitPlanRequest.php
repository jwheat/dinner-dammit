<?php

namespace App\Http\Requests;

use App\Enums\MealPlanKind;
use App\Enums\MealType;
use App\Services\PlanningSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommitPlanRequest extends FormRequest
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
            'start_date' => ['required', 'date'],
            'days' => ['required', 'integer', Rule::in(PlanningSettingsService::DURATIONS)],
            'meal_type' => ['required', Rule::enum(MealType::class)],
            'repeat_days' => ['required', 'integer', Rule::in(PlanningSettingsService::REPEAT_WINDOWS)],
            'entries' => ['required', 'array', 'min:1', 'max:60'],
            'entries.*.meal_date' => ['required', 'date'],
            'entries.*.meal_type' => ['required', Rule::enum(MealType::class)],
            'entries.*.kind' => ['required', Rule::enum(MealPlanKind::class)],
            'entries.*.menu_item_id' => ['nullable', 'integer', 'min:1'],
            'entries.*.replaces_meal_plan_id' => ['nullable', 'integer', 'min:1'],
            'entries.*.replaces_version' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'start_date' => 'start date',
            'meal_type' => 'meal type',
            'repeat_days' => 'repeat window',
            'entries' => 'preview entries',
        ];
    }
}
