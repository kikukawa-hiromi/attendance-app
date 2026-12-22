<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationBreak;
use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAttendanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠一覧を取得できること
     */
    public function test_勤怠一覧を取得できること(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->count(3)
            ->sequence(fn ($sequence) => [
                'date' => Carbon::create(2026, 11, 1)
                    ->addDays($sequence->index)
                    ->format('Y-m-d'),
            ])
            ->create([
                'user_id' => $user->id,
            ]);

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    /**
     * 勤怠一覧をuser_idで絞り込みできること
     */
    public function test_勤怠一覧をuser_idで絞り込みできること(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Attendance::factory()->count(2)->create([
            'user_id' => $user1->id,
        ]);
        Attendance::factory()->count(3)->create([
            'user_id' => $user2->id,
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?user_id='.$user1->id
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * 勤怠一覧をdateで絞り込みできること
     */
    public function test_勤怠一覧をdateで絞り込みできること(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-01',
        ]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-02',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?date=2026-12-01'
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.date', '2026-12-01');
    }

    /**
     * 勤怠一覧をmonthで絞り込みできること
     */
    public function test_勤怠一覧をmonthで絞り込みできること(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-01',
        ]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-15',
        ]);

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2027-01-01',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?month=2026-12'
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * 勤怠一覧をper_pageで表示件数を変更できること
     */
    public function test_勤怠一覧をper_pageで表示件数を変更できること(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->count(25)
            ->sequence(fn ($sequence) => [
                'date' => Carbon::create(2026, 11, 1)
                    ->addDays($sequence->index)
                    ->format('Y-m-d'),
            ])
            ->create([
                'user_id' => $user->id,
            ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?per_page=10'
        );

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25);
    }

    /**
     * 勤怠一覧をper_page未指定の場合は20件になること
     */
    public function test_勤怠一覧をper_page未指定の場合は20件になること(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->count(25)
            ->sequence(fn ($sequence) => [
                'date' => Carbon::create(2026, 11, 1)
                    ->addDays($sequence->index)
                    ->format('Y-m-d'),
            ])
            ->create([
                'user_id' => $user->id,
            ]);

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 25);
    }

    /**
     * 勤怠詳細と関連データを取得できること
     */
    public function test_勤怠詳細と関連データを取得できること(): void
    {
        // ユーザー作成
        $user = User::factory()->create();

        // 勤怠データ作成
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
        ]);

        // 勤怠に紐づく休憩データ作成
        AttendanceBreak::factory()->create([
            'attendance_id' => $attendance->id,
        ]);

        // 修正申請データ作成
        $application = Application::factory()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
        ]);

        // 修正申請に紐づく休憩データ作成
        ApplicationBreak::factory()->create([
            'application_id' => $application->id,
        ]);

        // API実行
        $response = $this->getJson(
            "/api/v1/attendance-records/{$attendance->id}"
        );

        // ステータス確認
        $response->assertOk();

        // JSON構造確認
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'breaks',
                'applications' => [
                    '*' => [
                        'breaks',
                    ],
                ],
            ],
        ]);

        // リレーション件数確認
        $response->assertJsonCount(1, 'data.breaks');
        $response->assertJsonCount(1, 'data.applications');
        $response->assertJsonCount(
            1,
            'data.applications.0.breaks'
        );
    }

    /**
     * 勤怠情報が存在しない場合、404と日本語メッセージを返すこと
     */
    public function test_勤怠情報が存在しない場合、404と日本語メッセージを返すこと(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records/99999'
        );

        $response->assertStatus(404)
            ->assertJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    /**
     * 認証済みユーザーが勤怠情報を登録できること
     */
    public function test_勤怠情報を登録できること(): void
    {
        // ユーザー作成
        $user = User::factory()->create();

        // Sanctum認証
        Sanctum::actingAs($user);

        // 登録データ
        $data = [
            'date' => '2027-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '備考',
        ];

        // API実行
        $response = $this->postJson(
            '/api/v1/attendance-records',
            $data
        );

        // HTTPステータス確認
        $response->assertCreated();

        // JSONレスポンス確認
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'date',
                'clock_in',
                'clock_out',
            ],
        ]);

        // ユーザー情報確認
        $response->assertJsonPath('data.user_id', $user->id);

        // DB登録確認
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date' => '2027-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '備考',
        ]);
    }

    /**
     * 未認証の場合、勤怠情報を登録できないこと
     */
    public function test_未認証の場合は勤怠情報を登録できないこと(): void
    {
        $data = [
            'date' => '2027-12-19',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => '備考',
        ];

        // API実行
        $response = $this->postJson(
            '/api/v1/attendance-records',
            $data
        );

        // 401を確認
        $response->assertUnauthorized();

        // DBに登録されていないこと
        $this->assertDatabaseCount('attendances', 0);
    }

    /**
     * 日付が未入力の場合は登録できないこと
     */
    public function test_日付が未入力の場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);

        $this->assertDatabaseCount('attendances', 0);
    }

    /**
     * 日付形式が不正な場合は登録できないこと
     */
    public function test_日付形式が不正な場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026/12/19',
            'clock_in' => '09:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    /**
     * 同一ユーザー・同一日付の勤怠は登録できないこと
     */
    public function test_同一日付の勤怠は重複登録できないこと(): void
    {
        $user = User::factory()->create();

        Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-19',
        ]);

        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    /**
     * 別ユーザーの同一日付の勤怠は登録できること
     */
    public function test_別ユーザーの同一日付の勤怠は登録できること(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Attendance::factory()->create([
            'user_id' => $user1->id,
            'date' => '2026-12-19',
        ]);

        Sanctum::actingAs($user2);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertCreated();
    }

    /**
     * 出勤時刻が未入力の場合は登録できないこと
     */
    public function test_出勤時刻が未入力の場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_out' => '18:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['clock_in']);
    }

    /**
     * 出勤時刻の形式が不正な場合は登録できないこと
     */
    public function test_出勤時刻の形式が不正な場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '09:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['clock_in']);
    }

    /**
     * 退勤時刻の形式が不正な場合は登録できないこと
     */
    public function test_退勤時刻の形式が不正な場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['clock_out']);
    }

    /**
     * 退勤時刻が出勤時刻以前の場合は登録できないこと
     */
    public function test_退勤時刻が出勤時刻以前の場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '18:00:00',
            'clock_out' => '09:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['clock_out']);
    }

    /**
     * 備考が255文字を超える場合は登録できないこと
     */
    public function test_備考が255文字を超える場合は登録できないこと(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'date' => '2026-12-19',
            'clock_in' => '09:00:00',
            'comment' => str_repeat('あ', 256),
        ];

        $response = $this->postJson('/api/v1/attendance-records', $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);
    }

    /**
     * 他人の勤怠情報は更新できないこと
     */
    public function test_他人の勤怠情報は更新できないこと(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user1->id,
            'date' => '2027-12-19',
        ]);

        Sanctum::actingAs($user2);

        $data = [
            'date' => '2027-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ];

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendance->id}",
            $data
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $user1->id,
        ]);
    }

    /**
     * 管理ユーザーは他人の勤怠情報を更新できること
     */
    public function test_管理ユーザーは他人の勤怠情報を更新できること(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date' => '2027-12-19',
            'clock_in' => '09:00:00',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendance->id}",
            [
                'date' => '2027-12-19',
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $user->id,
            'date' => '2027-12-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    /**
     * 他人の勤怠情報は削除できないこと
     */
    public function test_他人の勤怠情報は削除できないこと(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $attendance = Attendance::factory()->create([
            'user_id' => $user1->id,
        ]);

        Sanctum::actingAs($user2);

        $response = $this->deleteJson(
            "/api/v1/attendance-records/{$attendance->id}"
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
        ]);
    }
}
