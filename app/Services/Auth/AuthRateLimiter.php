<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\RateLimiter;

class AuthRateLimiter
{
    public function tooManyAttempts(string $action, string $key): bool
    {
        $limit = $this->limitFor($action);

        return RateLimiter::tooManyAttempts($this->cacheKey($action, $key), $limit['attempts']);
    }

    public function hit(string $action, string $key): void
    {
        $limit = $this->limitFor($action);

        RateLimiter::hit($this->cacheKey($action, $key), $limit['decay_seconds']);
    }

    public function clear(string $action, string $key): void
    {
        RateLimiter::clear($this->cacheKey($action, $key));
    }

    public function availableIn(string $action, string $key): int
    {
        return RateLimiter::availableIn($this->cacheKey($action, $key));
    }

    /**
     * @return array{attempts: int, decay_seconds: int}
     */
    private function limitFor(string $action): array
    {
        $config = config("dashboard.rate_limits.{$action}");

        if (! is_array($config)) {
            return ['attempts' => 1, 'decay_seconds' => 60];
        }

        return [
            'attempts' => max(1, (int) ($config['attempts'] ?? 1)),
            'decay_seconds' => max(1, (int) ($config['decay_seconds'] ?? 60)),
        ];
    }

    private function cacheKey(string $action, string $key): string
    {
        return 'auth:'.$action.':'.hash('sha256', $key);
    }
}
