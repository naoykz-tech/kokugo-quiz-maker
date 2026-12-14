<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Claude のチャットへの依頼の記録（手動モード）。
 *
 * @property int $id
 * @property int $quiz_id
 * @property int|null $quiz_section_id
 * @property string $prompt
 * @property string|null $response_json
 * @property AiRequestStatus $status
 * @property string|null $error_message
 */
#[Fillable(['quiz_section_id', 'prompt', 'response_json', 'status', 'error_message'])]
final class AiRequest extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<QuizSection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(QuizSection::class, 'quiz_section_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => AiRequestStatus::class];
    }
}
