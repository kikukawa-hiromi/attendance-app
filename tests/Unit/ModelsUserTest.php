<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Application;
use App\Models\Attendance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModelsUserTest extends TestCase
{
    // テスト実行ごとにデータベースをリセット
    use RefreshDatabase;

    /**
     * ユーザーが正常にデータベースに保存されるか
     */
    public function test_user_can_be_created(): void
    {
        $userData = [
            'name' => 'ユーザー３（管理者）',
            'email' => 'user3@example.com',
            'password' => Hash::make('password'),
            'admin_status' => true,
        ];

        $user = User::create($userData);

        // データベースにデータが存在するか検証
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'ユーザー３（管理者）',
        ]);
    }

    /**
     * Userモデルが複数のAttendanceを所有しているか (hasManyのテスト)
     */
    public function test_user_has_many_attendance(): void
    {
        $user = User::factory()->create();

        $attendances = Attendance::factory(3)->create([
            'user_id' => $user->id,
        ]);

        Attendance::factory()->create();

        // 検証
        $this->assertInstanceOf(Collection::class, $user->attendances);
        $this->assertCount(3, $user->attendances);
        $this->assertTrue($user->attendances->contains($attendances->first()));
    }

    /**
     * Userモデルが複数のApplicationsを所有しているか (hasManyのテスト)
     */
    public function test_user_has_many_application(): void
    {
        $user = User::factory()->create();

        $applications = Application::factory(3)->create([
            'user_id' => $user->id,
        ]);

        Application::factory()->create();

        // 検証
        $this->assertInstanceOf(Collection::class, $user->applications);
        $this->assertCount(3, $user->applications);
        $this->assertTrue($user->applications->contains($applications->first()));
    }
}
