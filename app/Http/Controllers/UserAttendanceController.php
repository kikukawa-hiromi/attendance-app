<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserAttendanceController extends Controller
{
    /**
     * 勤怠登録を表示
     * @param Request $request HTTPリクエスト
     * @return View 勤怠登録画面
     */
    public function index(Request $request): View
    {
        // ログインユーザーを取得
        $user = $request->user();

        // 本日分の勤怠情報を取得
        $attendance = $user->attendances()->whereDate('date', today())->first();

        $statusMap = [
            'ClockIn'  => '出勤中',
            'ClockOut' => '退勤済',
            'Break'  => '休憩中',
        ];

        // $user に「本日のステータス」プロパティを動的追加
        // 配列に存在すればその日本語、なければ '勤務外'
        $rawStatus = $attendance?->status;
        $user->attendance_status = $statusMap[$rawStatus] ?? '勤務外';

        $formattedDate = now()->isoFormat('YYYY年M月D日(ddd)');
        $formattedTime = now()->format('G:i');

        return view('user.attendance-register', compact('user','formattedDate','formattedTime'));
    }

    /**
     * 出勤、休憩、退勤　登録
     * @param Request $request HTTPリクエスト
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function store(Request $request): RedirectResponse
    {
        // ログインユーザーを取得
        $user = $request->user();
        // フォームから送信されるアクション
        $action = $request->input('action'); 

        // 本日分の勤怠情報を取得
        $attendance = $user->attendances()->whereDate('date', today())->first();

        if ($action === 'clock_in' && $attendance === null){
            // 新規出勤登録
            $user->attendances()->create([
                'date'     => today(),
                'clock_in' => now()->format('H:i'),
                'status'   => 'ClockIn',
            ]);
        } elseif ($action === 'clock_out' && $attendance?->status === 'ClockIn') {
            // 退勤に更新
            $attendance->update([
                'clock_out' => now()->format('H:i'),
                'status'    => 'ClockOut',
            ]);
        } elseif ($action === 'break_in' && $attendance?->status === 'ClockIn') {
            // 新規休憩登録
            $attendance->breaks()->create([
                'break_in' => now()->format('H:i'),
            ]);
            // 休憩中に更新
            $attendance->update([
                'status'    => 'Break',
            ]);
        } elseif ($action === 'break_out' && $attendance?->status === 'Break') {
            // 終了時刻が未設定（whereNull）の最新の休憩データを取得して更新
            $break = $attendance->breaks()->whereNull('break_out')->latest()->first();

            if ($break) {
                $break->update([
                    'break_out' => now()->format('H:i'),
                ]);
            }

            // 出勤中に更新
            $attendance->update([
                'status'    => 'ClockIn',
            ]);
        }

        return redirect()->back();
    }

    /**
     * 勤怠一覧を表示
     * @param Request $request HTTPリクエスト
     * @return View 勤怠一覧画面
     */
    public function list(Request $request): View
    {
        // ログインユーザーを取得
        $user = $request->user();

        // 指定がない場合は、今日
        $date = Carbon::parse($request->query('date'));
        $currentDate = $date ?? now();

        // 勤怠情報を取得
        $existingAttendances = $user->attendances()
            ->with('breaks')
            ->whereYear('date', $currentDate->year)
            ->whereMonth('date', $currentDate->month)
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });

        // 他の変数が変更されないように、独立して前月・翌月を取得
        $previousMonth = $currentDate->copy()->subMonthNoOverflow();
        $nextMonth = $currentDate->copy()->addMonthNoOverflow();

        // 月の全日付（1日〜末日）の期間オブジェクトを作成
        $period = CarbonPeriod::create(
            $currentDate->copy()->startOfMonth(),
            $currentDate->copy()->endOfMonth()
        );

        // 日付コレクションに対して map 処理
        $formattedAttendanceRecords = collect($period)->map(function ($date) use ($existingAttendances) {
            $dateString = $date->format('Y-m-d');

            if ($attendance = $existingAttendances->get($dateString)) {
                 return $attendance;
            }

            // 該当日のデータが無ければ空配列を返す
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

        return view('user.user-attendance-list', 
            compact('date', 'previousMonth', 'nextMonth', 'formattedAttendanceRecords'));
    }

    /**
     * 勤怠詳細画面を表示
     * @param User $user ログインユーザー
     * @param string $id 勤怠ID or 日付（未登録時）
     * @return View 勤怠詳細画面
     */
    public function show(User $user, string $id): View
    {
        // 勤怠情報を取得
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $id)) {

            $data = Attendance::with('breaks')
                ->where('user_id', $user->id)
                ->whereDate('date', $id)
                ->first();

        } else {

            $data = Attendance::with('breaks')
                ->where('user_id', $user->id)
                ->find($id);
        }

        if ($data) {

            // 勤怠情報が存在する場合、勤怠の日付を取得
            $targetDate = Carbon::parse($data->date);
            $data->year = $targetDate->format('Y年');
            $data->date = $targetDate->format('m月d日');

            // 申請情報を動的にセット
            $data->application = $data->applications()
                ->where('approval_status', 'pending')
                ->first();

        } else {

            // DBにデータが存在しない場合：表示用のダミーオブジェクトを作成
            $parsedDate = Carbon::parse($id);

            $data = [
                'id'          => $parsedDate,
                'user_id'     => $user->id,
                'year'        => $parsedDate->format('Y年'),
                'date'        => $parsedDate->format('m月d日'),
                'clock_in'    => null,
                'clock_out'   => null,
                'comment'     => null,
                'breaks'      => [],
                'application' => null,
            ];
        }

        return view('user.user-detail', compact('user','data'));
    }

    /**
     * 申請修正の登録
     * @param UpdateAttendanceRequest $request HTTPリクエスト
     * @param string $id 勤怠ID or 日付（未登録時）
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function update(UpdateAttendanceRequest $request, string $id): RedirectResponse
    {
        $validated = $request->validated();
     
        // ログインユーザーを取得
        $user = $request->user();

        // 勤怠情報を取得
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $id)) {

            $data = Attendance::with('breaks')
                ->where('user_id', $user->id)
                ->whereDate('date', $id)
                ->first();

        } else {

            $data = Attendance::with('breaks')
                ->where('user_id', $user->id)
                ->find($id);
        }

        // 勤怠情報が存在する場合：勤怠の日付を取得
        // 勤怠情報が存在しない場合：表示用のダミーオブジェクトを作成
        $targetDate = Carbon::parse($data ? $data->date : $id);

        DB::transaction(function () use ($request, $user, $data, $validated, $targetDate) {
            if (!$data){
                // 新規勤怠登録
                $data = Attendance::create([
                    'user_id'         => $user->id,
                    'date'            => $targetDate,
                    'clock_in'        => null,
                    'clock_out'       => null,
                    'comment'         => null,
                    'status'          => null,
                ]);
            }

            // 新規申請登録
            $application = Application::create([
                'user_id'         => $user->id,
                'attendance_id'   => $data->id,
                'clock_in'        => $validated['new_clock_in'],
                'clock_out'       => $validated['new_clock_out'],
                'comment'         => $validated['comment'],
                'approval_status' => 'pending',
            ]);

            // 申請休憩データを一括登録
            $breaks = collect($validated['new_break_in'])
                ->zip($validated['new_break_out'])
                ->filter(fn ($pair) => !empty($pair[0]) && !empty($pair[1])) // 両方入力されているペアのみ抽出
                ->map(fn ($pair) => [
                    'user_id'        => $user->id,
                    'application_id' => $application->id,
                    'break_in'       => $pair[0],
                    'break_out'      => $pair[1],
                ]);

            $application->breaks()->createMany($breaks->all());
        });

        return redirect()->back();
    }
}
