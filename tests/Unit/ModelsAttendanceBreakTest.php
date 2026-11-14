<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Models\AttendanceBreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsAttendanceBreakTest extends TestCase
{
    // テスト実行ごとにデータベースをリセット
    use RefreshDatabase;

    /**
     * 勤怠休憩情報が正常にデータベースに保存されるか
     */
    public function test_attendance_break_can_be_created(): void
    {
        $attendance = Attendance::factory()->create();

        $data = [
            'attendance_id' => $attendance->id,
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:00:00'),
            'break_out' => \Illuminate\Support\Carbon::parse('2026-11-01 13:00:00'),
        ];

        $break = AttendanceBreak::create($data);

        // データベースにデータが存在するか検証
        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $break->id,
            'attendance_id' => $attendance->id,
            'break_in' => \Illuminate\Support\Carbon::parse('2026-11-01 12:00:00'),
        ]);
    }

    /**
     * Attendanceモデルとのリレーションが正しく機能するか
     */
    public function test_attendance_break_belongs_to_attendance(): void
    {
        $attendance = Attendance::factory()->create();
        $break = AttendanceBreak::factory()->create(['attendance_id' => $attendance->id]);

        // リレーション経由で取得したAttendanceインスタンスを検証
        $this->assertInstanceOf(Attendance::class, $break->attendance);
        $this->assertEquals($attendance->id, $break->attendance->id);
    }
}
