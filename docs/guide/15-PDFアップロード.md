# 15 PDF をアップロードする

## ゴール

- 単元の編集画面で、「本文PDF」か「標準問題」を選んで PDF をアップロードできる
- アップロードした PDF を開ける・削除できる
- PDF 以外のファイルや、20MB を超えるファイルは断る

ブランチ名の例：`15-pdf-upload`

## この手順で学ぶこと

- **ファイルのアップロード**：画面は `FormData` で送り、Laravel は `$request->file()` で受け取る
- **非公開の保存場所**：ファイルは `backend/storage/app/private` に保存し、ログインした本人だけが API 経由で開ける
- **ルートの書き方**：単元にファイルを足す `POST /api/units/{unit}/files` と、ファイル単体を扱う `/api/unit-files/{unitFile}`

⚠️ 教科書の本文を扱います。保存先は外から直接開けない場所ですが、学校のルールに沿って扱ってください。

## 作業（バックエンド）

### 1. 入力チェックのクラスを作る

**ファイル：`backend/app/Http/Requests/UnitFileRequest.php`**

```php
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
```

💡 `mimes:pdf` で PDF だけを受け付け、`max:20480` で 20MB までにしています（単位はキロバイト）。

### 2. コントローラーを作る

**ファイル：`backend/app/Http/Controllers/Api/UnitFileController.php`**

```php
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
```

### 3. ルートを足す

**ファイル：`backend/routes/api.php`**

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\QuestionTypeController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\UnitFileController;
use App\Http\Controllers\Api\UnitKanjiController;
use Illuminate\Support\Facades\Route;

// ログインしていなくても使える API
Route::get('/health', HealthController::class);
Route::get('/question-types', QuestionTypeController::class);
Route::post('/login', [AuthController::class, 'login']);

// ログインが必要な API
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    Route::apiResource('units', UnitController::class);
    Route::put('/units/{unit}/kanji', [UnitKanjiController::class, 'update']);
    Route::post('/units/{unit}/files', [UnitFileController::class, 'store']);
    Route::get('/unit-files/{unitFile}', [UnitFileController::class, 'download']);
    Route::delete('/unit-files/{unitFile}', [UnitFileController::class, 'destroy']);
});
```

### 4. テストを足す

`UnitApiTest.php` をこの内容にします（最後に PDF のテストが2つ増えています）。

**ファイル：`backend/tests/Feature/Api/UnitApiTest.php`**

```php
<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class UnitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_and_list_units(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/units', ['title' => '羅生門', 'grade' => 1, 'textbook' => '言語文化'])
            ->assertCreated()
            ->assertJsonPath('data.title', '羅生門');

        $this->actingAs($user)
            ->getJson('/api/units')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_title_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/units', ['grade' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_teacher_cannot_see_other_teachers_unit(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $unit = $owner->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($other)->getJson("/api/units/{$unit->id}")->assertForbidden();
        $this->actingAs($other)->deleteJson("/api/units/{$unit->id}")->assertForbidden();
    }

    public function test_teacher_can_update_and_delete_unit(): void
    {
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($user)
            ->putJson("/api/units/{$unit->id}", ['title' => '山月記', 'grade' => 2])
            ->assertOk()
            ->assertJsonPath('data.title', '山月記');

        $this->actingAs($user)->deleteJson("/api/units/{$unit->id}")->assertNoContent();
        $this->assertModelMissing($unit);
    }

    public function test_kanji_list_is_replaced(): void
    {
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);
        $unit->kanjiItems()->create(['kanji' => '旧', 'reading' => 'きゅう']);

        $this->actingAs($user)
            ->putJson("/api/units/{$unit->id}/kanji", ['items' => [
                ['kanji' => '下人', 'reading' => 'げにん'],
                ['kanji' => '下人', 'reading' => 'げにん'],
                ['kanji' => '途方', 'reading' => 'とほう'],
            ]])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(2, $unit->kanjiItems()->count());
    }

    public function test_pdf_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $response = $this->actingAs($user)
            ->postJson("/api/units/{$unit->id}/files", [
                'kind' => 'body_pdf',
                'file' => UploadedFile::fake()->create('rashomon.pdf', 100, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'rashomon.pdf');

        /** @var Unit $fresh */
        $fresh = $unit->fresh();
        $file = $fresh->files()->firstOrFail();
        Storage::disk('local')->assertExists($file->path);

        $this->actingAs($user)
            ->deleteJson('/api/unit-files/' . $response->json('data.id'))
            ->assertNoContent();
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_non_pdf_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $unit = $user->units()->create(['title' => '羅生門', 'grade' => 1]);

        $this->actingAs($user)
            ->postJson("/api/units/{$unit->id}/files", [
                'kind' => 'body_pdf',
                'file' => UploadedFile::fake()->create('note.txt', 1, 'text/plain'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }
}
```

💡 `Storage::fake('local')` を使うと、テストのときは本物のフォルダではなく、仮の場所に保存されます。

```powershell
docker compose exec php composer test
```

## 作業（フロントエンド）

### 5. アップロード・削除の処理を足す

`useUnits.ts` をこの内容にします。import に `UnitFile`・`UnitFileKind` が増え、最後に2つの関数が増えています。

**ファイル：`frontend/src/features/units/useUnits.ts`**

```ts
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { KanjiItem, Unit, UnitFile, UnitFileKind, UnitInput } from '@/types/unit';

const unitsKey = ['units'] as const;
const unitKey = (id: number) => ['units', id] as const;

/** 単元の一覧 */
export function useUnits() {
  return useQuery({
    queryKey: unitsKey,
    queryFn: async (): Promise<Unit[]> => {
      const response = await api.get<{ data: Unit[] }>('/units');
      return response.data.data;
    },
  });
}

/** 単元1件（新出漢字・資料ファイルつき） */
export function useUnit(id: number) {
  return useQuery({
    queryKey: unitKey(id),
    queryFn: async (): Promise<Unit> => {
      const response = await api.get<{ data: Unit }>(`/units/${String(id)}`);
      return response.data.data;
    },
  });
}

/** 単元の登録（id が null）または更新 */
export function useSaveUnit(id: number | null) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: UnitInput): Promise<Unit> => {
      const response =
        id === null
          ? await api.post<{ data: Unit }>('/units', input)
          : await api.put<{ data: Unit }>(`/units/${String(id)}`, input);
      return response.data.data;
    },
    onSuccess: async (unit) => {
      queryClient.setQueryData(unitKey(unit.id), unit);
      await queryClient.invalidateQueries({ queryKey: unitsKey, exact: true });
    },
  });
}

