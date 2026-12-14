<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\QuestionType;
use Tests\TestCase;

final class QuestionTypeApiTest extends TestCase
{
    public function test_health_check_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_question_types_are_listed_with_labels(): void
    {
        $response = $this->getJson('/api/question-types');

        $response->assertOk()
            ->assertJsonCount(count(QuestionType::cases()), 'data')
            ->assertJsonPath('data.0.key', 'kanji_reading')
            ->assertJsonPath('data.0.label', '漢字の読み')
            ->assertJsonStructure(['data' => [['key', 'label', 'description']]]);
    }
}
