<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Fixture\FixtureEngine;
use Tavaan\Engines\Fixture\FixtureEngineFactory;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpClientEngine;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine;
use Tavaan\Engines\IntegrationWebhook\WebhookScheme;
use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;
use Tavaan\Engines\Mock\MockEngine;
use Tavaan\Engines\Mock\MockEngineFactory;
use Tavaan\Engines\Mock\Exceptions\MockEngineException;
use Tavaan\Engines\Preload\PreloadEngine;
use Tavaan\Engines\Preload\PreloadEngineFactory;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Engines\ServerPort\ServerPortEngine;
use Tavaan\Engines\ServerPort\Exceptions\ServerPortEngineException;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست یکپارچهٔ امنیتی گروه ۱۰ — Testing/Server/Integration.
 *
 * مدل‌سازی شده بر IoSecurityEdgeCasesTest + PersistenceSqlSafetyTest. مسیرهای
 * امنیتی-حیاتی ۵ موتور را پوشش می‌دهد: IntegrationWebhook (SSRF + replay + scheme)؛
 * ServerPort (command-array + privileged-port)؛ Preload (PathGuard)؛ Mock (test-only
 * guard)؛ Fixture (PathGuard + SQL-safe + teardown rollback).
 */

return static function (TestRunner $t): void {
    // ───────── IntegrationWebhook: SSRF + replay + scheme ─────────
    $t->run('Group10 Webhook: ارسال به metadata/loopback مسدود (SSRF) + https-only', function () use ($t): void {
        $hashing = new HashingEngine();
        $secret = new SecretEngine();
        $secret->set('webhook.signing_key', 'k');
        $e = new IntegrationWebhookEngine(new HttpClientEngine(), $hashing, $secret, new ClockEngine());
        // لایهٔ اول: WebhookUrl::validate (DOC-FOLLOWUP-023) — رد در سطح URL، قبل از transport؛
        // لایهٔ دوم: NetworkGuard در HttpTransport در زمان اتصال.
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('https://169.254.169.254/', '{}');
        }, 'metadata IP مسدود (URL-layer)');
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('https://127.0.0.1:6379/', '{}');
        }, 'loopback مسدود (URL-layer)');
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('http://example.com/', '{}');
        }, 'http رد (https-only)');
    });

    $t->run('Group10 Webhook: ضد-replay با nonce (Stripe) + راز مفقود → ConfigNotFound', function () use ($t): void {
        $hashing = new HashingEngine();
        $secret = new SecretEngine();
        $secret->set('webhook.signing_key', 'k');
        $clock = new ClockEngine();
        $cache = new CacheEngine();
        $e = new IntegrationWebhookEngine(null, $hashing, $secret, $clock, $cache);
        $body = '{"e":"c"}';
        $ts = $clock->timestamp();
        $mac = hash_hmac('sha256', $ts . '.' . $body, 'k');
        $header = ['Stripe-Signature' => 't=' . $ts . ',v1=' . $mac];
        $first = $e->verifySigned($body, $header, null, WebhookScheme::Stripe);
        $t->assertTrue($first->verified);
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e, $body, $header): void {
            $e->verifySigned($body, $header, null, WebhookScheme::Stripe);
        }, 'replay شناسایی شود');
        // راز مفقود → ConfigNotFound.
        $empty = new IntegrationWebhookEngine(null, $hashing, new SecretEngine(), $clock);
        $t->expectException(ConfigNotFound::class, static function () use ($empty): void {
            $empty->sign('x');
        });
    });

    // ───────── ServerPort: command-array + privileged-port ─────────
    $t->run('Group10 ServerPort: listen آرایه-command (نه شل) + privileged رد', function () use ($t): void {
        $sp = new ServerPortEngine('127.0.0.1', 8000);
        $cmd = $sp->listen('public; rm -rf /');
        $t->assertSame(['php', '-S', '127.0.0.1:8000', '-t', 'public; rm -rf /'], $cmd, 'docroot آرگومان تک verbatim');
        $privileged = new ServerPortEngine('127.0.0.1', 80);
        $t->expectException(ServerPortEngineException::class, static function () use ($privileged): void {
            $privileged->listen('public');
        }, 'پورت ممتاز رد');
        $cfg = new Config();
        $cfg->set('server.allow_privileged', true);
        $allowed = new ServerPortEngine('127.0.0.1', 80, $cfg);
        $t->assertSame(['php', '-S', '127.0.0.1:80', '-t', 'public'], $allowed->listen('public'), 'با allow_privileged مجاز');
    });

    // ───────── Preload: PathGuard ─────────
    $t->run('Group10 Preload: فهرست منجمد از Config + PathGuard (خروج ریشه رد)', function () use ($t): void {
        $root = sys_get_temp_dir() . '/tavaan-g10-pre-' . bin2hex(random_bytes(3));
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $cfg = new Config();
        $cfg->set('preload.classes', [\Tavaan\Engines\Hashing\HashingEngine::class]);
        $e = PreloadEngineFactory::create($cfg, $file);
        $t->expectException(PathTraversal::class, static function () use ($e): void {
            $e->loadFromConfig();
        }, 'کلاس خارج ریشه → PathTraversal');
        $file->shutdown();
    });

    // ───────── Mock: test-only guard ─────────
    $t->run('Group10 Mock: دروازهٔ فقط-تست (boot در تولید رد)', function () use ($t): void {
        $prev = getenv('APP_ENV');
        try {
            putenv('APP_ENV=production');
            $e = MockEngineFactory::create();
            $e->register();
            $t->expectException(MockEngineException::class, static function () use ($e): void {
                $e->boot();
            }, 'بوت در تولید رد');
            putenv('APP_ENV=test');
            $e2 = MockEngineFactory::create();
            $e2->register();
            $e2->boot();
            $t->assertSame('booted', $e2->state());
            $e2->shutdown();
        } finally {
            putenv('APP_ENV=' . (string) $prev);
        }
    });

    // ───────── Fixture: PathGuard + SQL-safe + teardown rollback ─────────
    $t->run('Group10 Fixture: PathGuard + seeding SQL-safe + teardown rollback', function () use ($t): void {
        $root = sys_get_temp_dir() . '/tavaan-g10-fix-' . bin2hex(random_bytes(3));
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $f = FixtureEngineFactory::create($file);
        $t->expectException(PathTraversal::class, static function () use ($f): void {
            $f->load('../../etc/passwd');
        }, 'traversal رد');

        // SQL-safe seeding + teardown rollback.
        $dbPath = sys_get_temp_dir() . '/tavaan-g10-fix-db-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->connect($dbPath);
        $db->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $txn = new TransactionEngine($db);
        $fDb = FixtureEngineFactory::create(null, $db, $txn);
        $set = $fDb->fromRows('u', 'users', [['id' => 1, 'name' => "'; DROP TABLE users; --"]]);
        $fDb->seed('users', $set);
        $rows = $db->query('SELECT name FROM users WHERE id = 1');
        $t->assertSame("'; DROP TABLE users; --", $rows[0]['name'], 'مقدار خطرناک literal');
        $t->assertSame(1, count($db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")), 'جدول حذف نشده (no SQLi)');
        $fDb->teardown();
        $t->assertSame(0, count($db->query('SELECT * FROM users')), 'rollback ردیف‌ها را حذف کرد');
        @unlink($dbPath);
        $file->shutdown();
    });
};
