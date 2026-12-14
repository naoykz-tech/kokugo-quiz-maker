<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Enums\AiRequestStatus;
use App\Enums\QuestionType;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class QuizStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_can_be_built_from_a_unit_with_sections_and_questions(): void
    {
        $user = User::factory()->create();

        /** @var Unit $unit */
        $unit = $user->units()->create([
            'title' => '羅生門',
            'grade' => 1,
            'textbook' => '言語文化',
        ]);
        $unit->kanjiItems()->create(['kanji' => '下人', 'reading' => 'げにん']);

        $quiz = new Quiz(['title' => '羅生門 小テスト①', 'unit_id' => $unit->id]);
        $quiz->user()->associate($user);
        $quiz->save();

        $kanji = $quiz->sections()->create([
            'question_type' => QuestionType::KanjiReading,
            'question_count' => 5,
            'points_per_question' => 2,
            'position' => 1,
        ]);
        $quiz->sections()->create([
            'question_type' => QuestionType::ComprehensionWritten,
            'question_count' => 2,
            'points_per_question' => 10,
            'options' => ['max_chars' => 60],
            'position' => 2,
        ]);
        $kanji->questions()->create([
            'position' => 1,
            'prompt' => '傍線部「下人」の読みを答えよ。',
            'answer' => 'げにん',
        ]);
        $request = $quiz->aiRequests()->create(['prompt' => '指示文']);

        $quiz->refresh();

        $this->assertSame(30, $quiz->calculateTotalPoints());
        $this->assertSame(QuestionType::KanjiReading, $quiz->sections->first()?->question_type);
        $this->assertSame(['max_chars' => 60], $quiz->sections->last()?->options);
        $this->assertSame(1, $kanji->questions()->count());
        $this->assertSame(AiRequestStatus::Pending, $request->refresh()->status);
    }
}
