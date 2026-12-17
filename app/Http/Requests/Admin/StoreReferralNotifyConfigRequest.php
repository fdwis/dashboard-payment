<?php

namespace App\Http\Requests\Admin;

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
            'referal_client_id' => ['required', 'integer', 'min:1'],
            'jenis_pembayaran_id' => ['required', 'integer', 'min:1'],
            'display_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'referal_client_id.required' => 'Referral client wajib dipilih.',
            'referal_client_id.integer' => 'Referral client tidak valid.',
            'jenis_pembayaran_id.required' => 'Jenis pembayaran wajib diisi.',
            'jenis_pembayaran_id.integer' => 'Jenis pembayaran tidak valid.',
            'display_name.required' => 'Nama tampilan wajib diisi.',
            'display_name.max' => 'Nama tampilan maksimal 255 karakter.',
        ];
    }
}
