<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasFactory;

    /**
     * 複数代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'attendance_id',
        'clock_in',
        'clock_out',
        'approval_status',
        'comment',
    ];

    /**
     * clock_in という別名アクセサ
     */
    public function getClockInAttribute($value): string
    {
        return $value ? Carbon::parse($value)->format('H:i') : '';
    }

    /**
     * clock_out という別名アクセサ
     */
    public function getClockOutAttribute($value): string
    {
        return $value ? Carbon::parse($value)->format('H:i') : '';
    }

    /**
     * approval_status のアクセサ定義
     */
    protected function approvalStatusLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                $statusMap = [
                    'pending'  => '承認待ち',
                    'approved' => '承認済み',
                ];

                return $statusMap[$this->approval_status] ?? '';
            }
        );
    }

    /**
     * この申請情報を所有するユーザーを取得
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この申請情報を所有する勤怠情報を取得
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * この申請情報を所有する勤怠情報を取得
     * 別名用リレーション
     */
    public function attendanceRecord(): BelongsTo
    {
        return $this->attendance(); // 既存の定義をそのまま返す
    }

    /**
     * この申請情報に属する申請休憩情報を取得
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(ApplicationBreak::class);
    }
}
