<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class AdminStaffController extends Controller
{
    /**
     * スタッフ一覧を表示
     */
    public function index()
    {
        // 一般ユーザー情報を取得
        $users = User::where('admin_status', false)
            ->orderBy('name', 'asc')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * スタッフ別勤怠一覧を表示
     */
    public function list(Request $request, $id)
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
                'id'               => $dateString,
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
}
