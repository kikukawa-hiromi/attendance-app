<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * リクエストの認可
     * @return bool 認可フラグ
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルール
     * @return array ルール定義
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => 'required|date_format:H:i,G:i',
            'new_clock_out' => 'required|date_format:H:i,G:i|after:new_clock_in',
            'comment' => 'required|string|max:255',
            'new_break_in' => 'nullable|array',
            'new_break_in.*' => 'nullable|required_with:new_break_out.*|date_format:H:i,G:i|after:new_clock_in',
            'new_break_out' => 'nullable|array',
            'new_break_out.*' => 'nullable|required_with:new_break_in.*|date_format:H:i,G:i|after:new_break_in.*|before:new_clock_out',
        ];
    }

    /**
     * バリデーションメッセージ
     * @return array メッセージ定義
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => '出勤時間を入力してください',
            'new_clock_in.date_format' => '出勤時間は時間形式で入力してください',
            'new_clock_out.required' => '退勤時間を入力してください',
            'new_clock_out.date_format' => '退勤時間は時間形式で入力してください',
            'new_clock_out.after' => '出勤時間もしくは退勤時間が不適切な値です',
            'new_break_in.*.required_with' => '休憩開始時間を入力してください',
            'new_break_in.*.date_format' => '休憩開始時間は時間形式で入力してください',
            'new_break_in.*.after' => '休憩時間が不適切な値です',
            'new_break_in.*.before' => '休憩時間が不適切な値です',
            'new_break_out.*.required_with' => '休憩終了時間を入力してください',
            'new_break_out.*.date_format' => '休憩終了時間は時間形式で入力してください',
            'new_break_out.*.after' => '休憩時間もしくは退勤時間が不適切な値です',
            'new_break_out.*.before' => '休憩時間もしくは退勤時間が不適切な値です',
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }
}