#!/usr/bin/env bash
# Builds the workbench demo app so Laravel Cloud can serve it from this package repo.
# Put the SHA-256 of a long random secret in workbench/deploy/token.sha256 to get a publisher token you know in advance (the first token, so the bearer is 1|<secret>).
set -euo pipefail

composer install --no-interaction --prefer-dist --optimize-autoloader

SKELETON=vendor/orchestra/testbench-core/laravel
touch "$SKELETON/database/database.sqlite"
rm -rf "$SKELETON/storage/framework/views"/* "$SKELETON/storage/logs"/*
mkdir -p "$SKELETON/storage/framework/"{sessions,views,cache/data} "$SKELETON/storage/logs"

export TESTBENCH_WORKING_PATH="$PWD"
vendor/bin/testbench migrate:fresh --force --seeder='Workbench\Database\Seeders\DatabaseSeeder'
vendor/bin/testbench filament:assets

if [ -f workbench/deploy/token.sha256 ]; then
    vendor/bin/testbench mail-builder:token publisher --sha256="$(tr -d '[:space:]' < workbench/deploy/token.sha256)" > /dev/null
fi

rm -rf public
mkdir public
cp -R "$SKELETON/public/." public/

cat > deploy-env.php <<'PHP'
<?php

// Testbench ignores variables a host injects through the process environment or a root .env, so copy them where Laravel's env() reads them.
require_once __DIR__.'/vendor/autoload.php';

$values = getenv();

if (is_file($file = __DIR__.'/.env')) {
    $values = array_merge($values, Dotenv\Dotenv::parse(file_get_contents($file)));
}

foreach ($values as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
}

putenv('TESTBENCH_WORKING_PATH='.__DIR__);
$_ENV['TESTBENCH_WORKING_PATH'] = $_SERVER['TESTBENCH_WORKING_PATH'] = __DIR__;
PHP

cat > public/index.php <<'PHP'
<?php

require __DIR__.'/../deploy-env.php';
require __DIR__.'/../vendor/orchestra/testbench-core/laravel/public/index.php';
PHP

cat > artisan <<'PHP'
#!/usr/bin/env php
<?php

require __DIR__.'/deploy-env.php';
require __DIR__.'/vendor/orchestra/testbench-core/laravel/artisan';
PHP
chmod +x artisan
