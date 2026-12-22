<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationBreakResource extends JsonResource
{
    /**
     * 申請休憩　リソース
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'break_in' => $this->getRawOriginal('break_in'),
            'break_out' => $this->getRawOriginal('break_out'),
            'breaks' => ApplicationBreakResource::collection($this->whenLoaded('breaks')),
        ];
    }
}
