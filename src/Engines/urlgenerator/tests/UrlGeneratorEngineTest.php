<?php

declare(strict_types=1);

use Tavaan\Engines\Router\RouterEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngineFactory;
use Tavaan\Exception\Http\MissingRouteParams;
use Tavaan\Exception\Http\UnknownRoute;
use Tavaan\Exception\Http\UnknownRouteParam;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور UrlGenerator (موتور ۱۰۱، گروه ۷a).
 *
 * HIGH: registerRoute حذف شد — مسیرها از Router خوانده می‌شوند. route() پارامترها را
 * intersect می‌کند + rawurlencode؛ پارامتر ناقص/ناشناخته/اضافی استثنای typed می‌دهد.
 * to() query string می‌سازد؛ absolute() scheme+host بدون تزریق میزبان.
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $router = new RouterEngine();
        $router->add('GET', '/users/{id}/posts/{postId}', 'user.post');
        $router->add('GET', '/users', 'user.index');

        return [$router, new UrlGeneratorEngine($router)];
    };

    // متادیفکت: کارخانه با تزریق Router بدون TypeError سازنده می‌سازد.
    $t->run('UrlGenerator factory با Router بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $router = new RouterEngine();
        $e = UrlGeneratorEngineFactory::create($router);
        $t->assertInstanceOf(UrlGeneratorEngine::class, $e);
        $t->assertSame('engine.url-generator', $e->manifest()->id);
    });

    // مسیر معکوس با پارامترها.
    $t->run('UrlGenerator route با پارامترها URL درست می‌سازد', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $t->assertSame('/users/42/posts/7', $gen->route('user.post', ['id' => 42, 'postId' => 7]));
        $t->assertSame('/users', $gen->route('user.index'));
    });

    // پارامتر ناقص → MissingRouteParams.
    $t->run('UrlGenerator پارامتر ناقص MissingRouteParams پرتاب می‌کند', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $t->expectException(MissingRouteParams::class, static function () use ($gen): void {
            $gen->route('user.post', ['id' => 1]);
        }, 'postId غایب باید رد شود');
    });

    // نام ناشناخته → UnknownRoute.
    $t->run('UrlGenerator نام ناشناخته UnknownRoute پرتاب می‌کند', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $t->expectException(UnknownRoute::class, static function () use ($gen): void {
            $gen->route('nope');
        }, 'نام ناشناخته باید رد شود');
    });

    // پارامتر اضافه → UnknownRouteParam.
    $t->run('UrlGenerator پارامتر اضافه UnknownRouteParam پرتاب می‌کند', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $t->expectException(UnknownRouteParam::class, static function () use ($gen): void {
            $gen->route('user.post', ['id' => 1, 'postId' => 2, 'extra' => 3]);
        }, 'پارامتر اضافه باید رد شود');
    });

    // مقدار پارامتر با / رمزگذاری می‌شود (ضد تزریق مسیر).
    $t->run('UrlGenerator مقدار پارامتر با / رمزگذاری می‌شود (ضد تزریق مسیر)', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $url = $gen->route('user.post', ['id' => 'a/b', 'postId' => 7]);
        $t->assertSame('/users/a%2Fb/posts/7', $url, 'اسلش در مقدار باید rawurlencode شود');
    });

    // to() builds query string.
    $t->run('UrlGenerator to مسیر نسبی + query string می‌سازد', function () use ($t): void {
        $gen = new UrlGeneratorEngine(new RouterEngine());
        $t->assertSame('/search?q=hello&page=2', $gen->to('/search', ['q' => 'hello', 'page' => 2]));
        $t->assertSame('/plain', $gen->to('/plain'));
    });

    // absolute() prepends scheme+host (بدون تزریق میزبان خارجی).
    $t->run('UrlGenerator absolute scheme+host می‌سازد (بدون تزریق)', function () use ($t, $mk): void {
        [, $gen] = $mk();
        $url = $gen->absolute('user.index', [], 'app.example');
        $t->assertTrue(str_starts_with($url, 'http://app.example/users') || str_starts_with($url, 'https://app.example/users'), 'absolute باید scheme+host داشته باشد: ' . $url);
    });
};
