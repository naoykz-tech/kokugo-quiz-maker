<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 新出漢字の一覧を丸ごと受け取る。
 * 例：{"items": [{"kanji": "下人", "reading": "げにん"}, ...]}
 */
final class KanjiListRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:200'],
            'items.*.kanji' => ['required', 'string', 'max:20'],
            'items.*.reading' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return list<array{kanji: string, reading: string}>
     */
    public function items(): array
    {
        /** @var list<array{kanji: string, reading: string}> $items */
        $items = $this->validated('items');

        return $items;
    }
}
