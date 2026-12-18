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
