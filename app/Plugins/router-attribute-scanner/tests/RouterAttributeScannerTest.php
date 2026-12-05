<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner\Test;

use Tavaan\Plugins\RouterAttributeScanner\Attribute\Route;

/**
 * کنترلر نمونه برای آزمون پویشگر — دو مسیر اعلام‌شده و یک متد بدون ویژگی.
 */
final class SampleController
{
    #[Route('GET', '/home')]
    public function home(): string
    {
        return 'home';
    }

    #[Route('post', '/submit')]
    public function submit(): void
    {
    }

    public function noRoute(): void
    {
    }
}

return static function (\Tavaan\Tests\TestRunner $t): void {
    $t->run('RouterAttributeScanner بوت می‌شود', function () use ($t): void {
        $u = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create();
        $u->register();
        $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });

    $t->run('RouterAttributeScanner: مانیفست v0.2.0', function () use ($t): void {
        $m = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create()->manifest();
        $t->assertSame('plugin.router-attribute-scanner', $m->id);
        $t->assertSame('0.2.0', $m->version);
        $t->assertSame('پویشگر مسیر مبتنی بر ویژگی', $m->persianName);
    });

    $t->run('RouterAttributeScanner: استخراج مسیرها از SampleController', function () use ($t): void {
        $u = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create();
        $routes = $u->scan([SampleController::class]);
        $t->assertSame(2, count($routes));
        $home = $routes[0];
        $t->assertSame('GET', $home->method);
        $t->assertSame('/home', $home->path);
        $t->assertSame('home', $home->handlerMethod);
        $t->assertSame(SampleController::class, $home->handlerClass);
        $submit = $routes[1];
        $t->assertSame('POST', $submit->method);
        $t->assertSame('/submit', $submit->path);
    });

    $t->run('RouterAttributeScanner: متد HTTP نامعتبر رد می‌شود', function () use ($t): void {
        $t->expectException(
            \Tavaan\Plugins\RouterAttributeScanner\Exceptions\RouterAttributeScannerException::class,
            static function (): void {
                new Route('BOGUS', '/x');
            },
            'متد HTTP نامعتبر باید رد شود',
        );
    });

    $t->run('RouterAttributeScanner: کلاس ناموجود رد می‌شود', function () use ($t): void {
        $u = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create();
        $t->expectException(
            \Tavaan\Plugins\RouterAttributeScanner\Exceptions\RouterAttributeScannerException::class,
            static function () use ($u): void {
                $u->scan(['NoSuchClass_XYZ']);
            },
            'کلاس ناموجود باید رد شود',
        );
    });

    $t->run('RouterAttributeScanner: شمارش مسیرها', function () use ($t): void {
        $u = \Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory::create();
        $t->assertSame(2, $u->scanner()->count([SampleController::class]));
    });
};
