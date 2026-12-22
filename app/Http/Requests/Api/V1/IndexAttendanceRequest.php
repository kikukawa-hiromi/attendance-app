<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class IndexAttendanceRequest extends FormRequest
{
    /**
     * リクエストの認可
     *
     * @return bool 認可フラグ
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーション前のデータ処理
     */
    protected function prepareForValidation(): void
    {
        // per_page が未指定・空の場合はデフォルト値をセット
        if (! $this->has('per_page')) {
            $this->merge([
                'per_page' => 20,
            ]);
        }
    }

    /**
     * バリデーションルール
     *
     * @return array ルール定義
     */
    public function rules(): array
    {
        return [
            'user_id' => 'nullable|integer',
            'date' => 'nullable|date',
            'month' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}
