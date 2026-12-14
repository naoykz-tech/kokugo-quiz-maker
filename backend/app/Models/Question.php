<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $quiz_section_id
 * @property int $position
 * @property string $prompt
 * @property list<string>|null $choices
 * @property string $answer
 * @property string|null $explanation
 * @property string|null $source_excerpt
 */
#[Fillable(['position', 'prompt', 'choices', 'answer', 'explanation', 'source_excerpt'])]
final class Question extends Model
{
    /** @return BelongsTo<QuizSection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(QuizSection::class, 'quiz_section_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'choices' => 'array',
        ];
    }
}
