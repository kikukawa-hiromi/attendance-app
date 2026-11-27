<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateAttendanceRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RequestUpdateAttendanceTest extends TestCase
{
    /**
     * バリデーション実行ヘルパー
     */
    private function validate(array $data)
    {
        $request = new UpdateAttendanceRequest();

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    /**
     * 正常系：正しい入力データの場合に通過すること
     */
    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '電車の遅延のため修正申請',
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['13:00'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->passes());
    }

    /**
     * 正常系：休憩が空の場合にテストを通過すること
     */
    public function test_validation_passes_when_only_comment_is_provided()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '備考のみ登録',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->passes());
    }

    /**
     * 異常系：備考が未入力の場合にエラーになること
     */
    public function test_validation_fails_when_comment_is_missing()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '',
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '備考を記入してください',
            $validator->errors()->first('comment')
        );
    }

    /**
     * 異常系：備考が255文字超過入力の場合にエラーになること
     */
    public function test_validation_fails_when_comment_exceeds_max_length()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => str_repeat('あ', 256),
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '備考は255文字以内で入力してください',
            $validator->errors()->first('comment')
        );
    }

    /**
     * 異常系：退勤時間が未入力の場合にエラーになること
     */
    public function test_validation_fails_when_clock_out_is_missing()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => null,
            'comment'       => '修正理由',
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '退勤時間を入力してください',
            $validator->errors()->first('new_clock_out')
        );
    }

    /**
     * 異常系：出勤時間が未入力の場合にエラーになること
     */
    public function test_validation_fails_when_clock_in_is_missing()
    {
        $data = [
            'new_clock_in'  => null,
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '出勤時間を入力してください',
            $validator->errors()->first('new_clock_in')
        );
    }

    /**
     * 異常系：退勤時刻が出勤時刻より前の時刻の場合にエラーになること
     */
    public function test_validation_fails_when_clock_out_is_before_clock_in()
    {
        $data = [
            'new_clock_in'  => '18:00',
            'new_clock_out' => '09:00',
            'comment'       => '修正理由',
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '出勤時間が不適切な値です',
            $validator->errors()->first('new_clock_out')
        );
    }

    /**
     * 異常系：休憩開始のみ入力し、対応する休憩終了が未入力の場合にエラーになること
     */
    public function test_validation_fails_when_break_in_is_present_without_break_out()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => ['12:00'],
            'new_break_out' => [null],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩終了時間を入力してください',
            $validator->errors()->first('new_break_out.0')
        );
    }

    /**
     * 異常系：休憩終了のみ入力し、対応する休憩開始が未入力の場合にエラーになること
     */
    public function test_validation_fails_when_break_out_is_present_without_break_in()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => [null],
            'new_break_out' => ['13:00'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩開始時間を入力してください',
            $validator->errors()->first('new_break_in.0')
        );
    }

    /**
     * 異常系：休憩開始時間が退勤時間より後の時刻の場合にエラーになること
     */
    public function test_validation_fails_when_break_in_is_after_clock_out()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => ['19:00'],
            'new_break_out' => ['19:30'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩時間が不適切な値です',
            $validator->errors()->first('new_break_in.0')
        );
    }

    /**
     * 異常系：休憩終了時間が退勤時間より後の時刻の場合にエラーになること
     */
    public function test_validation_fails_when_break_out_is_after_clock_out()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => ['17:00'],
            'new_break_out' => ['18:30'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩時間もしくは退勤時間が不適切な値です',
            $validator->errors()->first('new_break_out.0')
        );
    }

    /**
     * 異常系：出勤時間が時刻形式入力以外の場合にエラーになること
     */
    public function test_validation_fails_when_clock_in_format_is_invalid()
    {
        $data = [
            'new_clock_in'  => '0900',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '出勤時間は時間形式で入力してください',
            $validator->errors()->first('new_clock_in')
        );
    }

    /**
     * 異常系：退勤時間が時刻形式入力以外の場合にエラーになること
     */
    public function test_validation_fails_when_clock_out_format_is_invalid()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '1800',
            'comment'       => '修正理由',
            'new_break_in'  => [],
            'new_break_out' => [],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '退勤時間は時間形式で入力してください',
            $validator->errors()->first('new_clock_out')
        );
    }

    /**
     * 異常系：休憩開始時間が時刻形式入力以外の場合にエラーになること
     */
    public function test_validation_fails_when_break_in_format_is_invalid()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => ['1200'],
            'new_break_out' => ['13:00'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩開始時間は時間形式で入力してください',
            $validator->errors()->first('new_break_in.0')
        );
    }

    /**
     * 異常系：休憩終了時間が時刻形式入力以外の場合にエラーになること
     */
    public function test_validation_fails_when_break_out_format_is_invalid()
    {
        $data = [
            'new_clock_in'  => '09:00',
            'new_clock_out' => '18:00',
            'comment'       => '修正理由',
            'new_break_in'  => ['12:00'],
            'new_break_out' => ['1300'],
        ];

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            '休憩終了時間は時間形式で入力してください',
            $validator->errors()->first('new_break_out.0')
        );
    }
}
