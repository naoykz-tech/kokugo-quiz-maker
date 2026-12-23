# 国語小テスト作成アプリ

授業範囲の本文と標準問題をもとに、Claude（AI）で国語の小テストの下書きを作り、教員が確認・修正してから**縦書きで紙に印刷する**Webアプリです。

- 利用者：国語科の教員（生徒はログインしません）
- 問題形式：漢字の読み・書き、四字熟語、内容理解（選択・記述）、脱文補充、空欄補充
- AI連携：Claude API は使わず、アプリが作った指示文を教員が Claude のチャットに貼り、返ってきた JSON をアプリに貼り戻す「手動モード」
- 出力：問題用紙・解答用紙・模範解答（縦書き）

要件の詳細は [docs/requirements.md](docs/requirements.md)、技術構成と開発方針は [docs/tech-stack.md](docs/tech-stack.md) を参照してください。

**これから開発を進める人は、[docs/guide/（作業手順書）](docs/guide/README.md) から始めてください。** 初心者向けに、1つ30分〜1時間の作業に分けてあります。 プログラミングがはじめての人は、[基礎の説明書](docs/guide/basics/README.md) から読むのがおすすめです。

## 現在の状態

**ログイン機能を開発中です。** 要件定義書の「開発ステップ」の 1（開発環境）まで完了し、いまはログインの API を作っています。

書きかけのコードは、作業用のブランチ [`ログインのAPIを作る`](https://github.com/naoykz-tech/kokugo-quiz-maker/tree/%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%AEAPI%E3%82%92%E4%BD%9C%E3%82%8B) にあります。完成したら `main` に取り込みます。

- [AuthController.php](https://github.com/naoykz-tech/kokugo-quiz-maker/blob/%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%AEAPI%E3%82%92%E4%BD%9C%E3%82%8B/backend/app/Http/Controllers/Api/AuthController.php)（ログイン・ログアウト・ログイン中の利用者の取得）
- [LoginRequest.php](https://github.com/naoykz-tech/kokugo-quiz-maker/blob/%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%AEAPI%E3%82%92%E4%BD%9C%E3%82%8B/backend/app/Http/Requests/LoginRequest.php)（入力の検証）
- [UserResource.php](https://github.com/naoykz-tech/kokugo-quiz-maker/blob/%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%AEAPI%E3%82%92%E4%BD%9C%E3%82%8B/backend/app/Http/Resources/UserResource.php)（返すデータの整形）
- [routes/api.php](https://github.com/naoykz-tech/kokugo-quiz-maker/blob/%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%AEAPI%E3%82%92%E4%BD%9C%E3%82%8B/backend/routes/api.php)（URL の割り当て）

| 項目 | 状態 |
| --- | --- |
| Docker 環境（Apache / PHP-FPM 8.5 / MySQL 8.0 / Node.js） | 済 |
| DB 設計（単元・資料・新出漢字・テスト・形式別設定・問題・AI依頼） | マイグレーションとモデルまで済 |
| API | `GET /api/health`、`GET /api/question-types` |
| 画面 | 出題設定（形式ごとの問題数・配点と合計点）の試作のみ |
| ログイン | **開発中**（API の処理と URL の割り当てまで作成。テストと画面はこれから） |
| 単元管理、問題の編集、印刷、AI の指示文・取り込み | これから（[作業手順書](docs/guide/README.md) に沿って進める） |

## 技術構成

| 区分 | 使用技術 |
| --- | --- |
| バックエンド | PHP 8.5、Laravel 13、Eloquent、Laravel Sanctum（SPA のセッション認証用） |
| フロントエンド | TypeScript 5.9、React 19、Tailwind CSS 3.4、TanStack Query v5、Zustand v5、Axios、Rspack 2 |
| データベース | MySQL 8.0 |
| 開発環境 | Docker / Docker Compose、Apache HTTP Server、PHP-FPM |
| テスト・品質 | PHPUnit、PHPStan（Larastan）、PHP_CodeSniffer、ESLint / TypeScript ESLint |

## ディレクトリ構成

```
.
├── backend/          Laravel（API のみ。画面は持たない）
│   ├── app/Enums/        問題形式などの列挙型
│   ├── app/Http/Controllers/Api/
│   ├── app/Models/
│   └── database/migrations/
├── frontend/         React + TypeScript（Rspack でビルド）
│   └── src/
│       ├── features/     機能ごとのコンポーネント・hooks・ストア
│       ├── lib/api.ts    Axios の設定
│       └── types/
├── docker/           Apache と PHP-FPM の Dockerfile・設定
├── docs/             要件定義書・技術スタック・作業手順書（guide/）
└── docker-compose.yml
```

Apache が `frontend/dist`（ビルド済みの画面）を配信し、`/api` と `/sanctum` へのリクエストだけを PHP-FPM 上の Laravel に渡します。

## 起動手順

### 必要なもの

- Docker Desktop（Windows の場合は WSL 2 を有効にしたもの）
- GitHub Desktop（または Git）

> 学校の管理端末では、Docker Desktop のインストールや WSL 2 の有効化に管理者権限が必要なことがあります。使えない場合は ICT 担当や管理者に相談してください。

### 初回のみ

```bash
# 1. リポジトリを取得（GitHub Desktop の「File」→「Clone repository」でも可）
git clone <このリポジトリの URL>
cd kokugo-quiz-maker

# 2. 環境変数ファイルを作る（パスワードは自分で決めた値に書き換える）
cp .env.example .env
cp backend/.env.example backend/.env

# 3. コンテナを作る
docker compose build

# 4. PHP の依存パッケージを入れ、アプリの暗号化キーを作る
docker compose run --rm php composer install
docker compose run --rm php php artisan key:generate

# 5. 画面をビルドする（frontend/dist ができる）
docker compose run --rm --no-deps node sh -c "npm ci && npm run build"

# 6. 起動して、DB のテーブルを作る
docker compose up -d
docker compose exec php php artisan migrate
```

### 2回目以降

```bash
docker compose up -d
```

### 開くURL

| URL | 内容 |
| --- | --- |
| http://localhost:8080 | ビルド済みの画面（Apache） |
| http://localhost:5173 | 開発用の画面（保存すると自動で反映される） |
| http://localhost:8080/api/question-types | API の動作確認 |

画面を直したあと、8080 番でも反映させたいときは手順 5 をもう一度実行します。

### 止める

```bash
docker compose down
```

## テスト・静的解析

```bash
# バックエンド
docker compose exec php composer test       # PHPUnit
docker compose exec php composer analyse    # PHPStan（レベル 8）
docker compose exec php composer lint       # PHP_CodeSniffer（PSR-12）

# フロントエンド
docker compose exec node npm run typecheck  # TypeScript の型チェック
docker compose exec node npm run lint       # ESLint
```

## 開発の決まりごと

- 秘密情報（パスワード、`APP_KEY` など）は `.env` に書き、リポジトリには含めません。
- 依存パッケージのバージョンは `backend/composer.lock` と `frontend/package-lock.json` で固定しています。
- 技術構成は [docs/tech-stack.md](docs/tech-stack.md) に従い、独自に別の技術へ置き換えません。
- CI ではテスト・静的解析・lint・ビルドを GitHub Actions で自動実行します（.github/workflows/ci.yml）。
