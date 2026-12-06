<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAttendanceRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_現在の日時情報がUIと同じ形式で出力されている(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:30:00'));

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);

        $this->assertEquals(
            '2026年12月1日(火)',
            $response->viewData('formattedDate')
        );

        $this->assertEquals(
            '9:30',
            $response->viewData('formattedTime')
        );

        Carbon::setTestNow();
    }

    public function test_勤務外の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('勤務外', $viewUser->attendance_status);
    }

    public function test_出勤中の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('出勤中', $viewUser->attendance_status);
    }

    public function test_休憩中の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'Break',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('休憩中', $viewUser->attendance_status);
    }

    public function test_退勤済の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockOut',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('退勤済', $viewUser->attendance_status);
    }

    public function test_出勤ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_in',
        ]);

        // 直前の画面へリダイレクト
        $response->assertRedirect();

        // データベースに本日の ClockIn データが作成されたか確認
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockIn',
        ]);
    }

    public function test_休憩入ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_in',
        ]);

        // 直前の画面へリダイレクト
        $response->assertRedirect();

        // 勤怠情報のステータスが Break に更新されたか確認
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'Break',
        ]);

        // 休憩テーブルに休憩開始レコードが登録されたか
        $this->assertDatabaseHas('attendance_breaks', [
            'attendance_id' => $attendance->id,
            'break_out'     => null,
        ]);
    }

    public function test_休憩戻ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'Break',
        ]);

        // 休憩レコードを作成
        $break = $attendance->breaks()->create([
            'break_in' => '12:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_out',
        ]);

        // 直前の画面へリダイレクト
        $response->assertRedirect();

        // 勤怠情報のステータスが ClockIn に更新されたか確認
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockIn',
        ]);

        // 休憩テーブルの休憩時間が更新されたか
        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $break->id,
        ]);
        
        $this->assertNotNull($break->fresh()->break_out);
    }

    public function test_退勤ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_out',
        ]);

        // 直前の画面へリダイレクト
        $response->assertRedirect();

        // 勤怠情報のステータスが ClockOut に更新されたか確認
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date'    => today()->toDateString(),
            'status'  => 'ClockOut',
        ]);
    }
}
