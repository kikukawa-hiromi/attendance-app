<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceBreak extends Model
{
    use HasFactory;

    /**
     * 複数代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'attendance_id',
        'break_in',
        'break_out',
    ];

    /**
     * break_in という別名アクセサ
     */
    public function getBreakInAttribute($value): string
    {
        return $value ? Carbon::parse($value)->format('H:i') : '';
    }

    /**
     * break_out という別名アクセサ
     */
    public function getBreakOutAttribute($value): string
    {
        return $value ? Carbon::parse($value)->format('H:i') : '';
    }

    /**
     * この休憩情報を所有する勤怠情報を取得
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
