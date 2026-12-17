<?php

namespace App\Services\Support;

class SensitiveDataRedactor
{
    public const REDACTED = '[REDACTED]';

    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'password_hash',
        'token',
        'token_hash',
        'reset_token',
        'remember_token',
        'access_token',
        'refresh_token',
        'email_change_token',
        'otp',
        'otp_code',
        'code',
        'code_hash',
        'secret',
        'client_secret',
        'webhook_secret',
        'signing_key',
        'signing_secret',
        'private_key',
        'api_key',
        'api_secret',
        'access_key',
        'secret_key',
        'assertion',
        'x_dashboard_assertion',
        'authorization',
        'signature',
        'signed_url',
        'verification_url',
        'reset_url',
        'cookie',
        'cookies',
        'session',
        'session_id',
    ];

    /**
     * Recursively redact sensitive keys and sensitive string values.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function redact(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $redacted[$key] = self::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $redacted[$key] = $this->redact($value);

                continue;
            }

            if (is_object($value)) {
                if ($value instanceof \JsonSerializable) {
                    $serialized = $value->jsonSerialize();
                    $redacted[$key] = is_array($serialized)
                        ? $this->redact($serialized)
                        : $this->redactString($serialized);
                } elseif ($value instanceof \Throwable) {
                    $redacted[$key] = [
                        'exception' => get_class($value),
                        'message' => $this->redactString($value->getMessage()),
                    ];
                } else {
                    $redacted[$key] = self::REDACTED;
                }

                continue;
            }

            $redacted[$key] = $this->redactString($value);
        }

        return $redacted;
    }

    public function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redact($value);
        }

        if (is_string($value)) {
            return $this->redactString($value);
        }

        return $value;
    }

    /**
     * Keep only explicitly allowed keys, then redact retained values.
     *
     * @param  array<mixed>  $data
     * @param  array<int, string>  $allowedKeys
     * @return array<mixed>
     */
    public function allowOnly(array $data, array $allowedKeys): array
    {
        $allowed = array_flip($allowedKeys);
        $filtered = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && array_key_exists($key, $allowed)) {
                $filtered[$key] = $value;
            }
        }

        return $this->redact($filtered);
    }

    public function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);
        $normalized = (string) preg_replace('/[^a-z0-9]+/', '_', $normalized);
        $normalized = trim($normalized, '_');

        return in_array($normalized, self::SENSITIVE_KEYS, true);
    }

    private function redactString(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = (string) preg_replace(
            '/-----BEGIN [A-Z0-9 ]*PRIVATE KEY-----.*?-----END [A-Z0-9 ]*PRIVATE KEY-----/s',
            self::REDACTED.' PRIVATE KEY',
            $value,
        );

        $value = (string) preg_replace(
            '/\bBearer\s+[A-Za-z0-9\-._~+\/=]+/i',
            'Bearer '.self::REDACTED,
            $value,
        );

        $value = (string) preg_replace(
            '/\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\b/',
            self::REDACTED,
            $value,
        );

        $value = (string) preg_replace(
            '/(^|[\s?&])((?:token|password|secret|assertion|signature|otp|code|client_secret|signing_key)=)([^&\s]+)/i',
            '$1$2'.self::REDACTED,
            $value,
        );

        return $value;
    }
}
