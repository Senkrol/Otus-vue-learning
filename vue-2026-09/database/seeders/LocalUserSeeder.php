<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class LocalUserSeeder extends Seeder
{
    public const EMAIL = 'user@example.com';

    public const NAME = 'user';

    public const PASSWORD = 'user';

    /**
     * Seed the local development user (login: user, password: user).
     */
    public function run(): void
    {
        $user = User::firstOrNew(['email' => self::EMAIL]);

        $user->forceFill([
            'name' => self::NAME,
            'password' => self::PASSWORD,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
    }
}
