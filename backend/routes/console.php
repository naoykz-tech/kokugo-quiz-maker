<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

Artisan::command('app:check', function (): int {
    $problems = 0;
    $warnings = 0;

    if (is_file(base_path('.env'))) {
        $this->info('[OK] .env があります');
    } else {
        $this->error('[NG] .env がありません → cp .env.example .env');
        $problems++;
    }

    $key = config('app.key');

    if (is_string($key) && $key !== '') {
        $this->info('[OK] APP_KEY が設定されています');
    } else {
        $this->error('[NG] APP_KEY が空です → php artisan key:generate');
        $problems++;
    }

    try {
        DB::connection()->getPdo();
        $this->info('[OK] データベースにつながります');

        if (Schema::hasTable('users')) {
            $count = DB::table('users')->count();
            $this->info("[OK] users テーブルがあります（教員アカウント {$count} 件）");

            if ($count === 0) {
                $this->warn('[注意] 教員アカウントがありません → php artisan teacher:create');
                $warnings++;
            }
        } else {
            $this->error('[NG] users テーブルがありません → php artisan migrate');
            $problems++;
        }
    } catch (Throwable $e) {
        $this->error('[NG] データベースにつながりません → docker compose up -d のあと30秒ほど待つ');
        $this->line('  ' . $e->getMessage());
        $problems++;
    }

    if ($problems === 0 && $warnings === 0) {
        $this->info('点検おわり：問題はありません。');

        return 0;
    }

    if ($problems === 0) {
        $this->info("点検おわり：止まるような問題はありません（注意 {$warnings} 件）。");

        return 0;
    }

    $this->error("点検おわり：{$problems} 件の問題が見つかりました。上の → のコマンドを試してください。");

    return 1;
})->purpose('開発環境の設定が足りているかを点検する');
