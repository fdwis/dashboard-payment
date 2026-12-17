<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CidrRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::canonicalize($value) === null) {
            $fail('Format CIDR tidak valid. Gunakan format IP/prefix, misalnya 10.0.0.0/24.');
        }
    }

    public static function canonicalize(string $cidr): ?string
    {
        $cidr = trim($cidr);

        if (! str_contains($cidr, '/')) {
            return null;
        }

        [$ip, $prefix] = explode('/', $cidr, 2);

        if (! filter_var($ip, FILTER_VALIDATE_IP) || ! ctype_digit($prefix)) {
            return null;
        }

        $prefixLength = (int) $prefix;
        $binaryIp = @inet_pton($ip);

        if ($binaryIp === false) {
            return null;
        }

        $isIpv6 = strlen($binaryIp) === 16;
        $maxPrefix = $isIpv6 ? 128 : 32;

        if ($prefixLength > $maxPrefix) {
            return null;
        }

        $network = '';

        for ($i = 0, $length = strlen($binaryIp); $i < $length; $i++) {
            $bitsInByte = max(0, min(8, $prefixLength - ($i * 8)));
            $mask = $bitsInByte === 0 ? 0 : (0xFF << (8 - $bitsInByte)) & 0xFF;
            $network .= chr(ord($binaryIp[$i]) & $mask);
        }

        $normalizedIp = inet_ntop($network);

        if ($normalizedIp === false) {
            return null;
        }

        return $normalizedIp.'/'.$prefixLength;
    }
}
