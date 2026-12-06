<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApplicationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 申請一覧画面が正常に表示される
     */
    public function test_申請一覧画面が正常に表示される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-application-list');
    }

    /**
     * 申請情報が取得できる
     */
    public function test_申請情報が取得できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
            'name' => 'テストユーザー',
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.index'));

        $response->assertStatus(200);

        $response->assertViewHas('applications', function ($applications) use ($application) {
            return $applications->contains('id', $application->id);
        });
    }

    /**
     * 申請者と勤怠情報が取得できる
     */
    public function test_申請者と勤怠情報が取得できる(): void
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

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.index'));

        $response->assertViewHas('applications', function ($applications) use ($application, $user, $attendance) {
            $record = $applications->firstWhere('id', $application->id);

            return $record !== null
                && $record->user->id === $user->id
                && $record->attendance->id === $attendance->id;
        });
    }

    /**
     * 申請詳細画面が正常に表示される
     */
    public function test_申請詳細画面が正常に表示される(): void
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

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.show', [
                'id' => $application->id,
            ]));

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-application-detail');
    }

    /**
     * 申請者情報が取得できる
     */
    public function test_申請者情報が取得できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
            'name' => 'テストユーザー',
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.show', [
                'id' => $application->id,
            ]));

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->id === $user->id
                && $viewUser->name === 'テストユーザー';
        });
    }

    /**
     * 出勤・退勤時刻が設定される
     */
    public function test_出勤・退勤時刻が設定される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('application.show', [
                'id' => $application->id,
            ]));

        $response->assertViewHas('application', function ($record) {
            return $record->new_clock_in === '09:30'
                && $record->new_clock_out === '18:00';
        });
    }

    /**
     * 申請を承認するとステータスがapprovedになる
     */
    public function test_申請を承認するとステータスがapprovedになる(): void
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
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:00',
            'comment' => '勤怠時間を修正しました',
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('application.update', [
                'id' => $application->id,
            ]));

        $response->assertRedirect('/stamp_correction_request/list');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'approval_status' => 'approved',
        ]);
    }

    /**
     * 申請内容が勤怠情報に反映される
     */
    public function test_申請内容が勤怠情報に反映される(): void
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

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:00',
            'comment' => '勤怠時間を修正しました',
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('application.update', [
                'id' => $application->id,
            ]));

        $response->assertRedirect('/stamp_correction_request/list');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:30:00',
            'clock_out' => '18:00:00',
            'comment' => '勤怠時間を修正しました',
        ]);
    }

    /**
     * 既存の休憩データが削除され、新しい休憩データが登録される
     */
    public function test_既存の休憩データが削除され、新しい休憩データが登録される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => '修正申請',
            'approval_status' => 'pending',
        ]);

        // 既存の休憩データ
        $oldBreak = $attendance->breaks()->create([
            'user_id' => $user->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $payload = [
            'new_break_in' => ['12:30'],
            'new_break_out' => ['13:30'],
        ];

        $response = $this->actingAs($admin)
            ->post(route('application.update', [
                'id' => $application->id,
            ]), $payload);

        $response->assertRedirect('/stamp_correction_request/list');

        // 既存の休憩データが削除されている
        $this->assertDatabaseMissing('attendance_breaks', [
            'id' => $oldBreak->id,
        ]);

        // 新しい休憩データが登録されている
        $this->assertDatabaseHas('attendance_breaks', [
            'attendance_id' => $attendance->id,
            'break_in' => '12:30:00',
            'break_out' => '13:30:00',
        ]);
    }
}
