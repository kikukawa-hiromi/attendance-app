<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateAttendanceRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 出勤時刻、退勤時刻、備考が未入力
     */
    public function test_出勤時刻、退勤時刻、備考が未入力の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '',
            'new_clock_out' => '',
            'comment'       => '',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_clock_in' => '出勤時間を入力してください',
        ]);
        $response->assertSessionHasErrors([
            'new_clock_out' => '退勤時間を入力してください',
        ]);
        $response->assertSessionHasErrors([
            'comment' => '備考を記入してください',
        ]);
    }

    /**
     * 出勤時刻、退勤時刻、休憩開始時間、休憩終了時間の形式が不正
     */
    public function test_出勤時刻、退勤時刻、休憩開始時間、休憩終了時間の形式が不正な場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '9時',
            'new_clock_out' => '18時',
            'comment'       => '備考',
            'new_break_in'  => ['12時'],
            'new_break_out' => ['13時'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_clock_in' => '出勤時間は時間形式で入力してください',
        ]);
        $response->assertSessionHasErrors([
            'new_clock_out' => '退勤時間は時間形式で入力してください',
        ]);
        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩開始時間は時間形式で入力してください',
        ]);
        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩終了時間は時間形式で入力してください',
        ]);
    }

    /**
     * コメントが256文字以上
     */
    public function test_コメントが256文字以上の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '9:00',
            'new_clock_out' => '18:00',
            'comment'       => str_repeat('あ', 256),
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['13:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'comment' => '備考は255文字以内で入力してください',
        ]);
    }
    /**
     * 出勤時刻が退勤時刻より後
     */
    public function test_出勤時刻が退勤時刻より後の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '18:00',
            'new_clock_out' => '09:00',
            'comment'       => 'コメント',
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['13:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_clock_out' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * 休憩開始時刻が未入力
     */
    public function test_休憩開始時刻が未入力の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '18:00',
            'new_clock_out' => '09:00',
            'comment'       => 'コメント',
            'new_break_in'  => [''],
            'new_break_out' => ['13:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩開始時間を入力してください',
        ]);
    }

    /**
     * 休憩終了時刻が未入力
     */
    public function test_休憩終了時刻が未入力の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '18:00',
            'new_clock_out' => '09:00',
            'comment'       => 'コメント',
            'new_break_in'  => ['12:00'],
            'new_break_out' => [''],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩終了時間を入力してください',
        ]);
    }

    /**
     * 休憩開始時刻が出勤時刻以前
     */
    public function test_休憩開始時刻が出勤時刻以前の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => 'コメント',
            'new_break_in'  => ['08:00'],
            'new_break_out' => ['13:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩時間が不適切な値です',
        ]);
    }

    /**
     * 休憩開始時刻が退勤時刻よりあと
     */
    public function test_休憩開始時刻が退勤時刻よりあとの場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => 'コメント',
            'new_break_in'  => ['19:00'],
            'new_break_out' => ['20:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * 休憩終了時刻が退勤時刻以後
     */
    public function test_休憩終了時刻が退勤時刻以後の場合エラー(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => 'コメント',
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['19:00'],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * 休憩時間が両方未入力なら正常
     */
    public function test_休憩時間が両方未入力なら正常(): void
    {
        $user = User::factory()->create();
        $attendance = Attendance::factory()->create([
            'user_id' => $user->id,
            'date'    => '2026-11-26',
        ]);

        $payload = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => 'コメント',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        // リクエストの実行
        $response = $this->actingAs($user)
            ->from("/attendance/{$attendance->id}")
            ->post("/attendance/{$attendance->id}", $payload);

        // レスポンスの検証
        $response->assertRedirect("/attendance/{$attendance->id}");

        $response->assertSessionHasNoErrors();
    }
}
