<?php

namespace App\Http\Requests;

use App\Services\PlanningSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanningPreferencesRequest extends FormRequest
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
            'version' => ['required', 'integer', 'min:1'],
            'default_duration' => ['required', 'integer', Rule::in(PlanningSettingsService::DURATIONS)],
            'repeat_days' => ['required', 'integer', Rule::in(PlanningSettingsService::REPEAT_WINDOWS)],
            'prefer_quick_weekdays' => ['boolean'],
            'prefer_variety' => ['boolean'],
            'prefer_favorites' => ['boolean'],
            'include_leftovers' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['prefer_quick_weekdays', 'prefer_variety', 'prefer_favorites', 'include_leftovers'] as $flag) {
            if (! $this->has($flag)) {
                $this->merge([$flag => false]);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'default_duration' => 'default duration',
            'repeat_days' => 'repeat window',
        ];
    }
}
