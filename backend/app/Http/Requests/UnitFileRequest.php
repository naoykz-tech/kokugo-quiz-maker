<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UnitFileKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 本文PDF・標準問題PDFのアップロード。
 */
final class UnitFileRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(UnitFileKind::class)],
            // 20MB まで（max の単位はキロバイト）
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kind' => '種別',
            'file' => 'ファイル',
        ];
    }
}
