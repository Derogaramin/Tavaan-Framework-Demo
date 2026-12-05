<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner\Test;

use Tavaan\Plugins\RouterAttributeScanner\Attribute\Route;

/** کنترلر نمونه برای آزمون ثبت مسیر از ویژگی. */
final class RegistrarSampleController
{
    #[Route('GET', '/reg/home')]
    public function home(): string
    {
        return 'ok';
    }

    #[Route('GET', '/reg/about')]
    public function about(): string
    {
        return 'about';
    }
}

return static function (\Tavaan\Tests\TestRunner $t): void {
    $t->run('RouteRegistrar: ثبت ۶ مسیر اولیه + شمارش', function () use ($t): void {
        $router = new \Tavaan\Engines\Router\RouterEngine();
        $router->register();
        $router->boot();
        $reg = new \Tavaan\Plugins\RouterAttributeScanner\RouteRegistrar($router);
        $reg->registerDefaults();
        $t->assertSame(6, $reg->routeCount());
        $t->assertSame(6, count($reg->registeredRoutes()));
    });

    $t->run('RouteRegistrar: تطبیق مسیر با پارامتر {slug}', function () use ($t): void {
        $router = new \Tavaan\Engines\Router\RouterEngine();
        $router->register();
        $router->boot();
        $reg = new \Tavaan\Plugins\RouterAttributeScanner\RouteRegistrar($router);
        $reg->registerDefaults();

        $home = $router->match('GET', '/');
        $t->assertTrue($home !== null);
        $t->assertSame('home', $home['name']);

        $post = $router->match('GET', '/posts/hello-world');
        $t->assertTrue($post !== null);
        $t->assertSame('posts.show', $post['name']);
        $t->assertSame('hello-world', $post['params']['slug']);

        $t->assertTrue($router->match('GET', '/nope') === null, 'مسیر ناموجود باید null باشد');
    });

    $t->run('RouteRegistrar: ثبت از ویژگی‌های #[Route]', function () use ($t): void {
        $scanner = new \Tavaan\Plugins\RouterAttributeScanner\RouteScanner(\Tavaan\Plugins\RouterAttributeScanner\Attribute\Route::class);
        $router = new \Tavaan\Engines\Router\RouterEngine();
        $router->register();
        $router->boot();
        $reg = new \Tavaan\Plugins\RouterAttributeScanner\RouteRegistrar($router, $scanner);

        $added = $reg->registerFromAttributes([RegistrarSampleController::class]);
        $t->assertSame(2, $added);
        $t->assertTrue($router->match('GET', '/reg/home') !== null);
        $t->assertTrue($router->match('GET', '/reg/about') !== null);
    });

    $t->run('RouteRegistrar: از پلاگین با registrar() قابل‌دسترس است', function () use ($t): void {
        $plugin = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create();
        $reg = $plugin->registrar();
        $reg->registerDefaults();
        $t->assertSame(6, $reg->routeCount());
        $t->assertTrue($reg->router() instanceof \Tavaan\Engines\Router\RouterEngine);
    });
};
