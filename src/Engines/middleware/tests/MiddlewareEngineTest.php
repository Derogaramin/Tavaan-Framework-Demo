<?php

declare(strict_types=1);

use Tavaan\Engines\Middleware\MiddlewareEngine;
use Tavaan\Engines\Middleware\MiddlewareEngineFactory;
use Tavaan\Engines\Middleware\MiddlewarePipe;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Response\ResponseEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Middleware (موتور ۴۰، گروه ۷a).
 *
 * pipeline: ترتیب قطعی پیازی (a-in,b-in,core,b-out,a-out)؛ short-circuit؛ mutation.
 * handleRequest: سطح HTTP نوع‌دار Request→Response. MiddlewarePipe VO. dependsOn [].
 */
return static function (TestRunner $t): void {
    $t->run('Middleware factory بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = MiddlewareEngineFactory::create();
        $t->assertInstanceOf(MiddlewareEngine::class, $e);
        $t->assertSame('engine.middleware', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn, 'phantom deps حذف شد');
    });

    // ترتیب قطعی پیازی: ۳ میان‌افزار (before A,B,C → after C,B,A).
    $t->run('Middleware ترتیب قطعی پیازی (before A,B,C → after C,B,A)', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $order = [];
        $result = $mw->pipeline(
            [
                static function ($p, $n) use (&$order): mixed {
                    $order[] = 'A-in';
                    $out = $n($p);
                    $order[] = 'A-out';
                    return $out;
                },
                static function ($p, $n) use (&$order): mixed {
                    $order[] = 'B-in';
                    $out = $n($p);
                    $order[] = 'B-out';
                    return $out;
                },
                static function ($p, $n) use (&$order): mixed {
                    $order[] = 'C-in';
                    $out = $n($p);
                    $order[] = 'C-out';
                    return $out;
                },
            ],
            static function ($p) use (&$order): mixed {
                $order[] = 'core';
                return 'R';
            },
            'x',
        );
        $t->assertSame(['A-in', 'B-in', 'C-in', 'core', 'C-out', 'B-out', 'A-out'], $order, 'ترتیب پیازی قطعی');
        $t->assertSame('R', $result);
    });

    // پیازی کامل با before/after.
    $t->run('Middleware قبل/بعد زنجیره کامل', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $result = $mw->pipeline(
            [
                static fn ($p, $n): mixed => 'A[' . $n($p) . ']',
                static fn ($p, $n): mixed => 'B[' . $n($p) . ']',
            ],
            static fn ($p): string => 'core(' . ($p ?? '') . ')',
            'data',
        );
        $t->assertSame('A[B[core(data)]]', $result);
    });

    // short-circuit: میان‌افزار دوم $next را فراخوانی نمی‌کند.
    $t->run('Middleware short-circuit (میان‌افزار $next را فراخوانی نمی‌کند)', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $coreCalled = false;
        $result = $mw->pipeline(
            [
                static fn ($p, $n): mixed => $n($p),
                static fn ($p, $n): mixed => 'blocked:' . ($p ?? ''),
                static fn ($p, $n): mixed => $n($p),
            ],
            static function ($p) use (&$coreCalled): string {
                $coreCalled = true;
                return 'core';
            },
            'x',
        );
        $t->assertSame('blocked:x', $result);
        $t->assertFalse($coreCalled, 'core نباید فراخوانی شود (short-circuit)');
    });

    // mutation payload در زنجیره.
    $t->run('Middleware mutation payload در زنجیره', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $result = $mw->pipeline(
            [
                static fn ($p, $n): mixed => $n($p . '+A'),
                static fn ($p, $n): mixed => $n($p . '+B'),
            ],
            static fn ($p): string => $p,
            'start',
        );
        $t->assertSame('start+A+B', $result);
    });

    // سطح HTTP نوع‌دار: handleRequest Request→Response.
    $t->run('Middleware handleRequest Request→Response round-trip', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $req = RequestEngine::create('GET', '/secret');
        $resp = $mw->handleRequest(
            $req,
            [
                static fn (RequestEngine $r, callable $next): ResponseEngine => $next($r)->withHeader('X-Mw', '1'),
            ],
            static fn (RequestEngine $r): ResponseEngine => ResponseEngine::make(200, 'ok'),
        );
        $t->assertInstanceOf(ResponseEngine::class, $resp);
        $t->assertSame(200, $resp->status());
        $t->assertSame('1', $resp->header('x-mw'));
    });

    // لیست میان‌افزار خالی (فقط هسته).
    $t->run('Middleware لیست خالی فقط هسته', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $result = $mw->pipeline([], static fn ($p): string => 'only-core:' . ($p ?? ''), 'z');
        $t->assertSame('only-core:z', $result);
    });

    // MiddlewarePipe VO.
    $t->run('MiddlewarePipe VO handle مستقل', function () use ($t): void {
        $pipe = new MiddlewarePipe(
            [
                static fn ($p, $n): mixed => $n($p) . '|wrap',
            ],
            static fn ($p): string => 'core:' . ($p ?? ''),
        );
        $t->assertSame('core:y|wrap', $pipe->handle('y'));
    });
};
