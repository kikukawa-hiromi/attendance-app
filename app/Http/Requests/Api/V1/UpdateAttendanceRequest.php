<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * リクエストの認可
     *
     * @return bool 認可フラグ
     */
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');

        return $this->user()?->can('update', $attendance) ?? false;
    }

    /**
     * バリデーションルール
     *
     * @return array ルール定義
     */
    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('attendances', 'date')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('attendance')->id),
            ],
            'clock_in' => ['required', 'date_format:H:i:s'],
            'clock_out' => ['nullable', 'date_format:H:i:s', 'after:clock_in'],
            'comment' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * バリデーションメッセージ
     *
     * @return array メッセージ定義
     */
    public function messages(): array
    {
        return [
            'date.required' => '勤怠日は必須です',
            'date.date_format' => '勤怠日は YYYY-MM-DD 形式で指定してください',
            'date.unique' => 'この日付の勤怠は既に登録されています',
            'clock_in.required' => '出勤時刻は必須です',
            'clock_in.date_format' => '出勤時刻は HH:MM:SS 形式で指定してください',
            'clock_out.date_format' => '退勤時刻は HH:MM:SS 形式で指定してください',
            'clock_out.after' => '退勤時刻は出勤時刻より後の時刻を指定してください',
            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }
}
