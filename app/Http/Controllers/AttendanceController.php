<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Application;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * 勤怠登録を表示
     */
    public function index(Request $request)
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

        $formattedDate = now()->isoFormat('YYYY年MM月DD日(ddd)');
        $formattedTime = now()->format('H:i');

        return view('user.attendance-register', compact('user','formattedDate','formattedTime'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * 出勤、休憩、退勤　登録
     */
    public function store(Request $request)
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
     */
    public function list(Request $request)
    {
        // ログインユーザーを取得
        $user = $request->user();

        // 指定がない場合は、今日
        $dateInput = $request->query('date');
        $currentDate = $dateInput ? Carbon::parse($dateInput) : now();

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

        // 月の初日（1日）から末日までの日付ループを作成
        $startOfMonth = $currentDate->copy()->startOfMonth();
        $endOfMonth   = $currentDate->copy()->endOfMonth();

        $formattedAttendanceRecords = collect();

        // 1日〜末日まで1日ずつ増やしながら処理
        for ($date = $startOfMonth->copy(); $date->lte($endOfMonth); $date->addDay()) {
            $dateString = $date->format('Y-m-d');

            if ($existingAttendances->has($dateString)) {
                // DBにレコードが存在する場合：そのモデルデータをセット
                $formattedAttendanceRecord = $existingAttendances->get($dateString);
                $formattedAttendanceRecord->clock_in = $formattedAttendanceRecord->clock_in ? Carbon::parse($formattedAttendanceRecord->clock_in)->format('H:i') : null;
                $formattedAttendanceRecord->clock_out = $formattedAttendanceRecord->clock_out ? Carbon::parse($formattedAttendanceRecord->clock_out)->format('H:i') : null;
                $formattedAttendanceRecords->push($formattedAttendanceRecord);
            } else {
                // DBにレコードが存在しない場合：未登録日用の空データをセット
                $formattedAttendanceRecords->push([
                    'id'               => $dateString,
                    'date'             => $dateString,
                    'clock_in'         => null,
                    'clock_out'        => null,
                    'total_break_time' => null,
                    'total_time'       => null,
                    'status'           => null,
                ]);
            }
        }

        return view('user.user-attendance-list', [
            'date'                       => $currentDate,
            'previousMonth'              => $previousMonth,
            'nextMonth'                  => $nextMonth,
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
        ]);
    }

    /**
     * 勤怠詳細画面を表示
     */
    public function show(Request $request, $attendance)
    {
        // 登録ユーザーを取得
        $user = $request->user();

        // 手動でデータベースを検索
        $data = Attendance::with(['breaks'])->find($attendance);

        if ($data) {
            // 勤怠情報が存在する場合、勤怠の日付を取得
            $targetDate = Carbon::parse($data->date);

            // 申請情報を直接検索
            $application = Application::where('user_id', $user->id)
                ->whereDate('date', $targetDate)
                ->where('approval_status', 'pending')
                ->first();

            $data->year = $targetDate->format('Y年');
            $data->date = $targetDate->format('m月d日');
            $data->clock_in = $data->clock_in ? Carbon::parse($data->clock_in)->format('H:i') : null;
            $data->clock_out = $data->clock_out ? Carbon::parse($data->clock_out)->format('H:i') : null;

            // 休憩データを取得
            $data->breaks->transform(function ($break) {
                $break->break_in  = $break->break_in ? Carbon::parse($break->break_in)->format('H:i') : null;
                $break->break_out = $break->break_out ? Carbon::parse($break->break_out)->format('H:i') : null;
                return $break;
            });

            // 手動で検索した申請情報を動的にセット
            $data->application = $application;

        } else {
            // DBにデータが存在しない場合：表示用のダミーオブジェクトを作成
            $parsedDate = Carbon::parse($attendance);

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
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * 申請修正の登録
     */
    public function update(UpdateAttendanceRequest $request, $attendance)
    {
        $validated = $request->validated();

        // 登録ユーザーを取得
        $user = $request->user();

        // 手動でデータベースを検索
        $data = Attendance::with(['breaks'])->find($attendance);

        // 勤怠情報が存在する場合：勤怠の日付を取得
        // 勤怠情報が存在しない場合：表示用のダミーオブジェクトを作成
        $targetDate = Carbon::parse($data ? $data->date : $attendance);

        DB::transaction(function () use ($request, $user, $validated, $targetDate) {
            // 新規申請登録
            $application = Application::create([
                'user_id'         => $user->id,
                'date'            => $targetDate,
                'clock_in'        => $validated['new_clock_in'],
                'clock_out'       => $validated['new_clock_out'],
                'comment'         => $validated['comment'],
                'approval_status' => 'pending',
            ]);

            // 申請休憩データを登録
            $newBreakIns = $request->input('new_break_in', []);
            $newBreakOuts = $request->input('new_break_out', []);

            foreach ($newBreakIns as $index => $breakIn) {
                $breakOut = $newBreakOuts[$index] ?? null;

                if ($breakIn && $breakOut) {
                    $application->breaks()->create([
                        'break_in'  => $breakIn,
                        'break_out' => $breakOut,
                    ]);
                }
            }
        });

        //return redirect('/attendance/list');
        return redirect()->back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
