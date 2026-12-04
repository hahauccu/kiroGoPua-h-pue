<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** I18N-REQ-002, I18N-REQ-003: only a supported locale is accepted. */
class UpdateLocaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in(config('app.supported_locales'))],
        ];
    }

    public function locale(): string
    {
        return $this->string('locale')->toString();
    }
}
