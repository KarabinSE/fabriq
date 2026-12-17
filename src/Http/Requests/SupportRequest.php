<?php

namespace Karabin\Fabriq\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SupportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:5000'],
            'diagnostics' => ['required', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $diagnostics = $this->input('diagnostics');

            if (
                \is_array($diagnostics)
                && \array_key_exists('axiosErrors', $diagnostics)
                && ! \is_array($diagnostics['axiosErrors'])
            ) {
                $validator->errors()->add(
                    'diagnostics.axiosErrors',
                    'The diagnostics.axiosErrors field must be an array.',
                );
            }
        });
    }
}
