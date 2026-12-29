# 10 ログインの API を作る

## ゴール

- 教員アカウントをコマンドで作れる
- `POST /api/login` でログイン、`POST /api/logout` でログアウト、`GET /api/user` でログイン中の教員がわかる
- テストが通る

ブランチ名の例：`10-login-api`

💡 コードの意味を1行ずつ知りたいときは、[基礎の説明書 第9章「手順10のコードを読む」](basics/09-手順10のコードを読む.md) を読んでください。

## この手順で学ぶこと

- **ルート**：どの URL にアクセスしたら、どの処理を動かすかを決める（`routes/api.php`）
- **コントローラー**：実際の処理を書くクラス
- **フォームリクエスト**：送られてきた値が正しいかをチェックするクラス
- **リソース**：データを JSON の形に整えて返すクラス
- **ミドルウェア `auth:sanctum`**：ログインしていない人を通さない門番

💡 このアプリは **Laravel Sanctum** の「SPA 認証」を使います。ログインすると、ブラウザの Cookie にセッションが保存され、以後の API はその Cookie で本人確認されます。

## 作業

### 1. 入力チェックのクラスを作る

メールアドレスとパスワードが送られてきたかをチェックします。

**ファイル：`backend/app/Http/Requests/LoginRequest.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'メールアドレス',
            'password' => 'パスワード',
        ];
    }
}
```

💡 `rules()` に書いたルールに合わないと、Laravel が自動で「422 エラー」と、どの項目がおかしいかを返してくれます。`attributes()` は、エラーメッセージに出る項目名を日本語にする設定です。

### 2. 教員の情報を返す形を決める

パスワードなどを外に出さないよう、返す項目を決めておきます。

**ファイル：`backend/app/Http/Resources/UserResource.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
```

### 3. コントローラーを作る

