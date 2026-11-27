<?php

namespace Tests\Unit;

use App\Models\Application;
use App\Models\ApplicationBreak;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsApplicationTest extends TestCase
{
    // テスト実行ごとにデータベースをリセット
    use RefreshDatabase;

    /**
     * 申請情報が正常にデータベースに保存されるか
     */
    public function test_application_can_be_created(): void
    {
        $user = User::factory()->create();

        $data = [
            'user_id' => $user->id,
            'date' => \Illuminate\Support\Carbon::parse('2026-11-01')->format('Y-m-d'),
            'clock_in' => \Illuminate\Support\Carbon::parse('10:00'),
            'clock_out' => \Illuminate\Support\Carbon::parse('18:00'),
            'approval_status' => 'pending',
            'comment' => '遅延のため',
        ];

        $application = Application::create($data);

        // データベースにデータが存在するか検証
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'user_id' => $user->id,
            'date' => \Illuminate\Support\Carbon::parse('2026-11-01')->format('Y-m-d'),
            'clock_in' => \Illuminate\Support\Carbon::parse('10:00'),
        ]);
    }

    /**
     * Userモデルとのリレーションが正しく機能するか
     */
    public function test_application_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->create(['user_id' => $user->id]);

        // リレーション経由で取得したUserインスタンスを検証
        $this->assertInstanceOf(User::class, $application->user);
        $this->assertEquals($user->id, $application->user->id);
    }

    /**
     * Applicationモデルが複数のApplicationBreaksを所有しているか (hasManyのテスト)
     */
    public function test_application_has_many_application_breaks(): void
    {
        $application = Application::factory()->create();

        $breaks = ApplicationBreak::factory(3)->create([
            'application_id' => $application->id,
        ]);

        ApplicationBreak::factory()->create();

        // 検証
        $this->assertInstanceOf(Collection::class, $application->breaks);
        $this->assertCount(3, $application->breaks);
        $this->assertTrue($application->breaks->contains($breaks->first()));
    }
}
