<?php

// Spec: .kiro/specs/deployment/requirements.md

use App\Support\Deployment\ProductionChecks;

const DEPL_PUBLIC_FILES = ['docs/deployment.md', '.env.example', '.github/workflows/ci.yml'];

/** Text of one `## N. Title` section of docs/deployment.md, up to the next `## `. */
function deplDocSection(string $title): string
{
    $doc = repoFile('docs/deployment.md');
    $start = strpos($doc, "\n## ".$title);
    expect($start)->not->toBeFalse("section {$title} exists");
    $end = strpos($doc, "\n## ", $start + 1);

    return substr($doc, $start, $end === false ? null : $end - $start);
}

/** The `mysql:` job of the workflow: from its line to the next job or the end. */
function deplMysqlJob(): string
{
    $ci = repoFile('.github/workflows/ci.yml');
    $start = strpos($ci, "\n  mysql:\n");
    expect($start)->not->toBeFalse('the workflow has a mysql job');
    // The job ends where the next two-space job key starts.
    $next = preg_match('/\n  [a-z][\w-]*:\n/', $ci, $match, PREG_OFFSET_CAPTURE, $start + 1) === 1 ? $match[0][1] : null;

    return substr($ci, $start, $next === null ? null : $next - $start);
}

it('DEPL-REQ-001: docs/deployment.md covers every step in order', function () {
    $doc = repoFile('docs/deployment.md');

    // Each item must appear after the previous one.
    $steps = [
        '## 1. Server requirements', 'PHP 8.2', 'pdo_mysql', 'MySQL 8.4', 'Node 20',
        '## 2. Build', 'composer install --no-dev --optimize-autoloader', 'npm ci', 'npm run build',
        '## 3. First-time setup', 'php artisan key:generate', 'php artisan migrate --force',
        '## 4. Every update', 'php artisan migrate --force', 'php artisan optimize', 'php artisan app:check-production',
        '## 5. Required environment variables',
        '## 6. Web root', '`public/`',
        '## 7. Writable directories', '`storage/`', '`bootstrap/cache/`',
        '## 8. No queue worker and no cron', 'queue:work', 'schedule:run',
    ];
    $offset = 0;
    foreach ($steps as $step) {
        $position = strpos($doc, $step, $offset);
        expect($position)->not->toBeFalse("'{$step}' appears after the previous step");
        $offset = $position + strlen($step);
    }

    foreach (ProductionChecks::REQUIRED_EXTENSIONS as $extension) {
        expect(deplDocSection('1. Server requirements'))->toContain($extension);
    }
});

it('DEPL-REQ-002: the variable list has no paid API key and the check table lists exactly the command keys', function () {
    $variables = deplDocSection('5. Required environment variables');
    preg_match_all('/^\| `([A-Z_]+)`(?:, `([A-Z_]+)`)*/m', $variables, $rows);

    expect($variables)->toContain('APP_KEY', 'DB_PASSWORD', 'SESSION_DRIVER', 'CACHE_STORE', 'TRUSTED_PROXIES')
        ->and($rows[1])->not->toBeEmpty()
        ->and($variables)->not->toMatch('/OPENAI|ANTHROPIC|GEMINI|MISTRAL|API_KEY|API_TOKEN|AWS_|STRIPE/');

    preg_match_all('/^\| `([a-z]+\.[a-z]+)` \|/m', deplDocSection('9. What `app:check-production` checks'), $keys);
    expect($keys[1])->toBe(ProductionChecks::KEYS);
});

it('DEPL-REQ-003: the public deployment files hold no real address, password or platform account', function (string $file) {
    $text = repoFile($file);

    preg_match_all('/\b\d{1,3}(?:\.\d{1,3}){3}\b/', $text, $ips);
    expect(array_unique($ips[0]))->each->toBe('127.0.0.1');

    preg_match_all('#https?://([^/\s:"\'`)>\]]+)#', $text, $urls);
    preg_match_all('/[\w.+-]+@([\w-]+(?:\.[\w-]+)+)/', $text, $emails);
    expect(array_diff([...$urls[1], ...$emails[1]], ['localhost', 'example.com', 'laravel.com']))->toBe([]);

    // KEY=value (dotenv, also commented) and KEY: value (YAML) for any *PASSWORD key.
    preg_match_all('/^[#\s]*([A-Z_]*PASSWORD)\s*[=:][ \t]*(.*)$/m', $text, $passwords, PREG_SET_ORDER);
    foreach ($passwords as [, $key, $value]) {
        if ($key === 'MYSQL_ALLOW_EMPTY_PASSWORD') {
            continue;
        }
        expect(trim($value))->toBeIn(['', 'null', '""', "''"], "{$key} in {$file} is empty");
    }

    expect($text)->not->toMatch('/\b(forge|vapor|heroku|vercel|netlify|railway|fly\.io|digitalocean|linode|cloudways|ploi|hostinger)\b/i')
        ->not->toMatch('/\b(ssh-rsa|ssh-ed25519|BEGIN [A-Z ]*PRIVATE KEY)\b/');
})->with(DEPL_PUBLIC_FILES);

it('DEPL-REQ-008: the mysql job runs migrations up, down, up and the suite on MySQL 8.4 without secrets', function () {
    $job = deplMysqlJob();

    expect($job)->toContain('image: mysql:8.4')
        ->toContain('MYSQL_ALLOW_EMPTY_PASSWORD')
        ->toContain('DB_CONNECTION: mysql');

    $offset = 0;
    foreach (['php artisan migrate --force', 'php artisan migrate:rollback --force', 'php artisan migrate --force', 'composer test'] as $command) {
        $position = strpos($job, $command, $offset);
        expect($position)->not->toBeFalse("'{$command}' runs in order in the mysql job");
        $offset = $position + strlen($command);
    }

    $ci = repoFile('.github/workflows/ci.yml');
    expect($ci)->not->toContain('secrets.')
        ->not->toMatch('/deploy/i')
        ->not->toMatch('/^\s*DB_PASSWORD\s*:\s*\S/m');
});

it('DEPL-REQ-015: .env.example keeps local defaults and lists the production values as comments', function () {
    $example = repoFile('.env.example');

    expect($example)->toMatch('/^DB_CONNECTION=sqlite$/m')
        ->toMatch('/^APP_KEY=$/m')
        ->toMatch('/^APP_ENV=local$/m');

    foreach ([
        '# APP_ENV=production',
        '# APP_DEBUG=false',
        '# APP_URL=https://',
        '# DB_CONNECTION=mysql',
        '# DB_HOST=',
        '# DB_PORT=',
        '# DB_DATABASE=',
        '# DB_USERNAME=',
        '# DB_PASSWORD=',
        '# SESSION_SECURE_COOKIE=true',
        '# TRUSTED_PROXIES=',
        '# LOG_LEVEL=',
    ] as $line) {
        expect($example)->toMatch('/^'.preg_quote($line, '/').'/m');
    }

    expect($example)->toMatch('/^# DB_PASSWORD=$/m');
});
