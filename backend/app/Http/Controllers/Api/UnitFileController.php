<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\UnitFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\UnitFileRequest;
use App\Http\Resources\UnitFileResource;
use App\Models\Unit;
use App\Models\UnitFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class UnitFileController extends Controller
{
    /**
     * PDF を非公開の保存場所（storage/app/private）に保存する。
     */
    public function store(UnitFileRequest $request, Unit $unit): JsonResponse
    {
        Gate::authorize('update', $unit);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $path = $file->store("units/{$unit->id}", 'local');

        $unitFile = $unit->files()->create([
            'kind' => UnitFileKind::from((string) $request->validated('kind')),
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => (int) $file->getSize(),
        ]);

        return (new UnitFileResource($unitFile))->response()->setStatusCode(201);
    }

    public function download(UnitFile $unitFile): StreamedResponse
    {
        Gate::authorize('view', $unitFile->unit);

        return Storage::disk('local')->download($unitFile->path, $unitFile->original_name);
    }

    public function destroy(UnitFile $unitFile): Response
    {
        Gate::authorize('update', $unitFile->unit);

        Storage::disk('local')->delete($unitFile->path);
        $unitFile->delete();

        return response()->noContent();
    }
}
