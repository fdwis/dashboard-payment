<?php

namespace App\Http\Requests\Auth;

use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => trim((string) $this->input('email')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email baru wajib diisi.',
            'email.email' => 'Format email baru tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'current_password.required' => 'Password saat ini wajib diisi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();

            if (! $user instanceof User) {
                return;
            }

            $currentPassword = (string) $this->input('current_password');

            if ($currentPassword !== '' && ! Hash::check($currentPassword, (string) $user->password)) {
                $validator->errors()->add('current_password', 'Password saat ini tidak sesuai.');
            }

            $email = Str::lower((string) $this->input('email'));

            if ($email !== '' && $email === Str::lower($user->email)) {
                $validator->errors()->add('email', 'Email baru harus berbeda dari email saat ini.');
            }

            if ($email !== '' && User::query()->where('email', (string) $this->input('email'))->whereKeyNot($user->id)->exists()) {
                $validator->errors()->add('email', 'Email sudah digunakan.');
            }

            if ($email !== '' && EmailChangeRequest::query()
                ->where('new_email', (string) $this->input('email'))
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->where('user_id', '!=', $user->id)
                ->exists()) {
                $validator->errors()->add('email', 'Email sedang dalam proses verifikasi perubahan oleh pengguna lain.');
            }
        });
    }
}
