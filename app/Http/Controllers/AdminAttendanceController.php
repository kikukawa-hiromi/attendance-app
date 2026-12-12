<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    /**
     * 勤怠一覧を表示
     * @param Request $request HTTPリクエスト
     * @return View 勤怠一覧画面
     */
    public function list(Request $request): View
    {
        // 一般ユーザー情報を取得
        $users = User::where('admin_status', false)->get();

        // 指定がない場合は、今日
        $dateInput = $request->query('date');
        $currentDate = $dateInput ? Carbon::parse($dateInput) : now();

        // 勤怠情報を取得
        $attendanceRecords = Attendance::with('breaks')
            ->where('date', $currentDate->toDateString())
            ->get();

        // 他の変数が変更されないように、独立して前日・翌日を取得
        $previousDay = $currentDate->copy()->subDay();
        $nextDay = $currentDate->copy()->addDay();

        return view('admin.admin-attendance-list', [
            'users'             => $users,
            'date'              => $currentDate,
            'previousDay'       => $previousDay,
            'nextDay'           => $nextDay,
            'attendanceRecords' => $attendanceRecords,
        ]);
    }

    /**
     * 勤怠詳細画面を表示
     * @param string $id 勤怠ID
     * @return View 勤怠詳細画面
     */
    public function show(string $id): View
    {
        // 勤怠情報を取得
        $data = Attendance::with(['breaks', 'user'])->find($id);

        // 勤怠対象ユーザーを取得
        $user = $data->user;

        // 勤怠情報が存在する場合、勤怠の日付を取得
        $targetDate = Carbon::parse($data->date);
        $data->year = $targetDate->format('Y年');
        $data->date = $targetDate->format('m月d日');

        // 申請情報を動的にセット
        $data->application = $data->applications()
            ->where('approval_status', 'pending')
            ->first();

        if ($data->application) {
            // 承認待ちデータがある場合は、編集不可
            return view('user.user-detail', compact('user','data'));
        } else {
            // 休憩情報を配列に変換
            $data->breaks = $data->breaks->map(function ($break) {
                return [
                    'id'        => $break->id,
                    'break_in'  => $break->break_in,
                    'break_out' => $break->break_out,
                ];
            })->toArray();

            return view('admin.admin-detail', [
                'user'             => $user,
                'attendanceRecord' => $data,
            ]);
        }
    }

    /**
     * 申請修正の登録
     * @param UpdateAttendanceRequest $request HTTPリクエスト
     * @param string $id 勤怠ID
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function update(UpdateAttendanceRequest $request, string $id): RedirectResponse
    {
        $validated = $request->validated();

        // 手動でデータベースを検索
        $data = Attendance::with(['user', 'breaks'])->find($id);

        DB::transaction(function () use ($request, $data, $validated) {
            // 勤怠情報更新
            $data->update([
                'clock_in'        => $validated['new_clock_in'],
                'clock_out'       => $validated['new_clock_out'],
                'comment'         => $validated['comment'],
            ]);

            // 勤怠休憩データを削除
            $data->breaks()->delete();

            // 勤怠休憩データを一括登録
            $breaks = collect($validated['new_break_in'])
                ->zip($validated['new_break_out'])
                ->filter(fn ($pair) => !empty($pair[0]) && !empty($pair[1])) // 両方入力されているペアのみ抽出
                ->map(fn ($pair) => [
                    'user_id'        => $data->user->id,
                    'application_id' => $data->id,
                    'break_in'       => $pair[0],
                    'break_out'      => $pair[1],
                ]);

            $data->breaks()->createMany($breaks->all());
        });

        return redirect()->back();
    }
}
