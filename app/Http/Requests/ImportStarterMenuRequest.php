<?php

namespace App\Http\Requests;

use App\Support\StarterMenu;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ImportStarterMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:60'],
            'items.*' => ['string', 'distinct', 'max:80'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $known = app(StarterMenu::class)->ids();

                foreach ((array) $this->input('items', []) as $id) {
                    if (! in_array($id, $known, true)) {
                        $validator->errors()->add(
                            'items',
                            'One of those starter ideas is not in the library. Reload and try again.',
                        );

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    public function starterIds(): array
    {
        return array_values(array_filter(
            (array) $this->input('items', []),
            fn (mixed $id): bool => is_string($id),
        ));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items' => 'starter ideas',
        ];
    }
}
