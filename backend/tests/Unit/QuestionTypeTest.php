<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\QuestionType;
use PHPUnit\Framework\TestCase;

final class QuestionTypeTest extends TestCase
{
    public function test_every_type_has_label_and_description(): void
    {
        $this->assertCount(7, QuestionType::cases());

        foreach (QuestionType::cases() as $type) {
            $this->assertNotSame('', $type->label());
            $this->assertNotSame('', $type->description());
        }
    }
}
