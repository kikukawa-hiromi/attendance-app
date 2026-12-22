<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    /**
     * 複数代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'status',
        'comment',
    ];

    /**
     * 計算列を登録
     */
    protected $appends = [
        'total_break_time',
        'total_time',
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
     * この勤怠情報を所有するユーザーを取得
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この勤怠情報に属する休憩情報を取得
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    /**
     * この勤怠情報に属する申請情報を取得
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * 計算列：合計休憩時間（total_break_time）
     */
    protected function totalBreakTime(): Attribute
    {
        return Attribute::make(
            get: function () {
                // 紐づく休憩レコードから合計分数を算出
                $totalMinutes = $this->breaks->sum(function ($break) {
                    if ($break->break_in && $break->break_out) {
                        return Carbon::parse($break->break_in)->diffInMinutes(Carbon::parse($break->break_out));
                    }

                    return 0;
                });

                if ($totalMinutes === 0) {
                    return null;
                }

                // 「HH:MM」フォーマットに変換
                $hours = floor($totalMinutes / 60);
                $minutes = $totalMinutes % 60;

                return sprintf('%02d:%02d', $hours, $minutes);
            }
        );
    }

    /**
     * 計算列：実労働時間の「HH:MM」フォーマットに変換
     */
    protected function totalTime(): Attribute
    {
        return Attribute::make(
            get: function () {
                $actualMinutes = $this->totalTimeMinutes;
                if ($actualMinutes == 0) {
                    return null;
                }

                // 「HH:MM」フォーマットに変換
                $hours = floor($actualMinutes / 60);
                $minutes = $actualMinutes % 60;

                return sprintf('%02d:%02d', $hours, $minutes);
            }
        );
    }

    /**
     * 計算列：実労働時間（total_time = 拘束時間 - 休憩時間）
     */
    protected function totalTimeMinutes(): Attribute
    {
        return Attribute::make(
            get: function () {
                // 出勤または退勤が未入力の場合は null
                if (! $this->clock_in || ! $this->clock_out) {
                    return null;
                }

                // 拘束時間（出勤〜退勤の合計分数）
                $workMinutes = Carbon::parse($this->clock_in)->diffInMinutes(Carbon::parse($this->clock_out));

                // 休憩時間の合計分数
                $breakMinutes = $this->breaks->sum(function ($break) {
                    if ($break->break_in && $break->break_out) {
                        return Carbon::parse($break->break_in)->diffInMinutes(Carbon::parse($break->break_out));
                    }

                    return 0;
                });

                // 実労働分数（マイナスにならないよう max() を使用）
                return max(0, $workMinutes - $breakMinutes);
            }
        );
    }
}
