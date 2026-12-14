<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * AI（Claude のチャット）への依頼の状態。手動モードのため、
 * 指示文を作った時点で pending、JSON を取り込めたら imported になる。
 */
enum AiRequestStatus: string
{
    case Pending = 'pending';
    case Imported = 'imported';
    case Failed = 'failed';
}
