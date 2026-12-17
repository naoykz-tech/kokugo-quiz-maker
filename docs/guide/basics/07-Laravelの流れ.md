# 第7章 Laravel の流れ

## 7-1. Laravel とは

PHP で Web アプリを作るための**道具箱（フレームワーク）**です。ログイン、入力チェック、データベースの読み書きなど、どのアプリでも必要になる部分が最初から用意されています。自分たちは、このアプリ独自の部分だけを書けばよくなります。

## 7-2. 依頼が届いてから返事を返すまで

ブラウザから API に依頼が届くと、Laravel の中では**係が順番に仕事をして**返事を返します。ログインを例にすると、次のようになります。

```
ブラウザ「POST /api/login（メールとパスワード）」
   │
   ▼
① ルート（routes/api.php）
   「/api/login は AuthController の login の担当です」
   │
   ▼
② ミドルウェア（門番）
   「ログインが必要な URL なら、入館証を確認する」
   ※ /api/login はログイン前に使うので、ここは素通り
   │
   ▼
③ フォームリクエスト（LoginRequest）
   「メールとパスワードが書けているか確認する」
   ├─ だめ → 422 を返して終わり
   └─ OK
   │
   ▼
④ コントローラー（AuthController の login）
   「パスワードが合っているか確かめて、ログインさせる」
   │
   ▼
⑤ リソース（UserResource）
   「外に出してよい項目だけを JSON にする」
   │
   ▼
ブラウザに「200 と JSON」が返る
```

学校の**職員室への用事**にたとえると：

| 係 | ファイル | 学校のたとえ |
| --- | --- | --- |
| ① ルート | `routes/api.php` | 受付の案内表「この用件は、この先生へ」 |
| ② ミドルウェア | `auth:sanctum` | 入口の名札チェック |
| ③ フォームリクエスト | `app/Http/Requests/` | 書類の記入もれチェック |
| ④ コントローラー | `app/Http/Controllers/Api/` | 担当の先生が用件を処理する |
| ⑤ リソース | `app/Http/Resources/` | 返事の書類を決まった書式で書く |
| （モデル） | `app/Models/` | 名簿（データベース）の係 |

## 7-3. ルート（routes/api.php）

```php
Route::post('/login', [AuthController::class, 'login']);
```

| 部品 | 意味 |
| --- | --- |
| `Route::post` | POST の依頼が届いたら |
| `'/login'` | この URL に（`api.php` の中なので、実際は `/api/login`） |
| `[AuthController::class, 'login']` | AuthController の login メソッドに任せる |

### ミドルウェアのグループ

```php
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
});
```

`group` の `{ }` の中に書いたルートには、すべて `auth:sanctum`（ログインしているかの門番）がつきます。ログインしていなければ、コントローラーまで行かずに **401** が返ります。

## 7-4. モデル（app/Models）

**データベースの1つの表と、つながっているクラス**です。

| モデル | テーブル | 中身 |
| --- | --- | --- |
| `User` | users | 教員 |
| `Unit` | units | 単元 |
| `KanjiItem` | kanji_items | 新出漢字 |
| `Quiz` | quizzes | テスト |

モデルを使うと、SQL（データベースの言葉）を書かずに、PHP でデータを読み書きできます。この道具を **Eloquent** と呼びます。

```php
$user->units()->create(['title' => '羅生門', 'grade' => 1]);
// 「この先生の単元を、羅生門・1年で作る」
```

## 7-5. マイグレーション（database/migrations）

**テーブルを作るための設計書**です。`php artisan migrate` を実行すると、ここに書いたとおりにデータベースにテーブルができます。初回起動のときに打ったのがこれです。

## 7-6. artisan（Laravel のコマンド）

`php artisan 〇〇` は、**Laravel に用意されている命令**です。

| コマンド | 意味 |
| --- | --- |
| `php artisan migrate` | テーブルを作る |
| `php artisan route:list` | 登録されているルートの一覧を見る |
| `php artisan teacher:create` | 教員アカウントを作る（手順10で自分たちが作るコマンド） |

Docker を使っているので、実際には `docker compose exec php php artisan 〇〇` と打ちます。

## 7-7. テスト（tests）

**プログラムが正しく動くかを、自動で確かめるプログラム**です。

```php
public function test_wrong_password_is_rejected(): void
{
    // 1. 準備：教員を1人作る
    // 2. 実行：まちがったパスワードでログインしてみる
    // 3. 確認：422 が返ってくること、ログインしていないこと
}
```

| 部品 | 意味 |
| --- | --- |
| `test_` で始まる名前 | テストの決まり。名前で「何を確かめるか」がわかるようにする |
| `assertOk()` | 「200 が返ってきたこと」を確かめる |
| `assertUnprocessable()` | 「422 が返ってきたこと」を確かめる |
| `assertGuest()` | 「ログインしていないこと」を確かめる |

`docker compose exec php composer test` を打つと、すべてのテストが実行されます。

💡 テストは**本物のデータベースを使いません**。テスト用の空のデータベース（SQLite）で、毎回まっさらな状態から確かめます（`RefreshDatabase`）。

次の章：[第8章 ログインのしくみ](08-ログインのしくみ.md)
