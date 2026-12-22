<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    /**
     * 勤怠一覧を取得
     *
     * @param  IndexAttendanceRequest  $request  検索条件を含むリクエスト
     * @return AnonymousResourceCollection 勤怠情報のリソースコレクション
     */
    public function index(IndexAttendanceRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        // 1ページあたりの表示件数
        // 指定がない場合は、初期値:20を設定
        $perPage = $validated['per_page'] ?? 20;

        $attendance = Attendance::query()
            ->when($validated['user_id'] ?? null, function ($query, $userId) {
                $query->where('user_id', $userId);
            })
            ->when($validated['date'] ?? null, function ($query, $date) {
                $query->where('date', $date);
            })
            ->when($validated['month'] ?? null, function ($query, $month) {
                $query->whereBetween('date', [
                    Carbon::parse($month)->startOfMonth(),
                    Carbon::parse($month)->endOfMonth(),
                ]);
            })
            ->with('user')
            ->latest('date')
            ->paginate($perPage);

        return AttendanceRecordResource::collection($attendance);
    }

    /**
     * 勤怠情報を登録
     *
     * @param  StoreAttendanceRequest  $request  勤怠情報登録リクエスト
     * @return JsonResponse 登録した勤怠情報のJSONレスポンス
     */
    public function store(StoreAttendanceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $attendance = $request->user()->attendances()->create($validated);
        $attendance->load(['user', 'breaks']);

        return (new AttendanceRecordResource($attendance))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 勤怠詳細を取得
     *
     * @param  Attendance  $attendance  取得対象の勤怠情報
     * @return AttendanceRecordResource 勤怠情報詳細のリソース
     */
    public function show(Attendance $attendance): AttendanceRecordResource
    {
        $attendance->load(['user', 'breaks', 'applications.breaks']);

        return new AttendanceRecordResource($attendance);
    }

    /**
     * 勤怠情報を更新
     *
     * @param  UpdateAttendanceRequest  $request  勤怠情報更新リクエスト
     * @param  Attendance  $attendance  更新対象の勤怠情報
     * @return AttendanceRecordResource 更新した勤怠情報のリソース
     */
    public function update(UpdateAttendanceRequest $request, Attendance $attendance): AttendanceRecordResource
    {
        $validated = $request->validated();

        $attendance->update($validated);
        $attendance->load(['user', 'breaks', 'applications.breaks']);

        return new AttendanceRecordResource($attendance);
    }

    /**
     * 勤怠情報を削除
     *
     * @param  Attendance  $attendance  削除対象の勤怠情報
     * @return JsonResponse 削除結果
     */
    public function destroy(Attendance $attendance): JsonResponse
    {
        // 削除権限を確認
        $this->authorize('delete', $attendance);

        $attendance->delete();

        return response()->json(null, 204);
    }
}
