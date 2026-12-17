<?php

namespace App\Http\Requests\Portal;

use App\Rules\CidrRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIpWhitelistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $cidr = trim((string) $this->input('cidr'));
        $canonical = CidrRule::canonicalize($cidr);

        $this->merge([
            'cidr' => $canonical ?? $cidr,
            'label' => trim((string) $this->input('label')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cidr' => ['required', 'string', new CidrRule],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cidr.required' => 'CIDR wajib diisi.',
            'label.max' => 'Label maksimal 255 karakter.',
        ];
    }
}
