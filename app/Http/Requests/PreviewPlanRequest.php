<?php

namespace App\Http\Requests;

use App\Enums\MealPlanKind;
use App\Enums\MealType;
use App\Models\Household;
use App\Services\PlanningSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PreviewPlanRequest extends FormRequest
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
            'prefer_quick_weekdays' => ['boolean'],
            'prefer_variety' => ['boolean'],
            'prefer_favorites' => ['boolean'],
            'include_leftovers' => ['boolean'],
            'replace_unlocked' => ['boolean'],
            'seed' => ['nullable', 'integer', 'min:0'],
            'pinned' => ['nullable', 'array', 'max:60'],
            'pinned.*.meal_date' => ['required', 'date'],
            'pinned.*.menu_item_id' => ['nullable', 'integer', 'min:1'],
            'pinned.*.kind' => ['nullable', Rule::enum(MealPlanKind::class)],
            'avoid' => ['nullable', 'array', 'max:60'],
            'avoid.*.meal_date' => ['required', 'date'],
            'avoid.*.kind' => ['nullable', Rule::enum(MealPlanKind::class)],
            'avoid.*.menu_item_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Preview is read-only, so it is safe to normalise absent toggles to
        // their defaults rather than rejecting a partially-filled form.
        foreach (['prefer_quick_weekdays', 'prefer_variety', 'prefer_favorites', 'include_leftovers', 'replace_unlocked'] as $flag) {
            if (! $this->has($flag)) {
                $this->merge([$flag => false]);
            }
        }
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $household = $this->attributes->get('household');

                if (! $household instanceof Household) {
                    return;
                }

                if (! in_array((string) $this->input('meal_type'), $household->enabledMealTypeValues(), true)) {
                    $validator->errors()->add('meal_type', 'That meal type is not enabled for this Kitchen.');
                }
            },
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
        ];
    }
}
