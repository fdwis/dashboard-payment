<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * Default is a least-privilege active internal admin account.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'account_type' => User::ACCOUNT_TYPE_INTERNAL,
            'organization_id' => null,
            'organization_role' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => User::STATUS_INACTIVE,
        ]);
    }

    public function internalSuperAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => User::ACCOUNT_TYPE_INTERNAL,
            'role' => User::ROLE_SUPER_ADMIN,
            'organization_id' => null,
            'organization_role' => null,
        ]);
    }

    public function internalAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => User::ACCOUNT_TYPE_INTERNAL,
            'role' => User::ROLE_ADMIN,
            'organization_id' => null,
            'organization_role' => null,
        ]);
    }

    public function externalOwner(int $organizationId = 1): static
    {
        return $this->externalUser($organizationId, User::ORGANIZATION_ROLE_OWNER);
    }

    public function externalAdmin(int $organizationId = 1): static
    {
        return $this->externalUser($organizationId, User::ORGANIZATION_ROLE_ADMIN);
    }

    public function externalMember(int $organizationId = 1): static
    {
        return $this->externalUser($organizationId, User::ORGANIZATION_ROLE_MEMBER);
    }

    private function externalUser(int $organizationId, string $organizationRole): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => User::ACCOUNT_TYPE_EXTERNAL,
            'role' => null,
            'organization_id' => $organizationId,
            'organization_role' => $organizationRole,
        ]);
    }
}
