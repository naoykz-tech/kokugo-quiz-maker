# 12 単元の API を作る

## ゴール

単元（教材のまとまり。例：「羅生門」）を、API で次のように扱えるようにします。

| すること | メソッドと URL |
| --- | --- |
| 自分の単元の一覧 | `GET /api/units` |
| 登録 | `POST /api/units` |
| 1件を見る | `GET /api/units/{id}` |
| 更新 | `PUT /api/units/{id}` |
| 削除 | `DELETE /api/units/{id}` |

**ほかの先生の単元は見たり変えたりできない**ようにします。

ブランチ名の例：`12-unit-api`

## この手順で学ぶこと

- **ポリシー**：「この人はこのデータを操作してよいか」を決めるクラス（認可）
- **`Route::apiResource`**：一覧・登録・表示・更新・削除の5つのルートを1行で作る書き方
- **ルートモデルバインディング**：URL の `{unit}` の番号から、自動で単元のデータを取り出してくれるしくみ

💡 単元のテーブルとモデル（`app/Models/Unit.php`）は、最初の構成でもう作ってあります。

## 作業

### 1. ポリシーを作る

**ファイル：`backend/app/Policies/UnitPolicy.php`**

```php
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

/**
 * 単元を見たり変えたりできるのは、その単元を作った教員だけ。
 */
final class UnitPolicy
{
    public function view(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }

    public function update(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }
}
```

💡 Laravel は、`app/Policies/UnitPolicy.php` という名前から「`Unit` モデル用のポリシー」と自動で判断します。

### 2. 入力チェックのクラスを作る

登録と更新で同じチェックを使います。

**ファイル：`backend/app/Http/Requests/UnitRequest.php`**

```php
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
```

### 3. 返す形（リソース）を作る

単元のリソースの中で、新出漢字と資料ファイルのリソースも使うので、3つまとめて作ります。

**ファイル：`backend/app/Http/Resources/UnitResource.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Unit
 */
final class UnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'grade' => $this->grade,
            'textbook' => $this->textbook,
            'body_text' => $this->body_text,
            'kanji_items' => KanjiItemResource::collection($this->whenLoaded('kanjiItems')),
            'files' => UnitFileResource::collection($this->whenLoaded('files')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
```

**ファイル：`backend/app/Http/Resources/KanjiItemResource.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\KanjiItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KanjiItem
 */
final class KanjiItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kanji' => $this->kanji,
            'reading' => $this->reading,
        ];
    }
}
```

**ファイル：`backend/app/Http/Resources/UnitFileResource.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\UnitFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UnitFile
 */
final class UnitFileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'original_name' => $this->original_name,
            'size' => $this->size,
        ];
    }
}
```

💡 `whenLoaded('kanjiItems')` は、「新出漢字を一緒に読み込んだときだけ JSON に入れる」という意味です。一覧では読み込まないので、データが軽くなります。

### 4. コントローラーを作る

**ファイル：`backend/app/Http/Controllers/Api/UnitController.php`**

```php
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
```

💡 `Gate::authorize('view', $unit)` が、作業1のポリシーを呼び出します。自分の単元でなければ、ここで「403 Forbidden」になって処理が止まります。

### 5. ルートを登録する

**ファイル：`backend/routes/api.php`**

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\QuestionTypeController;
use App\Http\Controllers\Api\UnitController;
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
});
```

登録されたルートは、次のコマンドで確認できます。`units` の行が5つ出れば OK です。

```powershell
docker compose exec php php artisan route:list --path=api
```

### 6. テストを書く

`backend/tests/Feature/Api/UnitApiTest.php` を作ります。

**ファイル：`backend/tests/Feature/Api/UnitApiTest.php`**

```php
<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
```

💡 `test_teacher_cannot_see_other_teachers_unit` が、「ほかの先生の単元は 403 になる」ことを確かめるテストです。認可のテストは、とくに大事です。

## 動作確認

```powershell
docker compose exec php composer test
docker compose exec php composer analyse
docker compose exec php composer lint
```

すべて通れば OK です。画面での確認は次の手順13で行います。

## コミット

GitHub Desktop で次の3つを行います（くわしくは [02](02-作業の基本の流れ.md) の 5〜7）。

1. 左下の「Summary」に `単元のAPIを追加` と書き、「Commit to 12-unit-api」を押す
2. 上の「Publish branch」（2回目からは「Push origin」）を押す
3. 「Create Pull Request」でプルリクエストを作り、CI が緑になったらマージする

## つまずいたら

| 症状 | 対処 |
| --- | --- |
| テストで 403 になるはずが 200 になる | ポリシーのファイル名・クラス名が `UnitPolicy` か、場所が `app/Policies/` か確認します |
| `Target class [UnitController] does not exist` | `routes/api.php` の `use App\Http\Controllers\Api\UnitController;` が抜けていないか確認します |
| 登録で 422 が返る | 返ってきた JSON の `errors` に、どの項目がだめだったかが書いてあります |
