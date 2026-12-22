<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインユーザーがレポート画面を表示できる
     */
    public function test_ログインユーザーがレポート画面を表示できる(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('report.index'));

        $response->assertStatus(200);
        $response->assertViewIs('reports.index');
    }

    /**
     * 未ログインユーザーはレポート画面を表示できない
     */
    public function test_未ログインユーザーはレポート画面を表示できない(): void
    {
        $response = $this->get(route('report.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * 月次推移と6ヶ月分の集計が正しい
     */
    public function test_月次推移と6ヶ月分の集計が正しい(): void
    {
        $user = User::factory()->create();

        // 7月：通常勤務（実労働8時間）
        $this->createAttendance($user, '2026-07-10', '09:00', '18:00');

        // 12月：通常勤務（実労働8時間）
        $this->createAttendance($user, '2026-12-01', '09:00', '18:00');

        // 12月：遅刻（実労働7時間30分）
        $this->createAttendance($user, '2026-12-02', '09:30', '18:00');

        // 12月：早退（実労働7時間）
        $this->createAttendance($user, '2026-12-03', '09:00', '17:00');

        // 12月：長時間労働（実労働12時間）
        $this->createAttendance($user, '2026-12-04', '08:00', '21:00');

        $response = $this->actingAs($user)
            ->get(route('report.index'));

        $response->assertStatus(200);

        // 6ヶ月分の月次データが存在する
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {
            return $monthlyTrend->count() === 6;
        });

        // 12月の月次集計を確認
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {

            $december = $monthlyTrend->firstWhere('month', '2026-12');

            return (int) $december['work_count'] === 4
                && (int) $december['late_count'] === 1
                && (int) $december['early_leave_count'] === 1
                && (int) $december['long_work_count'] === 1
                && (int) $december['work_minutes'] === 2070
                && (int) $december['overtime_minutes'] === 240;
        });

        // 6ヶ月分の集計を確認
        $response->assertViewHas('summary', function ($summary) {
            return (int) $summary['total_work_minutes'] === 2550
                && (int) $summary['total_overtime_minutes'] === 240
                && (int) $summary['avg_work_minutes'] === 510;
        });

        // 今月の勤怠異常情報を確認
        $response->assertViewHas('anomalies', function ($anomalies) {
            return (int) $anomalies['late_count'] === 1
                && (int) $anomalies['early_leave_count'] === 1
                && (int) $anomalies['long_work_count'] === 1;
        });
    }

    /**
     * 勤怠記録がない場合に0集計が正しく出力される
     */
    public function test_勤怠記録がない場合に0集計が正しく出力される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('report.index'));

        $response->assertStatus(200);

        // 6ヶ月分の月次データが存在する
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {
            return $monthlyTrend->count() === 6;
        });

        // 12月の月次集計を確認
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {

            $december = $monthlyTrend->firstWhere('month', '2026-12');

            return (int) $december['work_count'] === 0
                && (int) $december['late_count'] === 0
                && (int) $december['early_leave_count'] === 0
                && (int) $december['long_work_count'] === 0
                && (int) $december['work_minutes'] === 0
                && (int) $december['overtime_minutes'] === 0;
        });

        // 6ヶ月分の集計を確認
        $response->assertViewHas('summary', function ($summary) {
            return (int) $summary['total_work_minutes'] === 0
                && (int) $summary['total_overtime_minutes'] === 0
                && (int) $summary['avg_work_minutes'] === 0;
        });

        // 今月の勤怠異常情報を確認
        $response->assertViewHas('anomalies', function ($anomalies) {
            return (int) $anomalies['late_count'] === 0
                && (int) $anomalies['early_leave_count'] === 0
                && (int) $anomalies['long_work_count'] === 0;
        });
    }

    /**
     * 他ユーザーの勤怠情報が集計されない
     */
    public function test_他ユーザーの勤怠情報が集計されない(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // ログインユーザーの勤怠
        $this->createAttendance(
            $user,
            '2026-12-01',
            '09:00',
            '18:00'
        );

        // 他ユーザーの勤怠
        $this->createAttendance(
            $otherUser,
            '2026-12-02',
            '08:00',
            '21:00'
        );

        $response = $this->actingAs($user)
            ->get(route('report.index'));

        $response->assertViewHas('summary', function ($summary) {
            return $summary['total_work_minutes'] === 480
                && $summary['total_overtime_minutes'] === 0;
        });
    }

    /**
     * 勤怠データを作成する共通処理
     *
     * @param  User  $user  ユーザー
     * @param  string  $date  日付
     * @param  string  $clockIn  出勤時刻
     * @param  string  $clockOut  退勤時刻
     */
    private function createAttendance(User $user, string $date, string $clockIn, string $clockOut): void
    {
        $attendance = $user->attendances()->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        // 休憩時間：12:00～13:00
        $attendance->breaks()->create([
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);
    }
}
