<?php

declare(strict_types=1);

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Engines\Cache\MemoryCacheDriverEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۸ — Cache، Queue، Event.
 *
 * هر قدم اتمیک با شواهد سبز بسته می‌شود؛ این پوشه به‌تدریج با موتورهای
 * گام ۸ رشد می‌کند (DoD: چنددرایوره + fallback، صف/کارگر با retry، Event Bus با ترتیب).
 */

return static function (TestRunner $t): void {
    // ۱) درایور حافظه: set/get/has/delete/flush + انقضا
    $t->run('درایور کش حافظه set/get/has/delete/flush و انقضای TTL را رعایت می‌کند', function () use ($t): void {
        $d = new MemoryCacheDriverEngine();
        $d->register();
        $d->boot();
        $d->set('k', 'v', 300);
        $t->assertTrue($d->has('k'));
        $t->assertSame('v', $d->get('k'));
        $d->set('exp', 'v', -1); // TTL منفی → منقضی
        $t->assertFalse($d->has('exp'), 'TTL منفی باید بلافاصله منقضی شود');
        $d->delete('k');
        $t->assertFalse($d->has('k'));
        $d->flush();
        $t->assertFalse($d->has('k'));
        $d->shutdown();
    });

    // ۲) CacheEngine با درایور پیش‌فرض (حافظه): رفت‌وبرگشت + آمار
    $t->run('موتور Cache با درایور پیش‌فرض رفت‌وبرگشت و آمار دارد', function () use ($t): void {
        $c = new CacheEngine();
        $c->register();
        $c->boot();
        $c->set('name', 'Tavaan', 60);
        $t->assertSame('Tavaan', $c->get('name'));
        $t->assertTrue($c->has('name'));
        $t->assertSame(null, $c->get('missing'));
        $stats = $c->stats();
        $t->assertTrue($stats['hits'] >= 1, 'باید حداقل یک hit ثبت شود');
        $t->assertTrue($stats['misses'] >= 1, 'باید حداقل یک miss ثبت شود');
        $c->flush();
        $t->assertFalse($c->has('name'));
        $c->shutdown();
    });

    // ۳) fallback: شکست درایور اول → درایور دوم (DoD گام ۸: چنددرایوره + fallback)
    $t->run('Cache با fallback هنگام شکست درایور اول به درایور دوم می‌رود', function () use ($t): void {
        $broken = new class implements CacheDriverContract {
            public function set(string $key, mixed $value, int $ttlSeconds = 300): void
            {
                throw new \RuntimeException('down');
            }
            public function get(string $key): mixed
            {
                throw new \RuntimeException('down');
            }
            public function has(string $key): bool
            {
                throw new \RuntimeException('down');
            }
            public function delete(string $key): void
            {
                throw new \RuntimeException('down');
            }
            public function flush(): void
            {
                throw new \RuntimeException('down');
            }
        };
        $memory = new MemoryCacheDriverEngine();
        $c = new CacheEngine($broken, $memory); // primary broken، fallback memory
        $c->register();
        $c->boot();
        $c->set('k', 'v', 60); // write-through: broken fails (ignored)، memory succeeds
        $t->assertSame('v', $c->get('k'), 'باید از fallback خوانده شود');
        $c->shutdown();
    });

    // ۴) بوت یکپارچهٔ پشته با درایور کش حافظه
    $t->run('بوت یکپارچهٔ پشته با درایور کش حافظه سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });
};
