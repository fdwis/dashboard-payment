<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateInternalRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['present', 'nullable', 'string', Rule::in(['admin'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.in' => 'Assignment role tidak diizinkan.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unexpectedKeys = array_diff(array_keys($this->all()), ['role', '_token', '_method']);

            if ($unexpectedKeys !== []) {
                $validator->errors()->add('role', 'Field tambahan tidak diizinkan.');
            }
        });
    }
}
