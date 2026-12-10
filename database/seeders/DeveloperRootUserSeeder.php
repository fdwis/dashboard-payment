<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DeveloperRootUserSeeder extends Seeder
{
    /**
     * Create a one-time developer root account for local or non-production use.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Developer root account seeding is disabled in production.');
        }

        $identifier = Str::lower(Str::random(12));
        $password = Str::password(24);

        $user = new User([
            'name' => 'Faizal Dwi',
            'email' => 'faizaldwi.s@gmail.com',
            'password' => Hash::make('semangat'),
        ]);
        $user->role = 'super-admin';
        $user->save();

        $this->command->info('Developer root account created. Save these credentials now:');
        $this->command->line('ID: ' . $user->id);
        $this->command->line('Name: ' . $user->name);
        $this->command->line('Email: ' . $user->email);
        $this->command->line('Password: ' . $password);
    }
}
