<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LinkSandboxAccountRequest extends FormRequest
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
            'production_user_id' => ['required', 'integer', 'min:1'],
            'sandbox_user_id' => ['required', 'integer', 'min:1'],
            'production_organization_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'production_user_id.required' => 'Production user ID wajib diisi.',
            'production_user_id.integer' => 'Production user ID harus berupa angka.',
            'production_user_id.min' => 'Production user ID minimal 1.',
            'sandbox_user_id.required' => 'Sandbox user ID wajib diisi.',
            'sandbox_user_id.integer' => 'Sandbox user ID harus berupa angka.',
            'sandbox_user_id.min' => 'Sandbox user ID minimal 1.',
            'production_organization_id.integer' => 'Production organization ID harus berupa angka.',
            'production_organization_id.min' => 'Production organization ID minimal 1.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unexpectedKeys = array_diff(array_keys($this->all()), [
                'production_user_id',
                'sandbox_user_id',
                'production_organization_id',
                '_token',
                '_method',
            ]);

            if ($unexpectedKeys !== []) {
                $validator->errors()->add('production_user_id', 'Field tambahan tidak diizinkan.');
            }
        });
    }
}
