<?php

namespace Database\Factories;

use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailChangeRequest>
 */
class EmailChangeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'old_email' => fake()->unique()->safeEmail(),
            'new_email' => fake()->unique()->safeEmail(),
            'token_hash' => hash('sha256', fake()->uuid()),
            'expires_at' => now()->addHour(),
            'consumed_at' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function consumed(): static
    {
        return $this->state(fn (array $attributes) => [
            'consumed_at' => now(),
        ]);
    }
}
