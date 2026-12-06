<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    /**
     * スタッフ一覧画面が正常に表示される
     */
    public function test_スタッフ一覧画面が正常に表示される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-list');
    }

    /**
     * 一般ユーザーだけが取得される
     */
    public function test_一般ユーザーだけが取得される(): void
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

        $admin2 = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.index'));

        $response->assertViewHas('users', function ($users) use ($user1, $user2, $admin, $admin2) {
            return $users->count() === 2
                && $users->contains('id', $user1->id)
                && $users->contains('id', $user2->id)
                && !$users->contains('id', $admin->id)
                && !$users->contains('id', $admin2->id);
        });
    }

    /**
     * 一般ユーザーはスタッフ一覧画面にアクセスできない
     */
    public function test_一般ユーザーはスタッフ一覧画面にアクセスできない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('staff.index'));

        $response->assertForbidden();
    }

    /**
     * スタッフ月間勤怠一覧画面が正常に表示される
     */
    public function test_スタッフ月間勤怠一覧画面が正常に表示される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.list', ['id' => $user->id]));

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-attendance-list');
    }

    /**
     * dateパラメータがない場合は今月の勤怠を取得する
     */
    public function test_dateパラメータがない場合は今月の勤怠を取得する(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 10:00:00'));

        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.list', ['id' => $user->id]));

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === '2026-12';
        });

        $this->travelBack();
    }

    /**
     * 指定した年月の勤怠情報が取得される
     */
    public function test_指定した年月の勤怠情報が取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-15',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        // 前月の勤怠
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-10-31',
        ]);

        // 翌月の勤怠
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-01',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.list', [
                'id' => $user->id,
                'date' => '2026-11-15',
            ]));

        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            $record = $records->firstWhere('id', $attendance->id);

            return $record !== null;
        });

        $response->assertViewHas('formattedAttendanceRecords', function ($records) {
            return $records->count() === 30;
        });
    }

    /**
     * 月の全日付分の勤怠レコードが作成される
     */
    public function test_月の全日付分の勤怠レコードが作成される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.list', [
                'id' => $user->id,
                'date' => '2026-11-15',
            ]));

        $response->assertViewHas('formattedAttendanceRecords', function ($records) {
            return $records->count() === 30
                && $records->first()['date'] === '2026-11-01'
                && $records->last()['date'] === '2026-11-30';
        });
    }

    /**
     * 登録済み勤怠情報が取得される
     */
    public function test_登録済み勤怠情報が取得される(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-15',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('staff.list', [
                'id' => $user->id,
                'date' => '2026-11-15',
            ]));

        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            $record = $records->firstWhere('id', $attendance->id);

            return $record !== null
                && $record->clock_in === '09:00'
                && $record->clock_out === '18:00';
        });
    }

    /**
     * 一般ユーザーはスタッフ勤怠一覧にアクセスできない
     */
    public function test_一般ユーザーはスタッフ勤怠一覧にアクセスできない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $targetUser = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('staff.list', [
                'id' => $targetUser->id,
            ]));

        $response->assertForbidden();
    }
}