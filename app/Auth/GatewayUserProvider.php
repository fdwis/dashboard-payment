<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\SensitiveParameter;
use LogicException;

class GatewayUserProvider extends EloquentUserProvider
{
    /**
     * @var list<string>
     */
    private const AUTHENTICATION_COLUMNS = ['id', 'name', 'email', 'password', 'role', 'status'];

    public function retrieveById(mixed $identifier): ?GatewayUser
    {
        return $this->authenticationQuery()
            ->where('id', $identifier)
            ->first();
    }

    public function retrieveByToken($identifier, #[SensitiveParameter] $token): ?GatewayUser
    {
        return null;
    }

    public function updateRememberToken(UserContract $user, #[SensitiveParameter] $token): void
    {
        throw new LogicException('The gateway authentication provider does not support database writes.');
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?GatewayUser
    {
        $email = $credentials['email'] ?? null;

        if (! is_string($email) || $email === '') {
            return null;
        }

        return $this->authenticationQuery()
            ->where('email', $email)
            ->first();
    }

    /**
     * Password rehashing would write back to the gateway database, so it is intentionally disabled.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(
        UserContract $user,
        #[SensitiveParameter] array $credentials,
        bool $force = false,
    ): void {
        // Authentication must never write through this provider.
    }

    /**
     * @return Builder<GatewayUser>
     */
    private function authenticationQuery(): Builder
    {
        return $this->newModelQuery()->select(self::AUTHENTICATION_COLUMNS);
    }
}
