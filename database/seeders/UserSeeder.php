<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Pak Hendra',
                'email' => 'hendra@tokoatk.id',
                'password' => 'password123',
                'role' => User::ROLE_OWNER,
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@tokoatk.id',
                'password' => 'password123',
                'role' => User::ROLE_STAFF,
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@tokoatk.id',
                'password' => 'password123',
                'role' => User::ROLE_STAFF,
            ],
            [
                'name' => 'Agus Pratama',
                'email' => 'agus@tokoatk.id',
                'password' => 'password123',
                'role' => User::ROLE_STAFF,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $user->name = $account['name'];
            if (! $user->exists) {
                $user->password = Hash::make($account['password']);
            }
            $user->role = $account['role'];
            $user->is_active = true;
            $user->email_verified_at = $user->email_verified_at ?? now();
            $user->save();
        }
    }
}
