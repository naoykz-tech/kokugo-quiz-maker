<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 形式ごとの出題設定（例：漢字の書き 5問 × 2点）。
 *
 * @property int $id
 * @property int $quiz_id
 * @property QuestionType $question_type
 * @property int $question_count
 * @property int $points_per_question
 * @property array<string, mixed>|null $options
 * @property int $position
 */
#[Fillable(['question_type', 'question_count', 'points_per_question', 'options', 'position'])]
final class QuizSection extends Model
{
    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'question_count' => 'integer',
            'points_per_question' => 'integer',
            'options' => 'array',
            'position' => 'integer',
        ];
    }
}
