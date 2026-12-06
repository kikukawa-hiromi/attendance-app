<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApplicationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 申請一覧画面を表示できる
     */
    public function test_申請一覧画面を表示できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('application.index'));

        $response->assertStatus(200);
        $response->assertViewIs('user.user-application-list');
        $response->assertViewHasAll([
            'user',
            'formattedApplications',
        ]);
    }

    /**
     * ログインユーザーの申請だけを取得できる
     */
    public function test_ログインユーザーの申請だけを取得できる(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $otherAttendance = Attendance::factory()->create([
            'user_id' => $otherUser->id,
            'date' => '2026-11-27',
        ]);

        Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        Application::factory()->create([
            'user_id' => $otherUser->id,
            'attendance_id' => $otherAttendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get(route('application.index'));

        $response->assertStatus(200);

        $applications = $response->viewData('formattedApplications');

        $this->assertCount(1, $applications);
        $this->assertEquals($user->id, $applications->first()->user_id);
    }

    /**
     * 詳細画面が正常に表示されること
     */
    public function test_申請詳細画面が表示される(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get(route('user.application.show', [
                'id' => $application->id,
            ]));

        $response->assertStatus(200);
        $response->assertViewIs('user.user-detail');
    }

    /**
     * 申請状態が正しく渡されること
     */
    public function test_申請状態が取得できる(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->get(route('user.application.show', [
                'id' => $application->id,
            ]));

        $response->assertViewHas('data', function ($data) {
            return $data->application === 'pending';
        });
    }

    /**
     * 休憩情報が取得できること
     */
    public function test_休憩情報が取得できる(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-26',
        ]);

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
        ]);

        $application->breaks()->create([
            'user_id' => $user->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $response = $this->actingAs($user)
            ->get(route('user.application.show', [
                'id' => $application->id,
            ]));

        $response->assertViewHas('data', function ($data) {
            return $data->breaks->count() === 1
                && $data->breaks->first()->break_in === '12:00'
                && $data->breaks->first()->break_out === '13:00';
        });
    }
}
