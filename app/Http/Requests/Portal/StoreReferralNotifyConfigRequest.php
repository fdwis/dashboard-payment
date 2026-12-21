<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class StoreReferralNotifyConfigRequest extends FormRequest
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
            'referal_client_id' => ['prohibited'],
            'jenis_pembayaran_id' => ['required', 'integer', 'min:1'],
            'display_name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'referal_client_id.prohibited' => 'Referral client ditentukan otomatis dari organisasi.',
            'jenis_pembayaran_id.required' => 'Jenis pembayaran wajib diisi.',
            'jenis_pembayaran_id.integer' => 'Jenis pembayaran tidak valid.',
            'display_name.required' => 'Nama tampilan wajib diisi.',
            'display_name.max' => 'Nama tampilan maksimal 100 karakter.',
        ];
    }
}
