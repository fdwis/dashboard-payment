<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class UpdatePasswordRequest extends FormRequest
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
        $min = max(8, (int) config('dashboard.password.min_length', 8));
        $max = max($min, (int) config('dashboard.password.max_length', 255));

        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', "min:{$min}", "max:{$max}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $min = max(8, (int) config('dashboard.password.min_length', 8));
        $max = max($min, (int) config('dashboard.password.max_length', 255));

        return [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => "Password minimal {$min} karakter.",
            'password.max' => "Password maksimal {$max} karakter.",
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            $currentPassword = (string) $this->input('current_password');

            if ($user !== null && $currentPassword !== '' && ! Hash::check($currentPassword, (string) $user->password)) {
                $validator->errors()->add('current_password', 'Password saat ini tidak sesuai.');
            }
        });
    }
}
