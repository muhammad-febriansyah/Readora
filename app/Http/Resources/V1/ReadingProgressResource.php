<?php

namespace App\Http\Resources\V1;

use App\Models\ReadingProgress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ReadingProgress
 */
class ReadingProgressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'chapter_id' => $this->summary_chapter_id,
            'audio_second' => $this->last_audio_second,
            'percent' => $this->progress_percent,
            'is_completed' => $this->completed_at !== null,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'last_read_at' => $this->last_read_at->toIso8601String(),
        ];
    }
}
