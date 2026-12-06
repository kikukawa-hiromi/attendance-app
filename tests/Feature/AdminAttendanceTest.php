<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 一般ユーザーは管理者用勤怠一覧にアクセスできない
     */
    public function test_一般ユーザーは管理者用勤怠一覧にアクセスできない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.list'));

        $response->assertForbidden();
    }

    /**
     * 管理者が勤怠一覧画面を表示できる
     */
    public function test_管理者が勤怠一覧画面を表示できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-attendance-list');
    }

    /**
     * 管理者ユーザーだけが取得される
     */
    public function test_管理者ユーザーだけが取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user1 = User::factory()->create([
            'admin_status' => false,
        ]);

        $user2 = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list'));

        $response->assertViewHas('users', function ($users) use ($user1, $user2) {
            return $users->count() === 2
                && $users->contains('id', $user1->id)
                && $users->contains('id', $user2->id);
        });
    }

    /**
     * 日付指定がない場合は今日の勤怠を取得する
     */
    public function test_日付指定がない場合は今日の勤怠を取得する(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 10:00:00'));

        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $todayAttendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-05',
            'clock_in' => '09:00',
        ]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-04',
            'clock_in' => '09:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list'));

        $response->assertViewHas('date', function ($date) {
            return $date->toDateString() === '2026-12-05';
        });

        $response->assertViewHas('attendanceRecords', function ($records) use ($todayAttendance) {
            return $records->count() === 1
                && $records->contains('id', $todayAttendance->id);
        });
    }

    /**
     * 指定した日付の勤怠だけを取得する
     */
    public function test_指定した日付の勤怠だけを取得する(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $targetAttendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
        ]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-25',
            'clock_in' => '09:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list', [
                'date' => '2026-11-26',
            ]));

        $response->assertViewHas('date', function ($date) {
            return $date->toDateString() === '2026-11-26';
        });

        $response->assertViewHas('attendanceRecords', function ($records) use ($targetAttendance) {
            return $records->count() === 1
                && $records->contains('id', $targetAttendance->id);
        });
    }

    /**
     * 前日・翌日が正しく取得される
     */
    public function test_前日と翌日が正しく取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list', [
                'date' => '2026-11-26',
            ]));

        $response->assertViewHas('previousDay', function ($date) {
            return $date->toDateString() === '2026-11-25';
        });

        $response->assertViewHas('nextDay', function ($date) {
            return $date->toDateString() === '2026-11-27';
        });
    }

    /**
     * 承認待ちの申請がある勤怠は取得されない
     */
    public function test_承認待ち申請がある勤怠は取得されない(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
        ]);

        Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list', [
                'date' => '2026-11-26',
            ]));

        $response->assertViewHas('attendanceRecords', function ($records) {
            return $records->isEmpty();
        });
    }

    /**
     * 承認済みの申請がある勤怠は取得される
     */
    public function test_承認済み申請がある勤怠は取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
        ]);

        Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'approved',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list', [
                'date' => '2026-11-26',
            ]));

        $response->assertViewHas('attendanceRecords', function ($records) use ($attendance) {
            return $records->count() === 1
                && $records->contains('id', $attendance->id);
        });
    }

    /**
     * 休憩情報も取得される
     */
    public function test_勤怠に紐づく休憩情報も取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
        ]);

        $attendance->breaks()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.list', [
                'date' => '2026-11-26',
            ]));

        $response->assertViewHas('attendanceRecords', function ($records) use ($attendance) {
            $record = $records->firstWhere('id', $attendance->id);

            return $record !== null
                && $record->breaks->count() === 1
                && $record->breaks->first()->break_in === '12:00'
                && $record->breaks->first()->break_out === '13:00';
        });
    }

    /**
     * 勤怠詳細画面が正常に表示される
     */
    public function test_勤怠詳細画面が表示される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('attendance.show', [
                'id' => $attendance->id,
            ]));

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-detail');
    }

    /**
     * 勤怠対象ユーザーが正しく取得できる
     */
    public function test_勤怠対象ユーザーが取得できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('attendance.show', [
                'id' => $attendance->id,
            ]));

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->id === $user->id;
        });
    }

    /**
     * 勤怠情報が正しく取得できる
     */
    public function test_勤怠情報が取得できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('attendance.show', [
                'id' => $attendance->id,
            ]));

        $response->assertViewHas('attendanceRecord', function ($data) use ($attendance) {
            return $data->id === $attendance->id
                && $data->clock_in === '09:00'
                && $data->clock_out === '18:00';
        });
    }

    /**
     * 複数の休憩情報が取得できる
     */
    public function test_複数の休憩情報が取得できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $attendance->breaks()->createMany([
            [
                'user_id' => $user->id,
                'attendacne_id' => $attendance->id,
                'break_in' => '12:00',
                'break_out' => '13:00',
            ],
            [
                'user_id' => $user->id,
                'attendacne_id' => $attendance->id,
                'break_in' => '15:00',
                'break_out' => '15:15',
            ],
        ]);

        $response = $this->actingAs($admin)
            ->get(route('attendance.show', [
                'id' => $attendance->id,
            ]));

        $response->assertViewHas('attendanceRecord', function ($data) {
            return is_array($data->breaks)
                && count($data->breaks) === 2;
        });
    }

    /**
     * 勤怠情報が正常に更新される
     */
    public function test_勤怠情報が更新される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'clock_in' => '09:00',
            'clock_out' => '17:00',
            'comment' => '変更前',
        ]);

        $payload = [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '勤怠時間を修正しました',
            'new_break_in' => [],
            'new_break_out' => [],
        ];

        $response = $this->actingAs($admin)
            ->from("/attendance/{$attendance->id}")
            ->post(route('attendance.update', [
                'id' => $attendance->id,
            ]), $payload);

        $response->assertRedirect("/attendance/{$attendance->id}");

        $this->assertDatabaseHas('attendances', [
            'id'        => $attendance->id,
            'user_id'   => $user->id,
            'date'      => '2026-11-26',
            'clock_in'  => '09:30',
            'clock_out' => '18:00',
            'comment'   => '勤怠時間を修正しました',
        ]);
    }

    /**
     * 既存の休憩情報が新しい情報に置き換わる
     */
    public function test_既存の休憩情報が新しい情報に置き換わる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        // 変更前の休憩情報
        $oldBreak = $attendance->breaks()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $payload = [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '休憩時間を変更',
            'new_break_in' => ['12:30'],
            'new_break_out' => ['13:30'],
        ];

        $response = $this->actingAs($admin)
            ->from("/attendance/{$attendance->id}")
            ->post(route('attendance.update', [
                'id' => $attendance->id,
            ]), $payload);

        $response->assertRedirect("/attendance/{$attendance->id}");

        // 古い休憩情報が削除されている
        $this->assertDatabaseMissing('attendance_breaks', [
            'id' => $oldBreak->id,
        ]);

        // 新しい休憩情報が登録されている
        $this->assertDatabaseHas('attendance_breaks', [
            'break_in' => '12:30',
            'break_out' => '13:30',
        ]);
    }

    /**
     * 複数の休憩情報が登録される
     */
    public function test_複数の休憩情報が登録される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '休憩を複数登録',
            'new_break_in' => ['12:00', '15:00'],
            'new_break_out' => ['13:00', '15:15'],
        ];

        $response = $this->actingAs($admin)
            ->post(route('attendance.update', [
                'id' => $attendance->id,
            ]), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('attendance_breaks', [
            'attendance_id' => $attendance->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $this->assertDatabaseHas('attendance_breaks', [
            'attendance_id' => $attendance->id,
            'break_in' => '15:00',
            'break_out' => '15:15',
        ]);

        $this->assertSame(2, $attendance->breaks()->count());
    }
}
