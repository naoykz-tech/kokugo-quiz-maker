<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * 問題形式（要件定義書「問題形式」の7形式）。
 * 形式を追加するときは、ここに case を足し、label と description を書く。
 */
enum QuestionType: string
{
    case KanjiReading = 'kanji_reading';
    case KanjiWriting = 'kanji_writing';
    case Yojijukugo = 'yojijukugo';
    case ComprehensionChoice = 'comprehension_choice';
    case ComprehensionWritten = 'comprehension_written';
    case SentenceInsertion = 'sentence_insertion';
    case FillInBlank = 'fill_in_blank';

    public function label(): string
    {
        return match ($this) {
            self::KanjiReading => '漢字の読み',
            self::KanjiWriting => '漢字の書き',
            self::Yojijukugo => '四字熟語',
            self::ComprehensionChoice => '内容理解（選択）',
            self::ComprehensionWritten => '内容理解（記述）',
            self::SentenceInsertion => '脱文補充',
            self::FillInBlank => '空欄補充',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::KanjiReading => '本文中の傍線部の漢字の読みを答える',
            self::KanjiWriting => '傍線部のカタカナを漢字に直す',
            self::Yojijukugo => '意味から熟語を答える、空欄の一字を補う、意味を選ぶ',
            self::ComprehensionChoice => '本文の内容に合うものを選ぶ',
            self::ComprehensionWritten => '理由や心情などを字数内で説明する',
            self::SentenceInsertion => '抜き出した一文が入る位置を選ぶ',
            self::FillInBlank => '本文の空欄に入る語句を答える',
        };
    }
}
