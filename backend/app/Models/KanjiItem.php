<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 新出漢字（漢字問題はこのリストの中からだけ出題する）。
 *
 * @property int $id
 * @property int $unit_id
 * @property string $kanji
 * @property string $reading
 */
#[Fillable(['kanji', 'reading'])]
final class KanjiItem extends Model
{
    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
