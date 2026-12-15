<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\UnitFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UnitFile
 */
final class UnitFileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'original_name' => $this->original_name,
            'size' => $this->size,
        ];
    }
}
