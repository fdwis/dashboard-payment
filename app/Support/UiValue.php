<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Throwable;

class UiValue
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'revoked' => 'Dicabut',
        'pending' => 'Menunggu',
        'retiring' => 'Pensiun',
        'archived' => 'Diarsipkan',
        'draft' => 'Draf',
        'approved' => 'Disetujui',
        'unapproved' => 'Belum disetujui',
        'not_configured' => 'Belum diatur',
        'failed' => 'Gagal',
        'sent' => 'Terkirim',
        'success' => 'Berhasil',
        'paid' => 'Lunas',
        'unpaid' => 'Belum dibayar',
        'partial' => 'Dibayar sebagian',
        'expired' => 'Kedaluwarsa',
        'canceled' => 'Dibatalkan',
        'cancelled' => 'Dibatalkan',
        'reversed' => 'Dibalik',
        'unknown' => 'Tidak diketahui',
    ];

    /**
     * @var array<string, string>
     */
    private const LOG_DIRECTION_LABELS = [
        'request' => 'Permintaan',
        'response' => 'Respons',
    ];

    /**
     * @var array<string, string>
     */
    private const LOG_OPERATION_LABELS = [
        'created-bill' => 'Buat Tagihan',
        'canceled-bill' => 'Batalkan Tagihan',
        'inquiry' => 'Inquiry',
        'payment' => 'Pembayaran',
        'reversal' => 'Reversal',
    ];

    public static function format(mixed $value, string $type = 'text', string $fallback = 'Tidak tersedia'): string
    {
        return match ($type) {
            'currency' => self::currency($value, $fallback),
            'datetime' => self::datetime($value, $fallback),
            'boolean' => self::boolean($value),
            default => self::text($value, $fallback),
        };
    }

    public static function text(mixed $value, string $fallback = 'Tidak tersedia'): string
    {
        if ($value === null) {
            return $fallback;
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_scalar($value)) {
            $text = trim((string) $value);

            return $text === '' ? $fallback : $text;
        }

        return $fallback;
    }

    public static function currency(mixed $value, string $fallback = 'Tidak tersedia'): string
    {
        if (! is_numeric($value)) {
            return self::text($value, $fallback);
        }

        $amount = (float) $value;
        $decimals = abs($amount - round($amount)) > 0.0001 ? 2 : 0;

        return 'Rp '.number_format($amount, $decimals, ',', '.');
    }

    public static function datetime(mixed $value, string $fallback = 'Belum tersedia'): string
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value)
                ->timezone((string) config('app.timezone'))
                ->format('d-m-Y H:i');
        } catch (Throwable) {
            return $value;
        }
    }

    public static function boolean(mixed $value): string
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === true ? 'Ya' : 'Tidak';
    }

    public static function statusLabel(mixed $status): string
    {
        if (! is_string($status) || trim($status) === '') {
            return self::STATUS_LABELS['unknown'];
        }

        $normalized = strtolower(trim($status));

        return self::STATUS_LABELS[$normalized]
            ?? ucfirst(str_replace(['_', '-'], ' ', $normalized));
    }

    public static function logDirectionLabel(mixed $direction): string
    {
        $value = self::text($direction, '');

        if ($value === '') {
            return 'Tidak tersedia';
        }

        $normalized = strtolower($value);

        return self::LOG_DIRECTION_LABELS[$normalized] ?? self::statusLabel($value);
    }

    public static function logDirectionVariant(mixed $direction): string
    {
        return match (strtolower(self::text($direction, ''))) {
            'request' => 'info',
            'response' => 'success',
            default => 'secondary',
        };
    }

    public static function logOperationLabel(mixed $operation): string
    {
        $value = self::text($operation, '');

        if ($value === '') {
            return 'Tidak tersedia';
        }

        $normalized = strtolower($value);

        return self::LOG_OPERATION_LABELS[$normalized] ?? self::statusLabel($value);
    }

    public static function endpointLabel(mixed $endpoint, string $fallback = 'Belum diatur', int $limit = 24): string
    {
        $value = self::text($endpoint, $fallback);
        $display = preg_replace('#^https?://#i', '', $value) ?? $value;
        $display = rtrim($display, '/');

        if (mb_strlen($display) > $limit) {
            return mb_substr($display, 0, max(1, $limit - 1)).'…';
        }

        return $display;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function oauthStatus(array $item): string
    {
        if (array_key_exists('revoked', $item)) {
            return filter_var($item['revoked'], FILTER_VALIDATE_BOOL) ? 'revoked' : 'active';
        }

        if (isset($item['status']) && is_string($item['status']) && $item['status'] !== '') {
            return $item['status'];
        }

        return 'unknown';
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function referralConfigStatus(array $item): string
    {
        if (array_key_exists('is_active', $item)) {
            return filter_var($item['is_active'], FILTER_VALIDATE_BOOL) ? 'active' : 'archived';
        }

        if (isset($item['status']) && is_string($item['status']) && $item['status'] !== '') {
            return $item['status'];
        }

        return 'unknown';
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function grantTypes(array $item): string
    {
        $grantTypes = $item['grant_types'] ?? $item['grant_type'] ?? null;

        if (is_array($grantTypes)) {
            $grantTypes = array_values(array_filter($grantTypes, static fn (mixed $value): bool => is_string($value) && trim($value) !== ''));

            return $grantTypes === [] ? 'Tidak tersedia' : implode(', ', $grantTypes);
        }

        if (is_string($grantTypes) && trim($grantTypes) !== '') {
            return $grantTypes;
        }

        return 'Tidak tersedia';
    }

    public static function clientName(mixed $clientName, mixed $clientId, mixed $fallback = 'Belum diatur'): string
    {
        $name = self::text($clientName, '');

        if ($name !== '') {
            return $name;
        }

        $id = self::text($clientId, '');

        if ($id !== '') {
            return $id;
        }

        return self::text($fallback, 'Tidak tersedia');
    }

    /**
     * @param  array<string, mixed>|null  $parent
     */
    public static function referralParentLabel(?array $parent, mixed $fallback = 'Belum diatur'): string
    {
        if (! is_array($parent) || $parent === []) {
            return self::text($fallback, 'Tidak tersedia');
        }

        $name = self::clientName($parent['client_name'] ?? null, $parent['client_id'] ?? null, $fallback);
        $code = self::text($parent['code_referal'] ?? null, '');

        return $code !== '' ? $name.' — Kode: '.$code : $name;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function auditActorLabel(array $item, string $fallback = 'Tidak tersedia'): string
    {
        $actor = $item['actor'] ?? $item['user'] ?? null;

        $candidates = [
            is_array($actor) ? ($actor['name'] ?? null) : null,
            is_array($actor) ? ($actor['email'] ?? null) : null,
            $item['actor_name'] ?? null,
            $item['actor_email'] ?? null,
            $item['user_name'] ?? null,
            $item['user_email'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            $label = self::text($candidate, '');

            if ($label !== '') {
                return $label;
            }
        }

        $id = self::text($item['actor_user_id'] ?? $item['user_id'] ?? null, '');

        return $id !== '' ? 'User #'.$id : $fallback;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function auditOrganizationLabel(array $item, string $fallback = 'Global'): string
    {
        $organization = $item['organization'] ?? null;

        $candidates = [
            is_array($organization) ? ($organization['name'] ?? null) : null,
            $item['organization_name'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            $label = self::text($candidate, '');

            if ($label !== '') {
                return $label;
            }
        }

        $id = self::text($item['organization_id'] ?? null, '');

        return $id !== '' ? 'Organisasi #'.$id : $fallback;
    }

    public static function relationLabel(mixed $relation, mixed $fallback): string
    {
        if (is_array($relation)) {
            foreach (['nama', 'name', 'label', 'display_name', 'code_referal'] as $key) {
                if (isset($relation[$key]) && is_scalar($relation[$key]) && trim((string) $relation[$key]) !== '') {
                    return (string) $relation[$key];
                }
            }
        }

        if (is_string($relation) && trim($relation) !== '') {
            return $relation;
        }

        return self::text($fallback, 'Tidak tersedia');
    }
}
