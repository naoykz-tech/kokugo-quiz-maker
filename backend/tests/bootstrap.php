<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

/*
 * テストが本物のデータベースにつながらないようにする。
 *
 * docker-compose.yml が php コンテナに渡す DB_* は $_SERVER に入る。
 * Laravel は $_SERVER を最初に読むため、phpunit.xml の <env> では上書きできない。
 * そのため、ここで3か所（putenv・$_ENV・$_SERVER）すべてを書き換える。
 */
$testDatabase = [
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
];

foreach ($testDatabase as $name => $value) {
    putenv("{$name}={$value}");
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}
