<?php

namespace App\Http\Requests\Internal;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class SandboxSsoEventRequest extends FormRequest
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
            'event_id' => [
                'required',
                'string',
                'uuid',
                'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',
            ],
            'type' => [
                'required',
                'string',
                Rule::in([
                    'user.logout',
                    'user.deactivated',
                    'user.reactivated',
                    'user.password_changed',
                    'user.password_reset',
                ]),
            ],
            'production_user_id' => ['required', 'integer', 'min:1'],
            'occurred_at' => ['required', 'string', 'date'],
            'payload' => ['sometimes', 'array'],
            'payload.password_hash' => [
                'required_if:type,user.password_changed,user.password_reset',
                'string',
                'max:255',
            ],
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
