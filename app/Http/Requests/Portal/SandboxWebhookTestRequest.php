<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class SandboxWebhookTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [
            'action' => $this->nullableTrimmedString($this->input('action')),
            'bill_code' => $this->nullableTrimmedString($this->input('bill_code')),
            'event_id' => $this->nullableTrimmedString($this->input('event_id')),
            'trx_date' => $this->nullableTrimmedString($this->input('trx_date')),
            'payment_channel' => $this->nullableTrimmedString($this->input('payment_channel')),
        ];

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:50'],
            'bill_code' => ['required', 'string', 'max:255'],
            'event_id' => ['nullable', 'string', 'uuid'],
            'trx_date' => ['nullable', 'string', 'date_format:Y-m-d H:i:s'],
            'payment_channel' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.string' => 'Aksi webhook test tidak valid.',
            'bill_code.required' => 'Kode tagihan wajib diisi.',
            'bill_code.string' => 'Kode tagihan tidak valid.',
            'bill_code.max' => 'Kode tagihan maksimal 255 karakter.',
            'event_id.uuid' => 'Event ID harus UUID yang valid.',
            'trx_date.date_format' => 'Tanggal transaksi harus format Y-m-d H:i:s.',
            'payment_channel.string' => 'Payment channel tidak valid.',
            'payment_channel.max' => 'Payment channel maksimal 100 karakter.',
        ];
    }

    private function nullableTrimmedString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
