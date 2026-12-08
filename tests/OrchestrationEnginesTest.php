<?php

declare(strict_types=1);

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Coordination\ArchitectureCoordinator;
use Tavaan\Coordination\ManifestCoordinator;
use Tavaan\Coordination\ResourceCoordinator;
use Tavaan\Coordination\RuntimeCoordinator;
use Tavaan\Coordination\ServiceCoordinator;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine;
use Tavaan\Engines\Cli\CliArgs;
use Tavaan\Engines\Cli\CliEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Preload\PreloadEngine;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Engines\ServerPort\ServerPortEngine;
use Tavaan\Exception\CoordinatorException;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۱۰ — Orchestration.
 * DoD: هماهنگ‌کننده‌های معماری/سرویس/مانیفست/منابع/Runtime + Server Port/Preload/CLI/Webhook.
 */

return static function (TestRunner $t): void {
    // ۱) Architecture Coordinator: قاعدهٔ لایه در پشتهٔ واقعی برقرار است
    $t->run('هماهنگ‌کنندهٔ معماری قاعدهٔ وابستگی لایه‌ای پشته را تأیید می‌کند', function () use ($t): void {
        $stack = tavaanTestStack();
        $arch = new ArchitectureCoordinator($stack);
        $arch->coordinate(); // نباید استثنا بدهد
        $t->assertTrue(true, 'قاعدهٔ لایه در پشتهٔ واقعی برقرار است');
    });

    // ۲) Architecture Coordinator: نقض لایه را رد می‌کند
    $t->run('هماهنگ‌کنندهٔ معماری نقض لایه را با استثنا رد می‌کند', function () use ($t): void {
        $mk = static function (int $layer, array $deps): EngineContract {
            return new class($layer, $deps) implements EngineContract {
                private string $st = 'new';
                public function __construct(private int $l, private array $d)
                {
                }
                public function register(): void
                {
                    $this->st = 'registered';
                }
                public function boot(): void
                {
                    $this->st = 'booted';
                }
                public function shutdown(): void
                {
                    $this->st = 'shutdown';
                }
                public function state(): string
                {
                    return $this->st;
                }
                public function isHealthy(): bool
                {
                    return true;
                }
                public function manifest(): Manifest
                {
                    return new Manifest(id: 'fake.' . $this->l, version: '0.1.0', layer: $this->l, group: 'io', dependsOn: $this->d);
                }
            };
        };
        $bad = ['fake.a' => $mk(0, ['fake.b']), 'fake.b' => $mk(2, [])];
        $arch = new ArchitectureCoordinator($bad);
        $t->expectException(CoordinatorException::class, static function () use ($arch): void {
            $arch->coordinate();
        }, 'وابستگی لایهٔ ۰ به لایهٔ ۲ باید رد شود');
    });

    // ۳) Service Coordinator: ثبت و اعتبارسنجی
    $t->run('هماهنگ‌کنندهٔ سرویس ثبت و اعتبارسنجی می‌کند', function () use ($t): void {
        $s = new ServiceCoordinator();
        $s->register('cms', 'ServiceContract');
        $t->assertTrue($s->has('cms'));
        $t->assertSame(1, $s->count());
        $s->coordinate(); // بدون استثنا
    });

    // ۴) Manifest Coordinator: اعتبارسنجی کامل پشته (DoD #۳)
    $t->run('هماهنگ‌کنندهٔ مانیفست همهٔ مانیفست‌های پشته را معتبر می‌یابد', function () use ($t): void {
        $stack = tavaanTestStack();
        $mc = new ManifestCoordinator($stack);
        $mc->coordinate(); // نباید استثنا بدهد
        $t->assertTrue(true, 'همهٔ مانیفست‌ها معتبر و بدون چرخه‌اند');
    });

    // ۵) Resource Coordinator: حافظه زیر سقف
    $t->run('هماهنگ‌کنندهٔ منابع حافظه را زیر سقف نگه می‌دارد', function () use ($t): void {
        $r = new ResourceCoordinator(512);
        $t->assertTrue($r->usedMb() < $r->limitMb(), 'حافظهٔ مصرفی باید زیر سقف باشد');
        $r->coordinate(); // بدون استثنا
    });

    // ۶) Runtime Coordinator: موتورهای حیاتی + بوت (DoD #۴)
    $t->run('هماهنگ‌کنندهٔ Runtime موتورهای حیاتی را شناسایی و بوت را تأیید می‌کند', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $rt = new RuntimeCoordinator($stack);
        $vital = $rt->vitalEngines();
        $t->assertTrue($vital !== [], 'باید موتورهای حیاتی وجود داشته باشند');
        $rt->coordinate(); // همه boot شده‌اند → بدون استثنا
        $boot->shutdown();
    });

    // ۷) Server Port
    $t->run('موتور Server Port میزبان/پورت و دستور listen را ارائه می‌کند', function () use ($t): void {
        $sp = new ServerPortEngine('127.0.0.1', 8080);
        $t->assertSame('127.0.0.1', $sp->host());
        $t->assertSame(8080, $sp->port());
        $cmd = $sp->listen(__DIR__);
        $t->assertSame(['php', '-S', '127.0.0.1:8080', '-t', __DIR__], $cmd);
        $t->assertTrue(in_array('php', $cmd, true) && in_array('127.0.0.1:8080', $cmd, true));
    });

    // ۸) Preload
    $t->run('موتور Preload فهرست پیش‌بارگذاری و اسکریپت تولید می‌کند', function () use ($t): void {
        $p = new PreloadEngine();
        $p->add('Tavaan\Engines\ErrorHandler\ErrorHandler');
        $t->assertSame(['Tavaan\Engines\ErrorHandler\ErrorHandler'], $p->classes());
        $t->assertTrue(str_contains($p->script(), 'opcache_compile_file') || str_contains($p->script(), 'no classes'));
    });

    // ۹) CLI
    $t->run('موتور CLI دستورات را ثبت و اجرا می‌کند', function () use ($t): void {
        $cli = new CliEngine();
        $called = null;
        $cli->command('greet', static function (CliArgs $args) use (&$called): void {
            $called = $args;
        });
        $t->assertSame(0, $cli->run(['/app/bin/tavaan', 'greet', 'امیر']));
        $t->assertInstanceOf(CliArgs::class, $called);
        $t->assertSame(['امیر'], $called->positionals);
        $t->assertSame(2, $cli->run(['/app/bin/tavaan', 'unknown']), 'دستور ناشناخته باید کد ۲ بدهد');
    });

    // ۱۰) Webhook: امضا و راستی‌آزمایی
    $t->run('موتور Webhook با HMAC امضا و راستی‌آزمایی می‌کند', function () use ($t): void {
        $hashing = new HashingEngine();
        $secret = new SecretEngine();
        $secret->set('webhook.signing_key', 'secret-key');
        $w = new IntegrationWebhookEngine(null, $hashing, $secret);
        $sig = $w->sign('{"event":"order"}');
        $t->assertTrue($w->verify('{"event":"order"}', $sig));
        $t->assertFalse($w->verify('{"event":"order"}', 'bad-signature'));
        $t->assertFalse($w->verify('{"event":"tampered"}', $sig), 'بار دستکاری‌شده باید رد شود');
    });

    // ۱۱) بوت یکپارچهٔ پشتهٔ کامل گام ۱۰
    $t->run('بوت یکپارچهٔ پشتهٔ کامل با هماهنگ‌کننده‌ها و موتورهای سرور سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' مؤلفه‌ای باید سالم باشد');
        $boot->shutdown();
    });
};