**ファイル：`backend/app/Http/Controllers/Api/AuthController.php`**

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class AuthController extends Controller
{
    /**
     * メールアドレスとパスワードでログインする。
     */
    public function login(LoginRequest $request): JsonResponse
    {
        /** @var array{email: string, password: string} $credentials */
        $credentials = $request->validated();

        if (! Auth::guard('web')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'メールアドレスまたはパスワードが違います。',
            ]);
        }

        $request->session()->regenerate();

        return (new UserResource($request->user()))->response();
    }

    /**
     * ログアウトする。
     */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /**
     * ログイン中の教員の情報を返す。
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
```

💡 `Auth::guard('web')->attempt(...)` が、メールアドレスとパスワードが合っているかを調べ、合っていればログインさせます。`session()->regenerate()` は、ログインのたびにセッションの番号を変えて、なりすましを防ぐためのものです。

### 4. ルートを登録する

`routes/api.php` をこの内容にします。

**ファイル：`backend/routes/api.php`**

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\QuestionTypeController;
use Illuminate\Support\Facades\Route;

// ログインしていなくても使える API
Route::get('/health', HealthController::class);
Route::get('/question-types', QuestionTypeController::class);
Route::post('/login', [AuthController::class, 'login']);

// ログインが必要な API
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
});
```

💡 `Route::middleware('auth:sanctum')->group(...)` の中に書いたルートは、ログインしていないと「401 Unauthorized」になります。

### 5. 教員アカウントを作るコマンドを作る

アプリには「新規登録」の画面を作らない予定なので、教員アカウントはコマンドで作ります。

**ファイル：`backend/routes/console.php`**

```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

Artisan::command('teacher:create', function (): int {
    $name = text(label: '名前', required: true);
    $email = text(label: 'メールアドレス', required: true);
    $password = password(label: 'パスワード（8文字以上）', required: true);

    $validator = Validator::make(
        ['email' => $email, 'password' => $password],
        ['email' => ['email', 'unique:users,email'], 'password' => ['min:8']],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    User::create(['name' => $name, 'email' => $email, 'password' => $password]);
    $this->info("教員アカウントを作成しました：{$email}");

    return 0;
})->purpose('教員アカウントを作成する');
```

💡 元のファイルにあった `inspire`（名言を表示するだけのサンプル）は消してかまいません。

### 6. テストの設定を1行足す

`backend/phpunit.xml` を開き、`<env name="SESSION_DRIVER" value="array"/>` の行のすぐ下に、次の1行を足します。

```xml
        <env name="SANCTUM_STATEFUL_DOMAINS" value="localhost"/>
```

💡 テストのときに「localhost からのアクセスは、画面からのログインとして扱う」という設定です。これがないと、ログインのテストが「Session store not set」というエラーで失敗します。

### テストが本物のデータベースを消さないようにする（重要）

この部分は、雛形のときから入れてある仕掛けです。自分で書く必要はありませんが、**なぜあるのかを知っておいてください**。

`docker-compose.yml` は、php コンテナに `DB_CONNECTION: mysql` を渡しています。この値は PHP からは `$_SERVER` に入り、**Laravel は `$_SERVER` を最初に読みます**。

| 書く場所 | 入る場所 | 読まれる順番 |
| --- | --- | --- |
| `docker-compose.yml` の `environment:` | `$_SERVER` | **1番目** |
| `phpunit.xml` の `<env ... force="true"/>` | `putenv` と `$_ENV` | 2番目以降 |

つまり `phpunit.xml` に `force="true"` を付けても、コンテナ側が勝ってしまいます。そのままだとテストは**本物の MySQL** につながり、`use RefreshDatabase;`（テストのたびにまっさらに戻す機能）が**本物のデータを消します**。

そこで `backend/tests/bootstrap.php` で、3か所すべてを書き換えています。

```php
foreach ($testDatabase as $name => $value) {
    putenv("{$name}={$value}");
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}
```

`phpunit.xml` の1行目のほうで、このファイルを読むように指定してあります。

```xml
bootstrap="tests/bootstrap.php"
```

💡 効いているかの確かめ方：`teacher:create` でアカウントを作り、`composer test` を動かしたあとに `composer check` で件数を見ます。**1 件のまま残っていれば**、テストは仮のデータベースを使えています。

⚠️ 実行時間では判断できません。最初のテストに10秒以上かかるのは、Windows 側（`C:\dev\...`）のファイルを Docker から読むのが遅いためで、つなぎ先とは関係ありません。2つめ以降が速いのは、読みこみ済みだからです。

### 7. テストを書く

**ファイル：`backend/tests/Feature/Api/AuthApiTest.php`**

```php
<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_log_in_and_see_own_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'secret-password',
        ]);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/login', [
                'email' => 'teacher@example.com',
                'password' => 'secret-password',
            ])
            ->assertOk()
            ->assertJsonPath('data.email', 'teacher@example.com');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'teacher@example.com']);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/login', [
                'email' => 'teacher@example.com',
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_profile_requires_login(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_logged_in_teacher_can_see_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }
}
```

## 動作確認

1. テストを動かします。`Tests: ... passed` と出て、赤い `FAILED` がなければ OK です。

    ```bash
    docker compose exec php composer test
    ```

2. 自分の教員アカウントを作ります。名前・メールアドレス・パスワードを聞かれるので、順に入力します（パスワードは画面に表示されません）。

    ```bash
    docker compose exec php php artisan teacher:create
    ```

    「教員アカウントを作成しました」と出れば OK です。このメールアドレスとパスワードは、次の手順で画面からログインするのに使います。

3. 静的解析と書き方のチェックも通しておきます。

    ```bash
    docker compose exec php composer analyse
    docker compose exec php composer lint
    ```

## コミット

GitHub Desktop で次の3つを行います（くわしくは [02](02-作業の基本の流れ.md) の 5〜7）。

1. 左下の「Summary」に `ログインAPIと教員アカウント作成コマンドを追加` と書き、「Commit to 10-login-api」を押す
2. 上の「Publish branch」（2回目からは「Push origin」）を押す
3. 「Create Pull Request」でプルリクエストを作り、CI が緑になったらマージする

## つまずいたら

| 症状 | 対処 |
| --- | --- |
| `Class "App\Http\Requests\LoginRequest" not found` | ファイルの場所か名前が違います。`backend/app/Http/Requests/LoginRequest.php` になっているか確認します |
| テストで `Session store not set on request` | 作業6の `phpunit.xml` の1行が足りていません |
| テストを動かすと、教員アカウントが消える | `backend/tests/bootstrap.php` がないか、`phpunit.xml` の `bootstrap=` がそれを指していません。テストが本物の MySQL につながっています |
| テストで `No application encryption key has been specified.`（500 が返る） | `backend/.env` の `APP_KEY` が空です。`docker compose exec php php artisan key:generate` を打ってから、もう一度テストします |
| `composer lint` で `expected "\n" but found "\r\n"` や `Expected 1 newline at end of file` | 新しく作ったファイルの改行です。`docker compose exec php composer lint:fix` で直ります |
| `teacher:create` で「The email has already been taken.」 | そのメールアドレスはもう登録済みです |
| `composer analyse` でエラー | エラーに出ている行番号のコードが、手順書と同じか見比べます |
