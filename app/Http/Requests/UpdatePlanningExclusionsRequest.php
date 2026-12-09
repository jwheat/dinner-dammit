<?php

namespace App\Http\Requests;

use App\Models\Household;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanningExclusionsRequest extends FormRequest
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
        $household = $this->attributes->get('household');
        $householdId = $household instanceof Household ? $household->getKey() : 0;

        return [
            'version' => ['required', 'integer', 'min:1'],
            'menu_item_ids' => ['array', 'max:500'],
            'menu_item_ids.*' => [
                'integer',
                Rule::exists('menu_items', 'id')->where('household_id', $householdId),
            ],
            'tag_ids' => ['array', 'max:500'],
            'tag_ids.*' => [
                'integer',
                Rule::exists('tags', 'id')->where('household_id', $householdId),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('menu_item_ids')) {
            $this->merge(['menu_item_ids' => []]);
        }

        if (! $this->has('tag_ids')) {
            $this->merge(['tag_ids' => []]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'menu_item_ids' => 'excluded ideas',
            'tag_ids' => 'excluded tags',
        ];
    }
}
