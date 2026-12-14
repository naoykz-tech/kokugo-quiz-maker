<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * 単元に登録する資料ファイルの種別。
 */
enum UnitFileKind: string
{
    case BodyPdf = 'body_pdf';
    case StandardQuestions = 'standard_questions';
}
