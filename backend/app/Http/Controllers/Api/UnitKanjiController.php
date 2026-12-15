<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KanjiListRequest;
use App\Http\Resources\KanjiItemResource;
use App\Models\Unit;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UnitKanjiController extends Controller
{
    /**
     * 単元の新出漢字を、送られてきた一覧でまるごと置き換える。
     */
    public function update(KanjiListRequest $request, Unit $unit): AnonymousResourceCollection
    {
        Gate::authorize('update', $unit);

        $items = collect($request->items())
            ->unique(fn (array $item): string => $item['kanji'] . '|' . $item['reading'])
            ->values();

        DB::transaction(function () use ($unit, $items): void {
            $unit->kanjiItems()->delete();
            $unit->kanjiItems()->createMany($items->all());
        });

        return KanjiItemResource::collection($unit->kanjiItems()->get());
    }
}
