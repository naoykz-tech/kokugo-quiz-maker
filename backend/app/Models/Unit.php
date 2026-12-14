<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 単元（本文・標準問題・新出漢字をまとめる単位）。
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property int $grade
 * @property string|null $textbook
 * @property string|null $body_text
 */
#[Fillable(['title', 'grade', 'textbook', 'body_text'])]
final class Unit extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<UnitFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(UnitFile::class);
    }

    /** @return HasMany<KanjiItem, $this> */
    public function kanjiItems(): HasMany
    {
        return $this->hasMany(KanjiItem::class);
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['grade' => 'integer'];
    }
}
