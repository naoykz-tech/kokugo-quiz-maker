# 技術スタック・開発方針

本ドキュメントはWebアプリケーションの技術構成および実装方針を定義する。アプリケーションの目的、機能、画面構成は別途提示される要件に従うこと。

## バックエンド

- PHP 8.5
- Laravel（PHP 8.5と互換性のあるバージョン）
- Eloquent ORM / Query Builder
- Composer

## フロントエンド

- HTML / CSS
- TypeScript 5.9
- React 19
- Tailwind CSS 3.4
- TanStack Query v5
- Zustand v5
- Axios
- Rspack 2
- PostCSS / Autoprefixer
- npm

## データベース

- MySQL 8.0

## 開発環境

- Docker / Docker Compose
- Apache HTTP Server
- PHP-FPM
- Git / GitHub

## テスト・コード品質

- PHPUnit
- PHPStan
- PHP_CodeSniffer
- ESLint / TypeScript ESLint

## 実装方針

- バックエンドとフロントエンドの責務を分離する。
- APIを介してフロントエンドとバックエンドのデータをやり取りする。
- PHPでは引数・戻り値・プロパティの型を明示する。
- PHPでは必要に応じてreadonly classやfinal classを活用し、不必要なクラス化や過剰な抽象化を避ける。
- DB操作にはEloquentまたはQuery Builderを使用する。
- TypeScriptでは厳格な型チェックを有効にし、安易なanyの使用を避ける。
- Reactでは関数コンポーネントとHooksを使用する。
- サーバー状態はTanStack Queryで管理する。
- 共有クライアント状態は必要に応じてZustandで管理し、サーバー状態を不必要に複製しない。
- スタイリングにはTailwind CSSを使用する。
- 入力検証、認証・認可、例外処理を適切に実装する。
- 秘密情報は環境変数で管理し、リポジトリに含めない。
- 依存関係の互換性を確認し、lockファイルでバージョンを管理する。
- 指定された技術構成を独自判断で別の技術に置き換えない。
- READMEには実際のアプリケーションの概要と起動手順を記載する。
