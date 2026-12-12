<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAttendanceReportController extends Controller
{
    /**
     * マイ勤怠レポート画面を表示
     * @param Request $request HTTPリクエスト
     * @return View マイ勤怠レポート画面
     */
    public function index(Request $request): View
    {
        // ログインユーザーを取得
        $user = $request->user();

        // 過去 6 ヶ月分の勤怠情報を取得
        $existingAttendances = $user->attendances()
            ->with('breaks')
            ->whereBetween('date', [
                today()->subMonths(5)->startOfMonth(),
                today()->endOfMonth(),
            ])
            ->get()
            ->groupBy(function ($item) {
                return Carbon::parse($item->date)->format('Y-m');
            });

        // 過去 6 ヶ月分の月の期間オブジェクトを作成
        $period = CarbonPeriod::create(
            today()->subMonths(5)->startOfMonth()->format('Y-m'),
            today()->startOfMonth()->format('Y-m'),
            '1 month'
        );

        // 過去 6 ヶ月分の月次推移情報の集計を取得
        // 月コレクションに対して map 処理
        $monthlyTrend = collect($period)->map(function ($date) use ($existingAttendances) {
 
            // 該当月の勤怠情報を取得
            $yearMonth = $date->format('Y-m');
            $attendances = $existingAttendances->get($yearMonth, collect());

            $validAttendances = $attendances->filter(function ($attendance) {
                return $attendance->total_time_minutes !== null;
            });

            // 出勤日数（労働時間が取得できる勤怠のみ）
            $attendanceCount = $validAttendances->count();

            // 遅刻回数
            $lateCount = $validAttendances->filter(function ($attendance) {
                return $attendance->clock_in > '09:00';
            })->count();

            // 早退回数
            $earlyLeaveCount = $validAttendances->filter(function ($attendance) {
                return $attendance->clock_out < '18:00';
            })->count();

            // 長時間労働日数
            $longWorkCount = $validAttendances->filter(function ($attendance) {
                return $attendance->total_time_minutes > 600;
            })->count();

            // 総労働時間
            $workMinutes = $validAttendances->sum('total_time_minutes');

            // 残業時間（1日8時間を超えた分）
            $overtimeMinutes = $validAttendances->sum(function ($attendance) {
                return max(0, ($attendance->total_time_minutes ?? 0) - 480);
            });

            // ここで月ごとの集計を行う
            return [
                'month' => $yearMonth,
                'work_count' => $attendanceCount,
                'late_count' => $lateCount,
                'early_leave_count' => $earlyLeaveCount,
                'long_work_count' => $longWorkCount,
                'work_minutes' => $workMinutes,
                'overtime_minutes' => $overtimeMinutes,
            ];
        });

        // 一日あたりの平均労働時間
        $sumWorkCount = $monthlyTrend->sum('work_count');
        $sumWorkMinutes = $monthlyTrend->sum('work_minutes');
        $averageWorkMinutes = $sumWorkCount > 0
            ? round($sumWorkMinutes / $sumWorkCount)
            : 0;

        // 過去 6 ヶ月分の集計を取得
        $summary = [
                'total_work_minutes' => $sumWorkMinutes,
                'total_overtime_minutes' => $monthlyTrend->sum('overtime_minutes'),
                'avg_work_minutes' => $averageWorkMinutes,
            ];

        // 今月の勤怠異常情報を取得
        $anomalies = $monthlyTrend
            ->first(function ($attendance) {
                return $attendance['month'] === today()->format('Y-m');
            });

        return view('reports.index', compact('summary','monthlyTrend','anomalies'));
    }
}
