<?php

declare(strict_types=1);

use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Router\RouterEngine;
use Tavaan\Engines\Router\RouterEngineFactory;
use Tavaan\Exception\Http\MethodNotAllowed;
use Tavaan\Exception\Http\NotFound;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Router (موتور ۴۱، گروه ۷a).
 *
 * MEDIUM: preg_quote اجزای تحتلفی (./?/# دقیقاً تطبیق)؛ پارامتر با کلاس منفی‌شده.
 * ۴۰۴ vs ۴۰۵ تمایز؛ ریجکس سفارشی {id:[0-9]+}؛ routes()/named() accessor؛ group prefix.
 */
return static function (TestRunner $t): void {
    $t->run('Router factory بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = RouterEngineFactory::create();
        $t->assertInstanceOf(RouterEngine::class, $e);
        $t->assertSame('engine.router', $e->manifest()->id);
    });

    // استخراج پارامتر {id}.
    $t->run('Router استخراج پارامتر {id}', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/users/{id}', 'user.show');
        $m = $r->dispatch('GET', '/users/42');
        $t->assertSame('user.show', $m['name']);
        $t->assertSame(['id' => '42'], $m['params']);
    });

    // preg_quote regression: ./?/# تحتلفی دقیقاً تطبیق.
    $t->run('Router preg_quote: . ? # دقیقاً تطبیق (رگرسیون تزریق)', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/search.json', 'search.json');
        $r->add('GET', '/page/{slug}.html', 'page.html');
        $t->assertNull($r->match('GET', '/searchXjson'), '. باید تحتلفی باشد');
        $t->assertNull($r->match('GET', '/search/json'));
        $t->assertSame('search.json', $r->dispatch('GET', '/search.json')['name']);
        $m = $r->dispatch('GET', '/page/hello.html');
        $t->assertSame(['slug' => 'hello'], $m['params']);
    });

    // ۴۰۵ روی روش نادرست.
    $t->run('Router ۴۰۵ روی روش نادرست (MethodNotAllowed)', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/users', 'user.index');
        $t->expectException(MethodNotAllowed::class, static function () use ($r): void {
            $r->dispatch('DELETE', '/users');
        }, 'روش نادرست باید ۴۰۵ بدهد');
    });

    // ۴۰۴ روی مسیر ناشناخته.
    $t->run('Router ۴۰۴ روی مسیر ناشناخته (NotFound)', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/users', 'user.index');
        $t->expectException(NotFound::class, static function () use ($r): void {
            $r->dispatch('GET', '/nowhere');
        }, 'مسیر ناشناخته باید ۴۰۴ بدهد');
    });

    // چند پارامتر.
    $t->run('Router چند پارامتر', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/users/{id}/posts/{postId}', 'user.post');
        $m = $r->dispatch('GET', '/users/42/posts/7');
        $t->assertSame(['id' => '42', 'postId' => '7'], $m['params']);
    });

    // ریجکس سفارشی {id:[0-9]+}.
    $t->run('Router ریجکس سفارشی {id:[0-9]+}', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/posts/{id:[0-9]+}', 'post.show');
        $t->assertSame('post.show', $r->dispatch('GET', '/posts/123')['name']);
        $t->expectException(NotFound::class, static function () use ($r): void {
            $r->dispatch('GET', '/posts/abc');
        }, 'غیرعددی باید ۴۰۴ بدهد');
    });

    // routes()/named() accessor.
    $t->run('Router routes/named accessor', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/a', 'a');
        $r->add('POST', '/b', 'b');
        $t->assertSame(2, $r->routeCount());
        $t->assertSame(2, count($r->routes()));
        $t->assertSame('a', $r->named('a')->name);
        $t->assertSame([], $r->named('a')->params, '/a بدون پارامتر است');
        $t->assertNull($r->named('nope'));
    });

    // group prefix.
    $t->run('Router group prefix', function () use ($t): void {
        $r = new RouterEngine();
        $r->group('/api', function (\Closure $add): void {
            $add('GET', '/users', 'api.users');
            $add('GET', '/posts/{id}', 'api.posts');
        });
        $t->assertSame('api.users', $r->dispatch('GET', '/api/users')['name']);
        $t->assertSame(['id' => '5'], $r->dispatch('GET', '/api/posts/5')['params']);
    });

    // dispatchRequest(Request).
    $t->run('Router dispatchRequest از Request می‌خواند', function () use ($t): void {
        $r = new RouterEngine();
        $r->add('GET', '/users/{id}', 'user.show');
        $req = RequestEngine::create('GET', '/users/99');
        $m = $r->dispatchRequest($req);
        $t->assertSame(['id' => '99'], $m['params']);
    });
};
