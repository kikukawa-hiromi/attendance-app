<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示
     * @return View 申請一覧画面
     */
    public function index(): View
    {
        // 申請情報を取得
        $applications = Application::with('user', 'attendance')
            ->join('users', 'applications.user_id', '=', 'users.id')
            ->select('applications.*')
            ->orderBy('applications.created_at', 'desc')
            ->orderBy('users.name', 'asc')
            ->get()
            ->transform(function ($application) {
                $application->application_date = $application->created_at;
                $application->approval_status = $application->approval_status_label;
                return $application;
            });

        return view('admin.admin-application-list', compact('applications'));
    }

    /**
     * 申請詳細画面を表示
     * @param Request $request HTTPリクエスト
     * @param string $id 申請情報ID
     * @return View 申請詳細画面
     */
    public function show(Request $request, string $id): View
    {
        // 登録ユーザーを取得
        $application = Application::with(['user', 'breaks'])->findOrFail($id);
        $application->new_date = Carbon::parse($application->attendance->date);
        $application->new_clock_in = $application->clock_in;
        $application->new_clock_out = $application->clock_out;
        $application->approval_status = $application->approval_status_label;
        $application->proposalBreaks = $application->breaks;

        $user = $application->user;

        return view('admin.admin-application-detail', compact('user','application'));
    }

    /**
     * 申請承認の登録
     * @param Request $request HTTPリクエスト
     * @param string $id 申請情報ID
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        // 申請情報取得
        $application = Application::with(['user', 'attendance', 'breaks'])->findOrFail($id);

        DB::transaction(function () use ($request, $application) {
            // 勤怠情報更新
            $application->attendance->update([
                'clock_in'        => $application->clock_in,
                'clock_out'       => $application->clock_out,
                'comment'         => $application->comment,
            ]);

            // 勤怠休憩データを削除
            $application->attendance->breaks()->delete();

            // 勤怠休憩データを一括登録
            $newBreakIns = $request->input('new_break_in', []);
            $newBreakOuts = $request->input('new_break_out', []);
            $breaks = collect($newBreakIns)
                ->zip($newBreakOuts)
                ->filter(fn ($pair) => !empty($pair[0]) && !empty($pair[1])) // 両方入力されているペアのみ抽出
                ->map(fn ($pair) => [
                    'user_id'        => $application->user->id,
                    'application_id' => $application->id,
                    'break_in'       => $pair[0],
                    'break_out'      => $pair[1],
                ]);

            $application->attendance->breaks()->createMany($breaks->all());

            // ステータスを「承認」に更新
            $application->approval_status = 'approved';
            $application->save();
        });

        return redirect('/stamp_correction_request/list');
    }
}
