<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * ユーザーの初期データ作成
     */
    public function run(): void
    {
        // 管理者ユーザーを作成
        User::create([
            'name' => 'ユーザー３',
            'email' => 'user3@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'admin_status' => true,
        ]);

        // 一般ユーザーを作成
        User::create([
            'name' => 'ユーザー２',
            'email' => 'user2@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'admin_status' => false,
        ]);

        User::create([
            'name' => 'ユーザー１',
            'email' => 'user1@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'admin_status' => false,
        ]);
    }
}
