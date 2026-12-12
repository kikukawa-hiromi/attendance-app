<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStaffController extends Controller
{
    /**
     * スタッフ一覧を表示
     * @return View スタッフ一覧画面
     */
    public function index(): View
    {
        // 一般ユーザー情報を取得
        $users = User::where('admin_status', false)
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * スタッフ別勤怠一覧を表示
     * @param Request $request HTTPリクエスト
     * @param string $id ユーザーID
     * @return View スタッフ一覧画面
     */
    public function list(Request $request, string $id): View
    {
        // ユーザー情報を取得
        $user = User::find($id);

        // 指定がない場合は、今日
        $dateInput = $request->query('date');
        $date = $dateInput ? Carbon::parse($dateInput) : now();

        // 勤怠情報を取得
        $existingAttendances = Attendance::with(['breaks'])
            ->where('user_id', $user->id)
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });

        // 他の変数が変更されないように、独立して前月・翌月を取得
        $previousMonth = $date->copy()->subMonthNoOverflow();
        $nextMonth = $date->copy()->addMonthNoOverflow();

        // 月の全日付（1日〜末日）の期間オブジェクトを作成
        $period = CarbonPeriod::create(
            $date->copy()->startOfMonth(),
            $date->copy()->endOfMonth()
        );

        // 日付コレクションに対して map 処理
        $formattedAttendanceRecords = collect($period)->map(function ($date) use ($existingAttendances) {
            $dateString = $date->format('Y-m-d');

            // 該当日のデータがあればフォーマットして返し、無ければ空配列を返す
            if ($attendance = $existingAttendances->get($dateString)) {
                return $attendance;
            }

            return [
                'id'               => null,
                'date'             => $dateString,
                'clock_in'         => null,
                'clock_out'        => null,
                'total_break_time' => null,
                'total_time'       => null,
                'status'           => null,
            ];
        });

        return view('admin.staff-attendance-list', 
            compact('user', 'date', 'previousMonth', 'nextMonth', 'formattedAttendanceRecords'));
    }

    /**
     * スタッフ別勤怠一覧のCSV出力
     * @param Request $request HTTPリクエスト
     * @return StreamedResponse ストリームレスポンス
     */
    public function export(Request $request): StreamedResponse
    {
        $userId = $request->input('user_id', null);
        $yearMonth = $request->input('year_month', null);
        [$year, $month] = explode('-', $yearMonth);

        // ユーザー情報を取得
        $user = User::find($userId);

        // 勤怠情報を取得
        $attendances = Attendance::with(['user', 'breaks'])
            ->where('user_id', $user->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });

        $startDate = Carbon::createFromDate($year, $month, 1)
            ->startOfMonth()
            ->format('Y-m-d');
        $endDate = Carbon::createFromDate($year, $month, 1)
            ->endOfMonth()
            ->format('Y-m-d');

        // 指定月の全日付（1日〜末日）の期間オブジェクトを作成
        $period = CarbonPeriod::create($startDate, $endDate);

        $fileName = "attendance_{$user->name}_{$year}{$month}.csv";

        return response()->streamDownload(function () use ($attendances, $period) {

            $stream = fopen('php://output', 'w');

            // BOM（Excelでの文字化け対策）
            fwrite($stream, "\xEF\xBB\xBF");

            // ヘッダー
            fputcsv($stream, [
                '日付',
                '出勤時刻',
                '退勤時刻',
                '休憩時間',
                '合計時間'
            ]);

            // 日付コレクションに対して map 処理
            $attendanceRecords = collect($period)->map(function ($date) use ($attendances, $stream) {
                $dateString = $date->format('Y-m-d');

                if ($attendance = $attendances->get($dateString)) {
                    fputcsv($stream, [
                        $attendance->date,
                        $attendance->clock_in,
                        $attendance->clock_out,
                        $attendance->total_break_time,
                        $attendance->total_time,
                    ]);
                } else {
                    // 該当日のデータが無ければ空配列を返す
                    fputcsv($stream, [
                        $dateString,
                        null,
                        null,
                        null,
                        null,
                    ]);
                }
            });

            fclose($stream);

        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
