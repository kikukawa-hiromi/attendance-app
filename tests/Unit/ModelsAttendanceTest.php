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
        $this->assertInstanceOf(Collection::class, $attendance->breaks);
        $this->assertCount(3, $attendance->breaks);
        $this->assertTrue($attendance->breaks->contains($breaks->first()));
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
        $this->assertInstanceOf(Collection::class, $attendance->breaks);
        $this->assertCount(3, $attendance->breaks);
        $this->assertTrue($attendance->breaks->contains($breaks->first()));
    }

    /**
     * 休憩データがない場合は total_break_timeがnullになるか
     */
    public function test_total_break_time_returns_null_when_no_breaks(): void
    {
        $attendance = Attendance::factory()->create();

        // 休憩レコードが存在しない場合
        $this->assertNull($attendance->total_break_time);

        // 休憩入りのみの場合
        $attendance->breaks()->create([
            'break_in'  => '12:00:00',
            'break_out' => null,
        ]);

        // リレーションを再読み込みして検証
        $this->assertNull($attendance->fresh()->total_break_time);
    }

    /**
     * 複数回ある休憩時間の合計が正確に計算されること
     */
    public function test_total_break_time_calculates_correctly_with_multiple_breaks(): void
    {
        $attendance = Attendance::factory()->create();

        // 1回目：30分休憩（12:00 〜 12:30）
        $attendance->breaks()->create([
            'break_in'  => '12:00:00',
            'break_out' => '12:30:00',
        ]);

        // 2回目：45分休憩（15:00 〜 15:45）
        $attendance->breaks()->create([
            'break_in'  => '15:00:00',
            'break_out' => '15:45:00',
        ]);

        // 合計 75分 ⇒ "01:15"
        $this->assertEquals('01:15', $attendance->fresh()->total_break_time);
    }

    /**
     * 拘束時間から合計休憩時間を差し引いた実労働時間が正確に計算されること
     */
    public function test_total_time_calculates(): void
    {
        // 9:00 〜 18:00（拘束 9時間 = 540分）
        $attendance = Attendance::factory()->create([
            'clock_in'  => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 1時間の休憩（12:00 〜 13:00 = 60分）
        $attendance->breaks()->create([
            'break_in'  => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        // 実労働時間: 9時間 - 1時間 = 8時間 ➔ "08:00"
        $this->assertEquals('08:00', $attendance->fresh()->total_time);
    }
}
