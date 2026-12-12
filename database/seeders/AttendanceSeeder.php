<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceBreak;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AttendanceSeeder extends Seeder
{
    /**
     * 勤怠の初期データ作成
     */
    public function run(): void
    {
        DB::transaction(function () {
            $users = DB::table('users')->where('admin_status', false)->get();

            // 過去5か月分（当月を除く）
            $currentMonth = Carbon::now()->startOfMonth();

            $pastMonths = [];

            for ($i = 5; $i >= 1; $i--) {
                $month = $currentMonth->copy()->subMonths($i);

                // 各月の最初の15平日
                $dates = $this->getWeekdays($month, 15);

                foreach ($dates as $date) {
                    $pastMonths[] = [
                        'date' => $date,
                        'pattern' => 'normal',
                    ];
                }
            }

            // 当月分：最初の17平日
            $currentDates = $this->getWeekdays($currentMonth, 17);

            // 指定された17日分の勤務パターン
            $patterns = array_merge(
                array_fill(0, 10, 'normal'),
                array_fill(0, 3, 'overtime'),
                array_fill(0, 2, 'late'),
                array_fill(0, 1, 'early_leave'),
                array_fill(0, 1, 'long_work')
            );

            // 日付に対する勤務パターンをランダムに割り当て
            shuffle($patterns);

            $currentRecords = [];

            foreach ($currentDates as $index => $date) {
                $currentRecords[] = [
                    'date' => $date,
                    'pattern' => $patterns[$index],
                ];
            }

            $allRecords = array_merge($pastMonths, $currentRecords);

            foreach ($users as $user) {
                foreach ($allRecords as $record) {
                    $this->createAttendance(
                        $user->id,
                        $record['date'],
                        $record['pattern']
                    );
                }
            }
        });
    }

    /**
     * 指定日から平日を指定件数取得
     * @param Carbon $startDate 指定日
     * @param int $count 指定件数
     * @return array 指定件数分の平日
     */
    private function getWeekdays(Carbon $startDate, int $count): array
    {
        $dates = [];
        $date = $startDate->copy();

        while (count($dates) < $count) {
            // 土日を除外
            if (!$date->isWeekend()) {
                $dates[] = $date->toDateString();
            }

            $date->addDay();
        }

        return $dates;
    }

    /**
     * 勤怠・休憩データを登録
     * @param int $userId ユーザーID
     * @param string $date 日付
     * @param string $pattern 勤務パターン
     */
    private function createAttendance(int $userId, string $date, string $pattern): void
    {
        // 勤務パターン
        $workPatterns = [
            'normal' => [
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ],
            'overtime' => [
                'clock_in' => '09:00:00',
                'clock_out' => '20:00:00',
            ],
            'late' => [
                'clock_in' => '09:30:00',
                'clock_out' => '18:00:00',
            ],
            'early_leave' => [
                'clock_in' => '09:00:00',
                'clock_out' => '17:00:00',
            ],
            'long_work' => [
                'clock_in' => '08:00:00',
                'clock_out' => '21:00:00',
            ],
        ];

        $work = $workPatterns[$pattern];

        // 勤怠データを登録または更新
        $attendanceId = DB::table('attendances')
            ->where('user_id', $userId)
            ->where('date', $date)
            ->value('id');

        $attendanceData = [
            'user_id' => $userId,
            'date' => $date,
            'clock_in' => $work['clock_in'],
            'clock_out' => $work['clock_out'],
            'updated_at' => now(),
        ];

        if ($attendanceId) {
            DB::table('attendances')
                ->where('id', $attendanceId)
                ->update($attendanceData);
        } else {
            $attendanceData['created_at'] = now();

            $attendanceId = DB::table('attendances')
                ->insertGetId($attendanceData);
        }

        // 既存の休憩データを削除して再登録
        DB::table('attendance_breaks')
            ->where('attendance_id', $attendanceId)
            ->delete();

        // 全ユーザーに昼休憩を登録（12:00～13:00で固定）
        DB::table('attendance_breaks')->insert([
            'attendance_id' => $attendanceId,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
