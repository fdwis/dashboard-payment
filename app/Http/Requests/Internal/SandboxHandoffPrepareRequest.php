<?php

namespace App\Http\Requests\Internal;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class SandboxHandoffPrepareRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'request_id' => [
                'required',
                'string',
                'uuid',
                'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',
            ],
            'production_user' => ['required', 'array'],
            'production_user.id' => ['required', 'integer', 'min:1'],
            'production_user.name' => ['required', 'string', 'max:255'],
            'production_user.email' => ['required', 'string', 'email', 'max:255'],
            'production_user.role' => ['required', 'string', Rule::in(['owner', 'admin', 'member'])],
            'production_user.status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'production_user.email_verified' => ['sometimes', 'boolean'],
            'production_user.password_hash' => ['required', 'string', 'max:255'],
            'production_organization' => ['required', 'array'],
            'production_organization.id' => ['required', 'integer', 'min:1'],
            'production_organization.name' => ['required', 'string', 'max:150'],
            'production_organization.status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'production_organization.code_referal' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Always return a JSON validation error for the internal endpoint.
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
