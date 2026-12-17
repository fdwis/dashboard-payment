<?php

namespace App\Services\Support;

class SecretReveal
{
    public const SESSION_KEY = 'dashboard.secret_reveal';

    private const DEFAULT_NOTE = 'Salin dan simpan secret ini sekarang. Nilai ini tidak akan ditampilkan lagi setelah halaman ditinggalkan.';

    public function flash(string $label, string $secret, ?string $note = null): void
    {
        session()->flash(self::SESSION_KEY, [
            'label' => $label,
            'secret' => $secret,
            'note' => $note ?? self::DEFAULT_NOTE,
        ]);
    }

    /**
     * @return array{label: string, secret: string, note: string}|null
     */
    public function consume(): ?array
    {
        $session = session();
        $payload = $session->get(self::SESSION_KEY);
        $session->forget(self::SESSION_KEY);

        if (! is_array($payload) || ! isset($payload['secret']) || ! is_string($payload['secret']) || trim($payload['secret']) === '') {
            return null;
        }

        if (app()->bound('request')) {
            request()->attributes->set('dashboard.secret_revealed', true);
        }

        return [
            'label' => is_string($payload['label'] ?? null) && $payload['label'] !== '' ? $payload['label'] : 'Secret',
            'secret' => $payload['secret'],
            'note' => is_string($payload['note'] ?? null) && $payload['note'] !== '' ? $payload['note'] : self::DEFAULT_NOTE,
        ];
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
