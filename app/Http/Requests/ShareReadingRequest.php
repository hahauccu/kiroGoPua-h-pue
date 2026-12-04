<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The only value a person may send when sharing: an optional name (SHARE-REQ-006).
 */
class ShareReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            // Drop control characters (including newlines) and surrounding spaces.
            $name = trim((string) preg_replace('/\p{C}+/u', '', $name));
            $this->merge(['name' => $name === '' ? null : $name]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => ['nullable', 'string', 'max:40']];
    }

    public function name(): ?string
    {
        $name = $this->validated('name');

        return is_string($name) ? $name : null;
    }
}
