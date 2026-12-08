<?php

namespace App\Http\Requests;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\Household;
use App\Models\MenuItem;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }

        if ($this->input('meal_types') === null) {
            $this->merge(['meal_types' => [MealType::Dinner->value]]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', Rule::enum(MenuItemCategory::class)],
            'meal_types' => ['required', 'array', 'min:1'],
            'meal_types.*' => ['required', Rule::enum(MealType::class), 'distinct'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'is_favorite' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:400'],
            'allow_duplicate' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateDuplicateName($validator);
                $this->validateTagNames($validator);
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    public function tagNames(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn (string $tag): string => trim($tag))
            ->filter(fn (string $tag): bool => $tag !== '')
            ->values()
            ->all();
    }

    private function validateDuplicateName(Validator $validator): void
    {
        $household = $this->attributes->get('household');

        if (! $household instanceof Household || $this->boolean('allow_duplicate')) {
            return;
        }

        $name = MenuItem::normalizeName((string) $this->input('name'));

        if ($name === '') {
            return;
        }

        $existing = $household->menuItems()
            ->whereRaw('LOWER(name) = ?', [$name])
            ->value('name');

        if ($existing !== null) {
            $validator->errors()->add(
                'duplicate',
                "“{$existing}” is already on your Menu. Add it again only if it's a different dish.",
            );
        }
    }

    private function validateTagNames(Validator $validator): void
    {
        $tags = $this->tagNames();

        if (count($tags) > 8) {
            $validator->errors()->add('tags', 'Use eight tags or fewer.');
        }

        foreach ($tags as $tag) {
            if (mb_strlen($tag) > 40) {
                $validator->errors()->add('tags', 'Tags can be up to 40 characters each.');

                return;
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meal_types' => 'meal types',
            'estimated_minutes' => 'estimated time',
        ];
    }
}
