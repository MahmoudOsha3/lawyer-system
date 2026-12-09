<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->command) {
            throw new RuntimeException('Run this seeder with the Artisan db:seed command so it can prompt for the account email.');
        }

        $email = strtolower(trim((string) $this->command->ask(
            'Enter the email of the existing account to make a platform administrator'
        )));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid existing account email is required.');
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            throw new RuntimeException('No existing user account matches that email. Create and verify the account first.');
        }

        DB::transaction(function () use ($user) {
            $user->is_platform_admin = true;
            $user->save();
        });

        $this->command->info('The existing account is now a platform administrator.');
    }
}
