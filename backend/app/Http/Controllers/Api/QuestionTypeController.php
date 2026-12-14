<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * 出題できる問題形式の一覧を返す。
 */
final class QuestionTypeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $types = array_map(
            static fn (QuestionType $type): array => [
                'key' => $type->value,
                'label' => $type->label(),
                'description' => $type->description(),
            ],
            QuestionType::cases(),
        );

        return response()->json(['data' => $types]);
    }
}
