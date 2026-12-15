<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Unit
 */
final class UnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'grade' => $this->grade,
            'textbook' => $this->textbook,
            'body_text' => $this->body_text,
            'kanji_items' => KanjiItemResource::collection($this->whenLoaded('kanjiItems')),
            'files' => UnitFileResource::collection($this->whenLoaded('files')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
