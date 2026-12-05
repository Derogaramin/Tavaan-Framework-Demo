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

    // ۵) درایور کش فایل: رفت‌وبرگشت واقعی روی FileEngine
    $t->run('درایور کش فایل set/get/has/delete/flush روی FileEngine را رعایت می‌کند', function () use ($t): void {
        $file = new \Tavaan\Engines\Io\FileEngine();
        $tmp = sys_get_temp_dir() . '/tavaan-cache-file-' . bin2hex(random_bytes(4));
        $file->useRoot($tmp);
        $file->register();
        $file->boot();
        $d = new \Tavaan\Engines\Cache\FileCacheDriverEngine($file);
        $d->register();
        $d->boot();
        $d->set('user:1', ['name' => 'امیر'], 60);
        $t->assertTrue($d->has('user:1'));
        $got = $d->get('user:1');
        $t->assertSame('امیر', $got['name'] ?? null);
        $d->delete('user:1');
        $t->assertFalse($d->has('user:1'));
        $d->set('a', '1', 60);
        $d->set('b', '2', 60);
        $d->flush();
        $t->assertFalse($d->has('a'));
        $t->assertFalse($d->has('b'));
        $d->shutdown();
        $file->shutdown();
        array_map('unlink', glob($tmp . '/cache/*') ?: []);
        @rmdir($tmp . '/cache');
        @rmdir($tmp);
    });

    // ۶) درایور کش APCu: در نبود backend با استثنای Cache شکست می‌خورد (graceful)
    $t->run('درایور کش APCu در نبود backend با استثنای Cache شکست می‌خورد', function () use ($t): void {
        $d = new \Tavaan\Engines\Cache\ApcuCacheDriverEngine();
        $d->register();
        $d->boot();
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $d->set('k', 'v', 60);
            $t->assertSame('v', $d->get('k'));
            $d->delete('k');
            $t->assertFalse($d->has('k'));
        } else {
            $t->expectException(\Tavaan\Exception\Infrastructure\Cache::class, static function () use ($d): void {
                $d->set('k', 'v', 60);
            }, 'نبود APCu باید استثنای نوع‌دار Cache بدهد');
        }
        $d->shutdown();
    });

    // ۷) درایور کش Redis (full profile): نبود سرور → استثنای Cache
    $t->run('درایور کش Redis در نبود سرور با استثنای Cache شکست می‌خورد', function () use ($t): void {
        $d = new \Tavaan\Engines\Cache\RedisCacheDriverEngine('127.0.0.1', 16379);
        $d->register();
        $d->boot();
        $t->expectException(\Tavaan\Exception\Infrastructure\Cache::class, static function () use ($d): void {
            $d->set('k', 'v', 60);
        }, 'نبود سرور Redis باید استثنای نوع‌دار Cache بدهد');
        $d->shutdown();
    });
};
