<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 単元の登録・更新で受け取る値のチェック。
 */
final class UnitRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'grade' => ['required', 'integer', 'between:1,6'],
            'textbook' => ['nullable', 'string', 'max:255'],
            'body_text' => ['nullable', 'string', 'max:50000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => '単元名',
            'grade' => '学年',
            'textbook' => '教材名',
            'body_text' => '本文',
        ];
    }
}
