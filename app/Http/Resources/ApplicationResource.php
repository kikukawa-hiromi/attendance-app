<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * 申請　リソース
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clock_in' => $this->getRawOriginal('clock_in'),
            'clock_out' => $this->getRawOriginal('clock_out'),
            'comment' => $this->comment,
            'breaks' => ApplicationBreakResource::collection($this->whenLoaded('breaks')),
        ];
    }
}
