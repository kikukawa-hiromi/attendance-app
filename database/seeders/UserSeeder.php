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
            'name' => 'ユーザー３（管理者）',
            'email' => 'user3@example.com',
            'password' => Hash::make('password'),
            'admin_status' => true,
        ]);

        // 一般ユーザーを作成
        User::create([
            'name' => 'ユーザー２（一般）',
            'email' => 'user2@example.com',
            'password' => Hash::make('password'),
            'admin_status' => false,
        ]);

        User::create([
            'name' => 'ユーザー１（一般）',
            'email' => 'user1@example.com',
            'password' => Hash::make('password'),
            'admin_status' => false,
        ]);
    }
}
