<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
        'date',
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
        return Carbon::parse($value)->format('H:i');
    }

    /**
     * clock_out という別名アクセサ
     */
    public function getClockOutAttribute($value): string
    {
        return Carbon::parse($value)->format('H:i');
    }

    /**
     * 指定したフォーマットで date を取得するヘルパーメソッド
     */
    public function formatDate(string $format = 'Y/m/d'): string
    {
        return $this->date ? Carbon::parse($this->date)->format($format) : '';
    }

    /**
     * approval_status のアクセサ定義
     */
    public function getApprovalStatusAttribute($value): string
    {
        $statusMap = [
            'pending'  => '承認待ち',
            'approved' => '承認済み',
        ];

        return $statusMap[$value] ?? $value ?? '';
    }

    /**
     * application_date という別名アクセサ
     */
    public function getApplicationDateAttribute($value): string
    {
        return Carbon::parse($value)->format('Y/m/d');
    }

    /**
     * この申請情報を所有するユーザーを取得
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この申請情報に属する申請休憩情報を取得
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(ApplicationBreak::class);
    }
}
