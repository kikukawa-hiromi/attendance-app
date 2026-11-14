<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsAttendanceTest extends TestCase
{
    // テスト実行ごとにデータベースをリセット
    use RefreshDatabase;

    /**
     * 勤怠情報が正常にデータベースに保存されるか
     */
    public function test_attendance_can_be_created(): void
    {
        $user = User::factory()->create();

        $data = [
            'user_id' => $user->id,
            'date' => \Illuminate\Support\Carbon::parse('2026-11-01')->format('Y-m-d'),
            'clock_in' => \Illuminate\Support\Carbon::parse('2026-11-01 09:00:00'),
            'clock_out' => null,
            'status' => 'clock_in',
            'comment' => null,
        ];

        $attendance = Attendance::create($data);

        // データベースにデータが存在するか検証
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $user->id,
            'date' => \Illuminate\Support\Carbon::parse('2026-11-01')->format('Y-m-d'),
        ]);
    }

    /**
     * Attendanceモデルが複数のAttendanceBreakを所有しているか (hasManyのテスト)
     */
    public function test_attendance_has_many_attendance_break(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
        ]);

        $breaks = AttendanceBreak::factory(3)->create([
            'attendance_id' => $attendance->id,
        ]);

        AttendanceBreak::factory()->create();

        // 検証
        $this->assertInstanceOf(Collection::class, $attendance->attendance_breaks);
        $this->assertCount(3, $attendance->attendance_breaks);
        $this->assertTrue($attendance->attendance_breaks->contains($breaks->first()));
    }

    /**
     * Userモデルとのリレーションが正しく機能するか
     */
    public function test_attendance_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create(['user_id' => $user->id]);

        // リレーション経由で取得したUserインスタンスを検証
        $this->assertInstanceOf(User::class, $attendance->user);
        $this->assertEquals($user->id, $attendance->user->id);
    }

    /**
     * Attendanceモデルが複数のAttendanceBreaksを所有しているか (hasManyのテスト)
     */
    public function test_attendance_has_many_attendance_breaks(): void
    {
        $attendance = Attendance::factory()->create();

        $breaks = AttendanceBreak::factory(3)->create([
            'attendance_id' => $attendance->id,
        ]);

        AttendanceBreak::factory()->create();

        // 検証
        $this->assertInstanceOf(Collection::class, $attendance->attendance_breaks);
        $this->assertCount(3, $attendance->attendance_breaks);
        $this->assertTrue($attendance->attendance_breaks->contains($breaks->first()));
    }
}
