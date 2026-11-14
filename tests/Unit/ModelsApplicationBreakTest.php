<?php

namespace Tests\Unit;

use App\Models\Application;
use App\Models\ApplicationBreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsApplicationBreakTest extends TestCase
{
    // テスト実行ごとにデータベースをリセット
    use RefreshDatabase;

    /**
     * 申請休憩情報が正常にデータベースに保存されるか
     */
    public function test_application_break_can_be_created(): void
    {
        $application = Application::factory()->create();

        $data = [
            'application_id' => $application->id,
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:30:00'),
            'break_out' => \Illuminate\Support\Carbon::parse('2026-11-01 13:30:00'),
        ];

        $break = ApplicationBreak::create($data);

        // データベースにデータが存在するか検証
        $this->assertDatabaseHas('application_breaks', [
            'id' => $break->id,
            'application_id' => $application->id,
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:30:00'),
            'break_out' => \Illuminate\Support\Carbon::parse('2026-11-01 13:30:00'),
        ]);
    }

    /**
     * Applicationモデルとのリレーションが正しく機能するか
     */
    public function test_application_break_belongs_to_application(): void
    {
        $application = Application::factory()->create();
        $break = ApplicationBreak::factory()->create(['application_id' => $application->id]);

        // リレーション経由で取得したApplicationインスタンスを検証
        $this->assertInstanceOf(Application::class, $break->application);
        $this->assertEquals($application->id, $break->application->id);
    }
}
