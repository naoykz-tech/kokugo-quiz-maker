<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UnitFileKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $unit_id
 * @property UnitFileKind $kind
 * @property string $original_name
 * @property string $path
 * @property int $size
 */
#[Fillable(['kind', 'original_name', 'path', 'size'])]
final class UnitFile extends Model
{
    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => UnitFileKind::class,
            'size' => 'integer',
        ];
    }
}
