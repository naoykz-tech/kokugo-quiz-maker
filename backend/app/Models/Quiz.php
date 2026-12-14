<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 小テスト。形式ごとの出題設定（QuizSection）を持つ。
 *
 * @property int $id
 * @property int $user_id
 * @property int $unit_id
 * @property string $title
 * @property int $total_points
 */
#[Fillable(['unit_id', 'title', 'total_points'])]
final class Quiz extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasMany<QuizSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(QuizSection::class)->orderBy('position');
    }

    /** @return HasMany<AiRequest, $this> */
    public function aiRequests(): HasMany
    {
        return $this->hasMany(AiRequest::class);
    }

    /**
     * 形式ごとの「問題数 × 配点」を合計した点数。
     */
    public function calculateTotalPoints(): int
    {
        return (int) $this->sections->sum(
            static fn (QuizSection $section): int => $section->question_count * $section->points_per_question,
        );
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['total_points' => 'integer'];
    }
}