export function useDeleteUnit() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: number): Promise<void> => {
      await api.delete(`/units/${String(id)}`);
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitsKey });
    },
  });
}

/** 新出漢字をまるごと置き換える */
export function useSaveKanji(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (items: Omit<KanjiItem, 'id'>[]): Promise<KanjiItem[]> => {
      const response = await api.put<{ data: KanjiItem[] }>(`/units/${String(unitId)}/kanji`, {
        items,
      });
      return response.data.data;
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}

export function useUploadUnitFile(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: { kind: UnitFileKind; file: File }): Promise<UnitFile> => {
      const form = new FormData();
      form.append('kind', input.kind);
      form.append('file', input.file);
      const response = await api.post<{ data: UnitFile }>(
        `/units/${String(unitId)}/files`,
        form,
      );
      return response.data.data;
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}

export function useDeleteUnitFile(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (fileId: number): Promise<void> => {
      await api.delete(`/unit-files/${String(fileId)}`);
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}
```

### 6. 資料ファイルの欄を作る

**ファイル：`frontend/src/features/units/UnitFilesSection.tsx`**

```tsx
import { useState } from 'react';
import { getErrorMessage } from '@/lib/api';
import type { UnitFile, UnitFileKind } from '@/types/unit';
import { useDeleteUnitFile, useUploadUnitFile } from './useUnits';

interface Props {
  unitId: number;
  files: UnitFile[];
}

const kindLabels: Record<UnitFileKind, string> = {
  body_pdf: '本文PDF',
  standard_questions: '標準問題',
};

/** 本文PDF・標準問題PDFのアップロードと一覧 */
export function UnitFilesSection({ unitId, files }: Props) {
  const [kind, setKind] = useState<UnitFileKind>('body_pdf');
  const upload = useUploadUnitFile(unitId);
  const deleteFile = useDeleteUnitFile(unitId);

  return (
    <section className="space-y-3 rounded-lg bg-white p-6 shadow-sm">
      <h3 className="font-semibold">資料ファイル（PDF、20MBまで）</h3>

      <ul className="space-y-1 text-sm">
        {files.length === 0 && <li className="text-slate-500">まだありません</li>}
        {files.map((file) => (
          <li key={file.id} className="flex items-center gap-3">
            <span className="rounded bg-slate-100 px-2 py-0.5">{kindLabels[file.kind]}</span>
            <a
              className="text-blue-700 underline"
              href={`/api/unit-files/${String(file.id)}`}
              target="_blank"
              rel="noreferrer"
            >
              {file.original_name}
            </a>
            <button
              type="button"
              className="ml-auto text-red-700 hover:underline"
              onClick={() => {
                if (window.confirm(`「${file.original_name}」を削除しますか？`)) {
                  deleteFile.mutate(file.id);
                }
              }}
            >
              削除
            </button>
          </li>
        ))}
      </ul>

      <div className="flex flex-wrap items-center gap-3">
        <select
          className="rounded border border-slate-300 px-2 py-1"
          value={kind}
          onChange={(event) => {
            setKind(event.target.value === 'standard_questions' ? 'standard_questions' : 'body_pdf');
          }}
        >
          <option value="body_pdf">{kindLabels.body_pdf}</option>
          <option value="standard_questions">{kindLabels.standard_questions}</option>
        </select>
        <input
          type="file"
          accept="application/pdf"
          disabled={upload.isPending}
          onChange={(event) => {
            const file = event.target.files?.[0];
            if (file !== undefined) {
              upload.mutate({ kind, file });
              event.target.value = '';
            }
          }}
        />
        {upload.isPending && <span className="text-sm text-slate-500">アップロード中…</span>}
      </div>

      {upload.isError && (
        <p className="rounded bg-red-50 p-2 text-sm text-red-700">
          {getErrorMessage(upload.error)}
        </p>
      )}
    </section>
  );
}
```

### 7. 編集画面に欄を出す

**ファイル：`frontend/src/features/units/UnitFormPage.tsx`**

```tsx
import { getErrorMessage } from '@/lib/api';
import { usePageStore } from '@/stores/pageStore';
import { KanjiEditor } from './KanjiEditor';
import { UnitFilesSection } from './UnitFilesSection';
import { UnitForm } from './UnitForm';
import { useUnit } from './useUnits';

interface Props {
  unitId: number | null;
}

/** 単元の登録・編集画面 */
export function UnitFormPage({ unitId }: Props) {
  const goTo = usePageStore((state) => state.goTo);

  const backButton = (
    <button
      type="button"
      className="text-sm text-slate-600 hover:underline"
      onClick={() => {
        goTo({ name: 'unitList' });
      }}
    >
      ← 単元一覧へ戻る
    </button>
  );

  if (unitId === null) {
    return (
      <div className="space-y-4">
        {backButton}
        <h2 className="text-lg font-semibold">新しい単元を登録</h2>
        <UnitForm
          unit={null}
          onSaved={(unit) => {
            // 登録できたら編集画面に切り替え、新出漢字や PDF を続けて登録できるようにする
            goTo({ name: 'unitForm', unitId: unit.id });
          }}
        />
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {backButton}
      <ExistingUnit unitId={unitId} />
    </div>
  );
}

function ExistingUnit({ unitId }: { unitId: number }) {
  const { data: unit, isPending, isError, error } = useUnit(unitId);

  if (isPending) {
    return <p className="text-slate-500">読み込んでいます…</p>;
  }
  if (isError) {
    return <p className="text-red-700">{getErrorMessage(error)}</p>;
  }

  return (
    <>
      <h2 className="text-lg font-semibold">単元の編集：{unit.title}</h2>
      <UnitForm key={unit.id} unit={unit} onSaved={() => undefined} />
      <KanjiEditor key={`kanji-${String(unit.id)}`} unitId={unit.id} items={unit.kanji_items ?? []} />
      <UnitFilesSection unitId={unit.id} files={unit.files ?? []} />
    </>
  );
}
```

## 動作確認

1. 単元の編集画面の一番下に「資料ファイル」の欄が出ている
2. 「本文PDF」を選んで PDF を選ぶと、一覧に追加される
3. ファイル名をクリックすると、別のタブで PDF が開く
4. PDF 以外（例：.txt や画像）を選ぶと、エラーが出て追加されない
5. 「削除」で一覧から消える

```powershell
docker compose exec php composer analyse
docker compose exec php composer lint
docker compose exec node npm run typecheck
docker compose exec node npm run lint
```

## コミット

GitHub Desktop で次の3つを行います（くわしくは [02](02-作業の基本の流れ.md) の 5〜7）。

1. 左下の「Summary」に `本文PDF・標準問題PDFのアップロードを追加` と書き、「Commit to 15-pdf-upload」を押す
2. 上の「Publish branch」（2回目からは「Push origin」）を押す
3. 「Create Pull Request」でプルリクエストを作り、CI が緑になったらマージする

🎉 ここまでで、開発ステップ2（ログインと単元管理）は完成です。次は [20 これからの作業](20-これからの作業.md) に進みます。

## つまずいたら

| 症状 | 対処 |
| --- | --- |
| 大きい PDF で「413」や「ファイルが大きすぎます」 | 20MB を超えています。PDF を分けるか、本文はテキストで貼り付けます |
| アップロードは成功するのに、開くと 404 | `routes/api.php` に `/unit-files/{unitFile}` の GET があるか確認します |
| `storage/app/private` に保存されない | Docker で `backend` フォルダが共有されているか、`docker compose restart php` を試します |
