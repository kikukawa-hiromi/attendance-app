<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationBreak extends Model
{
    use HasFactory;

    /**
     * 複数代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'application_id',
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
     * この申請休憩情報を所有する申請情報を取得
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
