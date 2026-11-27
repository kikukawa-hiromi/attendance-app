<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_勤怠データが存在しない場合、ステータスは「勤務外」として表示(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $response->assertViewIs('user.attendance-register');
        $response->assertViewHas('user');
        $response->assertViewHas('formattedDate');
        $response->assertViewHas('formattedTime');

        // ビューに渡された $user の attendance_status が「勤務外」であることの検証
        $viewUser = $response->viewData('user');
        $this->assertEquals('勤務外', $viewUser->attendance_status);
    }

    public function test_本日のレコード（ClockIn）が存在する場合、ステータスは「出勤中」として表示(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('出勤中', $viewUser->attendance_status);
    }

    public function test_本日のレコード（Break）が存在する場合、ステータスは「休憩中」として表示(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'Break',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('休憩中', $viewUser->attendance_status);
    }

    public function test_本日のレコード（ClockOut）が存在する場合、ステータスは「退勤済」として表示(): void
    {
        $user = User::factory()->create();
        Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'ClockOut',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $viewUser = $response->viewData('user');
        $this->assertEquals('退勤済', $viewUser->attendance_status);
    }

    public function test_未出勤状態から出勤ボタンを押した場合、新規レコードが登録される(): void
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

    public function test_出勤済みの状態で再度出勤ボタンを押しても、二重登録されない(): void
    {
        $user = User::factory()->create();
        $existingAttendance = Attendance::factory()->create([
            'user_id'  => $user->id,
            'date'     => today(),
            'status'   => 'ClockIn',
            'clock_in' => '09:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_in',
        ]);

        $response->assertRedirect();

        // attendances テーブルのレコード数が 1 件のままであること
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_出勤中の状態で休憩入を押した場合、休憩レコードに新規登録され、ステータスは「休憩中」となる(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_in',
        ]);

        $response->assertRedirect();

        // ステータスが更新されたか
        $this->assertDatabaseHas('attendances', [
            'id'     => $attendance->id,
            'status' => 'Break',
        ]);

        // 休憩テーブルに休憩開始レコードが登録されたか
        $this->assertDatabaseHas('attendance_breaks', [
            'attendance_id' => $attendance->id,
            'break_out'     => null,
        ]);
    }

    public function test_未出勤の状態で休憩入を押しても更新・作成されない(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_in',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('attendance_breaks', 0);
    }

    public function test_休憩中の状態で休憩戻を押した場合、休憩レコードが更新され、ステータスは「出勤中」となる(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'Break',
        ]);

        // 休憩レコードを作成
        $break = $attendance->breaks()->create([
            'break_in' => '12:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_out',
        ]);

        $response->assertRedirect();

        // ステータスが更新されたか
        $this->assertDatabaseHas('attendances', [
            'id'     => $attendance->id,
            'status' => 'ClockIn',
        ]);

        // 休憩テーブルの休憩時間が更新されたか
        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $break->id,
        ]);
        
        $this->assertNotNull($break->fresh()->break_out);
    }

    public function test_出勤中（ClockIn）の状態で休憩戻を押しても更新されない(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'ClockIn',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'break_out',
        ]);

        $response->assertRedirect();

        // レコードが更新されていないこと
        $this->assertDatabaseHas('attendances', [
            'id'     => $attendance->id,
            'status' => 'ClockIn',
        ]);
    }

    public function test_出勤中（ClockIn）の状態で退勤ボタンを押すと、レコードが退勤済（ClockOut）に更新される(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id'  => $user->id,
            'date'     => today(),
            'status'   => 'ClockIn',
            'clock_in' => '09:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect();

        // レコードが更新されていること
        $this->assertDatabaseHas('attendances', [
            'id'     => $attendance->id,
            'status' => 'ClockOut',
        ]);
    }

    public function test_休憩中の状態で、退勤ボタンを押しても更新されない(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => today(),
            'status'  => 'Break',
            'clock_out'  => null,
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect();

        // データが更新されていないこと
        $this->assertDatabaseHas('attendances', [
            'id'        => $attendance->id,
            'status'    => 'Break',
            'clock_out' => null,
        ]);
    }

    public function test_未出勤の状態で、退勤ボタンを押しても作成されない(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect();

        // レコードが作成されていないこと
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_退勤済（ClockOut）の状態で退勤ボタンを押しても再更新されない(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id'   => $user->id,
            'date'      => today(),
            'status'    => 'ClockOut',
            'clock_in'  => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.store'), [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect();

        // status が ClockOut のままであること
        $this->assertDatabaseHas('attendances', [
            'id'     => $attendance->id,
            'status' => 'ClockOut',
        ]);
    }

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

    public function test_ログインユーザー自身の勤怠データのみが取得される(): void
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

    public function test_日付パラメータなしの場合、今月の全日数分のデータが作成される(): void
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

        $this->assertDatabaseHas('applications', [
            'user_id'         => $user->id,
            'clock_in'        => '09:00',
            'clock_out'       => '18:00',
            'comment'         => '新規日付での修正申請',
            'approval_status' => 'pending',
        ]);

        $this->assertDatabaseCount('application_breaks', 0);
    }
}
