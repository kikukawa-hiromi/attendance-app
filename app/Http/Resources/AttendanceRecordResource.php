<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    /**
     * 勤怠情報　リソース
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'date' => $this->date,
            'clock_in' => $this->getRawOriginal('clock_in'),
            'clock_out' => $this->getRawOriginal('clock_out'),
            'total_time' => $this->total_time,
            'total_break_time' => $this->total_break_time,
            'comment' => $this->comment,
            'breaks' => $this->when(
                $request->routeIs('attendance-records.show'),
                fn () => AttendanceBreakResource::collection(
                    $this->whenLoaded('breaks')
                )
            ),
            'applications' => ApplicationResource::collection($this->whenLoaded('applications')),
        ];
    }
}
