<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnitRequest;
use App\Http\Resources\UnitResource;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class UnitController extends Controller
{
    /**
     * 自分の単元の一覧（新しく更新した順）。
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $units = $user->units()->latest('updated_at')->get();

        return UnitResource::collection($units);
    }

    public function store(UnitRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $unit = $user->units()->create($request->validated());

        return (new UnitResource($unit))->response()->setStatusCode(201);
    }

    public function show(Unit $unit): UnitResource
    {
        Gate::authorize('view', $unit);

        return new UnitResource($unit->load(['kanjiItems', 'files']));
    }

    public function update(UnitRequest $request, Unit $unit): UnitResource
    {
        Gate::authorize('update', $unit);

        $unit->update($request->validated());

        return new UnitResource($unit->load(['kanjiItems', 'files']));
    }

    public function destroy(Unit $unit): Response
    {
        Gate::authorize('delete', $unit);

        $unit->delete();

        return response()->noContent();
    }
}
