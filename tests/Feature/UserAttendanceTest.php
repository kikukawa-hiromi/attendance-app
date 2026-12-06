<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_ログインユーザーは勤怠一覧画面を表示できる(): void
    {
        $user = User::factory()->create();

        // ログインユーザーの勤怠データを作成
        Attendance::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertViewIs('user.user-attendance-list');

        // ビューに必要な変数がすべてセットされているか検証
        $response->assertViewHasAll([
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords',
        ]);
    }

    public function test_自分が行った勤怠情報が全て表示されている(): void
    {
        Carbon::setTestNow('2026-11-20');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // 自分のデータと他人の同日（11月10日）データを作成
        $ownAttendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-10',
        ]);
        $otherAttendance = Attendance::factory()->create([
            'user_id' => $otherUser->id,
            'date'    => '2026-11-10',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.list'));

        $records = $response->viewData('formattedAttendanceRecords');

        $day10 = $records->firstWhere('date', '2026-11-10');

        // 自分のIDが正しく入っており、他人のIDが混ざっていないことを検証
        $this->assertEquals($ownAttendance->id, $day10->id);
        $this->assertNotEquals($otherAttendance->id, $day10->id);

        Carbon::setTestNow();
    }

    public function test_今月の全日数分のデータが作成される(): void
    {
        // テスト内の現在日時を 2026年11月20日 に固定（11月は全30日）
        Carbon::setTestNow('2026-11-20');

        $user = User::factory()->create();

        // 11月5日のみ打刻データを作成
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-05',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.list'));

        $response->assertStatus(200);
        $response->assertViewIs('user.user-attendance-list');
        $response->assertViewHasAll([
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords',
        ]);

        $records = $response->viewData('formattedAttendanceRecords');

        // 2026年11月（30日間）の全日付分データが存在すること
        $this->assertCount(30, $records);

        // 打刻済みの 11月5日（5日目）の存在検証
        $day5 = $records->firstWhere('date', '2026-11-05');
        $this->assertNotNull($day5);
        $this->assertEquals($attendance->id, $day5->id);

        // 未打刻の 11月1日（1日目）は補完用の空データ（id: -1）であること
        $day1 = $records->firstWhere('date', '2026-11-01');
        $this->assertNotNull($day1);
        $this->assertEquals('2026-11-01', $day1['id']);
        $this->assertNull($day1['clock_in']);

        Carbon::setTestNow(); // 日時固定の解除
    }

    public function test_指定月の全日数が取得され、前月・翌月の計算も正しいこと(): void
    {
        $user = User::factory()->create();

        // 2026年10月を指定（10月は全31日）
        $response = $this->actingAs($user)->get(route('attendance.list', ['date' => '2026-10-15']));

        $response->assertStatus(200);

        $records = $response->viewData('formattedAttendanceRecords');

        // 10月は 31日分 生成されること
        $this->assertCount(31, $records);

        $viewDate = $response->viewData('date');
        $previousMonth = $response->viewData('previousMonth');
        $nextMonth = $response->viewData('nextMonth');

        // 表示月・前月・翌月の年月検証
        $this->assertEquals('2026-10', $viewDate->format('Y-m'));
        $this->assertEquals('2026-09', $previousMonth->format('Y-m'));
        $this->assertEquals('2026-11', $nextMonth->format('Y-m'));
    }

    public function test_ログインユーザーが勤怠詳細画面を閲覧できる(): void
    {
        $user = User::factory()->create();

        // 2026年11月21日の勤怠データを作成
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-21',
        ]);

        // 紐づく休憩データを作成
        $attendance->breaks()->create([
            'break_in'  => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        // 詳細画面へアクセス
        $response = $this->actingAs($user)->get(route('attendance.show', $attendance));

        $response->assertStatus(200);
        $response->assertViewIs('user.user-detail');
        $response->assertViewHasAll(['user', 'data']);

        $data = $response->viewData('data');

        // 年と月日の日本語整形が正しいこと
        $this->assertEquals('2026年', $data->year);
        $this->assertEquals('11月21日', $data->date);

        // 休憩データが事前ロードされていること
        $this->assertTrue($data->relationLoaded('breaks'));
        $this->assertCount(1, $data->breaks);
    }

    public function test_既存の勤怠データが存在する場合、申請データと休憩申請データが作成される(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '打刻漏れ修正の申請',
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['13:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        // 申請情報の検証
        $this->assertDatabaseHas('applications', [
            'user_id'         => $user->id,
            'clock_in'        => '09:00',
            'clock_out'       => '18:00',
            'comment'         => '打刻漏れ修正の申請',
            'approval_status' => 'pending',
        ]);

        // 作成された申請情報のIDを取得
        $application = Application::where('user_id', $user->id)->first();

        // 申請休憩情報の検証
        $this->assertDatabaseHas('application_breaks', [
            'application_id' => $application->id,
            'break_in'       => '12:00',
            'break_out'      => '13:00',
        ]);
    }

    public function test_勤怠データが存在しない場合でも新規に申請データが作成される(): void
    {
        $user = User::factory()->create();
        $dateStr = '2026-11-26';

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '新規日付での修正申請',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        $response = $this->actingAs($user)
            ->from("/attendance/{$dateStr}")
            ->post("/attendance/{$dateStr}", $payload);

        $response->assertRedirect("/attendance/{$dateStr}");

        // 勤怠データが新規登録されていること
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date'    => $dateStr,
            'status'  => null,
        ]);

        $attendance = Attendance::with('breaks')
            ->where('user_id', $user->id)
            ->whereDate('date', $dateStr)
            ->first();

        // 申請データが登録されていること
        $this->assertDatabaseHas('applications', [
            'user_id'         => $user->id,
            'attendance_id'   => $attendance->id,
            'clock_in'        => '09:00',
            'clock_out'       => '18:00',
            'comment'         => '新規日付での修正申請',
            'approval_status' => 'pending',
        ]);

        $this->assertDatabaseCount('application_breaks', 0);
    }
}
