<?php

namespace App\Support;

use Illuminate\Support\Str;

class AuditChanges
{
    /**
     * @var array<string, string>
     */
    private const FIELD_LABELS = [
        'account_type' => 'Tipe Akun',
        'cidr' => 'CIDR',
        'client_id' => 'Client ID',
        'code_referal' => 'Kode Referal',
        'display_name' => 'Nama Tampilan',
        'email' => 'Email',
        'label' => 'Label',
        'name' => 'Nama',
        'oauth_client_id' => 'OAuth Client ID',
        'organization_id' => 'ID Organisasi',
        'organization_role' => 'Role Organisasi',
        'referal_client_id' => 'Referral Client ID',
        'referral_client_id' => 'Referral Client ID',
        'role' => 'Role',
        'status' => 'Status',
        'url_notify' => 'URL Webhook',
    ];

    /**
     * @return array{
     *     has_changes: bool,
     *     rows: list<array{field: string, label: string, before: mixed, after: mixed}>,
     *     fallback_json: ?string
     * }
     */
    public static function summarize(mixed $changes): array
    {
        $decoded = self::decode($changes);

        if (! self::hasContent($decoded)) {
            return ['has_changes' => false, 'rows' => [], 'fallback_json' => null];
        }

        $rows = self::rowsFromSnapshot($decoded) ?? self::rowsFromFieldMap($decoded);

        if ($rows !== null) {
            return ['has_changes' => true, 'rows' => $rows, 'fallback_json' => null];
        }

        return [
            'has_changes' => true,
            'rows' => [],
            'fallback_json' => self::pretty($decoded),
        ];
    }

    public static function label(string $field): string
    {
        return self::FIELD_LABELS[$field] ?? Str::headline($field);
    }

    private static function decode(mixed $changes): mixed
    {
        if (! is_string($changes)) {
            return $changes;
        }

        $trimmed = trim($changes);

        if ($trimmed === '') {
            return [];
        }

        $decoded = json_decode($trimmed, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $trimmed;
    }

    private static function hasContent(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        if (is_array($value)) {
            return $value !== [];
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        return true;
    }

    /**
     * @return list<array{field: string, label: string, before: mixed, after: mixed}>|null
     */
    private static function rowsFromSnapshot(mixed $changes): ?array
    {
        if (! is_array($changes) || array_is_list($changes)) {
            return null;
        }

        if (array_diff(array_keys($changes), ['before', 'after']) !== []) {
            return null;
        }

        if (! array_key_exists('before', $changes) && ! array_key_exists('after', $changes)) {
            return null;
        }

        $beforeFields = self::fields($changes['before'] ?? null);
        $afterFields = self::fields($changes['after'] ?? null);

        if ($beforeFields === null || $afterFields === null) {
            return null;
        }

        $keys = array_values(array_unique(array_merge(array_keys($beforeFields), array_keys($afterFields))));
        $rows = [];

        foreach ($keys as $field) {
            $before = $beforeFields[$field] ?? null;
            $after = $afterFields[$field] ?? null;

            if (self::same($before, $after)) {
                continue;
            }

            $rows[] = self::row((string) $field, $before, $after);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function fields(mixed $value): ?array
    {
        if ($value === null) {
            return [];
        }

        if (! is_array($value)) {
            return null;
        }

        if (array_is_list($value)) {
            return $value === [] ? [] : null;
        }

        return $value;
    }

    /**
     * @return list<array{field: string, label: string, before: mixed, after: mixed}>|null
     */
    private static function rowsFromFieldMap(mixed $changes): ?array
    {
        if (! is_array($changes) || $changes === [] || array_is_list($changes)) {
            return null;
        }

        $rows = [];

        foreach ($changes as $field => $pair) {
            if (! is_string($field)
                || ! is_array($pair)
                || ! array_key_exists('before', $pair)
                || ! array_key_exists('after', $pair)) {
                return null;
            }

            $before = $pair['before'];
            $after = $pair['after'];

            if (self::same($before, $after)) {
                continue;
            }

            $rows[] = self::row($field, $before, $after);
        }

        return $rows;
    }

    /**
     * @return array{field: string, label: string, before: mixed, after: mixed}
     */
    private static function row(string $field, mixed $before, mixed $after): array
    {
        return [
            'field' => $field,
            'label' => self::label($field),
            'before' => $before,
            'after' => $after,
        ];
    }

    private static function same(mixed $before, mixed $after): bool
    {
        return self::comparable($before) === self::comparable($after);
    }

    private static function comparable(mixed $value): mixed
    {
        return is_array($value) && $value === [] ? null : $value;
    }

    private static function pretty(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        $encoded = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? '' : $encoded;
    }
}
