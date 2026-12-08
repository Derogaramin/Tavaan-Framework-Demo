<?php

declare(strict_types=1);

use Tavaan\Engines\Config;
use Tavaan\Engines\ServerPort\BindAddress;
use Tavaan\Engines\ServerPort\PortAllocation;
use Tavaan\Engines\ServerPort\ServerPortEngine;
use Tavaan\Engines\ServerPort\ServerPortEngineFactory;
use Tavaan\Engines\ServerPort\Exceptions\ServerPortEngineException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور ServerPort (موتور ۷۴، گروه ۱۰).
 *
 * پوشش CRITICAL: listen() آرایه-command برمی‌گرداند (نه رشتهٔ شل) تا docroot
 * خطرناک (`public; rm -rf /`) verbatim به‌عنوان آرگومان تک برسد. HIGH: رد پورت
 * ممتاز (<1024) مگر server.allow_privileged=true؛ رد بستن عمومی (0.0.0.0) مگر
 * server.bind_public=true؛ findFree با socket_bind واقعی (SO_REUSEADDR) و بستن
 * بدون نشت. بدون exec/shell_exec در کد موتور (grep).
 */

return static function (TestRunner $t): void {
    $mk = static function (?string $host = null, ?int $port = null, ?Config $cfg = null): ServerPortEngine {
        return ServerPortEngineFactory::create($host, $port, $cfg);
    };

    // کارخانه.
    $t->run('ServerPort factory با defaults سازنده می‌سازد', function () use ($t, $mk): void {
        $e = $mk();
        $t->assertInstanceOf(ServerPortEngine::class, $e);
        $t->assertSame('engine.server-port', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
        $t->assertSame('127.0.0.1', $e->host());
        $t->assertSame(8000, $e->port());
    });

    // CRITICAL: listen آرایه-command، docroot خطرناک verbatim.
    $t->run('ServerPort CRITICAL listen(): آرایه-command، docroot "; rm -rf / verbatim', function () use ($t, $mk): void {
        $e = $mk();
        $cmd = $e->listen('public; rm -rf /');
        $t->assertSame(['php', '-S', '127.0.0.1:8000', '-t', 'public; rm -rf /'], $cmd);
        // تأیید: هیچ جداساز شل در خروجی نیست — docroot یک آرگومان تک است.
        $t->assertSame('public; rm -rf /', $cmd[4]);
        $t->assertFalse(str_contains(implode(' ', $cmd), '&&'));
    });

    // HIGH: پورت ممتاز رد مگر allow_privileged.
    $t->run('ServerPort HIGH privileged: port=80 رد، با allow_privileged مجاز', function () use ($t, $mk): void {
        $e = $mk(null, 80);
        $t->expectException(ServerPortEngineException::class, static function () use ($e): void {
            $e->listen('public');
        });
        $cfg = new Config();
        $cfg->set('server.allow_privileged', true);
        $allowed = $mk(null, 80, $cfg);
        $t->assertSame(['php', '-S', '127.0.0.1:80', '-t', 'public'], $allowed->listen('public'));
    });

    // HIGH: بستن عمومی رد مگر bind_public.
    $t->run('ServerPort HIGH bind-public: 0.0.0.0 رد، با bind_public مجاز', function () use ($t, $mk): void {
        $e = $mk('0.0.0.0', 8000);
        $t->expectException(ServerPortEngineException::class, static function () use ($e): void {
            $e->listen('public');
        });
        $cfg = new Config();
        $cfg->set('server.bind_public', true);
        $allowed = $mk('0.0.0.0', 8000, $cfg);
        $t->assertSame(['php', '-S', '0.0.0.0:8000', '-t', 'public'], $allowed->listen('public'));
    });

    // findFree با socket_bind واقعی، بسته‌شدن بدون نشت.
    $t->run('ServerPort HIGH findFree: پورتی که socket_bind موفق بود برمی‌گردد و سوکت بسته می‌شود', function () use ($t, $mk): void {
        $e = $mk();
        $alloc = $e->findFree(8800, 8900);
        $t->assertInstanceOf(PortAllocation::class, $alloc);
        $t->assertTrue($alloc->bound, 'بستن موفق');
        $t->assertTrue($alloc->port >= 8800 && $alloc->port <= 8900, 'پورت در بازه');
        $t->assertTrue($alloc->socketResourceId === -1, 'سوکت بسته‌شده (no leak)');
        // پورت را خودمان اشغال می‌کنیم → findFree باید رد شود و بعدی را برگرداند.
        $occupy = @socket_create(\AF_INET, \SOCK_STREAM, \SOL_TCP);
        @socket_set_option($occupy, \SOL_SOCKET, \SO_REUSEADDR, 1);
        @socket_bind($occupy, '127.0.0.1', $alloc->port);
        @socket_listen($occupy);
        $next = $e->findFree($alloc->port, $alloc->port + 5);
        $t->assertTrue($next->bound, 'پورت بعدی گرفته شد');
        $t->assertTrue($next->port !== $alloc->port, 'پورت اشغالی رد شد');
        @socket_close($occupy);
    });

    // BindAddress VO.
    $t->run('ServerPort BindAddress VO: scope loopback/private/public', function () use ($t): void {
        $t->assertSame(BindAddress::SCOPE_LOOPBACK, (new BindAddress('127.0.0.1'))->scope());
        $t->assertSame(BindAddress::SCOPE_LOOPBACK, (new BindAddress('localhost'))->scope());
        $t->assertSame(BindAddress::SCOPE_LOOPBACK, (new BindAddress('::1'))->scope());
        $t->assertSame(BindAddress::SCOPE_PUBLIC, (new BindAddress('0.0.0.0'))->scope());
        $t->assertSame(BindAddress::SCOPE_PUBLIC, (new BindAddress('8.8.8.8'))->scope());
        $t->assertSame(BindAddress::SCOPE_PRIVATE, (new BindAddress('192.168.1.1'))->scope());
        $t->assertTrue((new BindAddress('127.0.0.1'))->isLoopback());
        $t->assertTrue((new BindAddress('0.0.0.0'))->isPublic());
    });

    // isHealthyCheck: port=0/80 → ناسالم.
    $t->run('ServerPort isHealthyCheck: port=80 ناسالم، port=8000 سالم', function () use ($t, $mk): void {
        $e = $mk();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy(), 'پورت 8000 لوکال‌بک سالم');
        $e->shutdown();
        $bad = $mk(null, 80);
        $bad->register();
        $bad->boot();
        $t->assertFalse($bad->isHealthy(), 'پورت ممتاز ناسالم');
        $bad->shutdown();
    });

    // امنیت: بدون exec/shell_exec در کد موتور.
    $t->run('ServerPort امنیت: بدون exec/shell_exec/system/passthru در موتور (grep)', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/ServerPortEngine.php');
        $t->assertFalse(str_contains($src, 'exec('), 'نباید exec داشته باشد');
        $t->assertFalse(str_contains($src, 'shell_exec('), 'نباید shell_exec داشته باشد');
        $t->assertFalse(str_contains($src, 'system('), 'نباید system داشته باشد');
        $t->assertFalse(str_contains($src, 'passthru('), 'نباید passthru داشته باشد');
        $t->assertFalse(str_contains($src, 'sprintf('), 'نباید sprintf شل-رشته بسازد');
    });
};
