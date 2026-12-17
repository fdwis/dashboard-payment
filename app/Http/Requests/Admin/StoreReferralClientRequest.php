<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreReferralClientRequest extends FormRequest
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
            'client_id' => ['required', 'string', 'max:255'],
            'code_referal' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Client ID wajib diisi.',
            'client_id.max' => 'Client ID maksimal 255 karakter.',
            'code_referal.required' => 'Kode referal wajib diisi.',
            'code_referal.regex' => 'Kode referal harus 6 digit angka.',
        ];
    }
}
