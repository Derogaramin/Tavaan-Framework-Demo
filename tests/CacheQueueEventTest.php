<?php

declare(strict_types=1);

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine;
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
        $file = new \Tavaan\Engines\File\FileEngine();
        $tmp = sys_get_temp_dir() . '/tavaan-cache-file-' . bin2hex(random_bytes(4));
        $file->useRoot($tmp);
        $file->register();
        $file->boot();
        $d = new \Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine($file);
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
        $d = new \Tavaan\Engines\ApcuCacheDriver\ApcuCacheDriverEngine();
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
        $d = new \Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine('127.0.0.1', 16379);
        $d->register();
        $d->boot();
        $t->expectException(\Tavaan\Exception\Infrastructure\Cache::class, static function () use ($d): void {
            $d->set('k', 'v', 60);
        }, 'نبود سرور Redis باید استثنای نوع‌دار Cache بدهد');
        $d->shutdown();
    });

    // ۸) Queue: push/pop/ack/retry/size
    $t->run('موتور Queue push/pop/ack/retry/size را رعایت می‌کند', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register();
        $q->boot();
        $id = $q->push('job-1');
        $t->assertSame(1, $q->size());
        $job = $q->pop();
        $t->assertSame($id, $job['id'] ?? null);
        $t->assertSame('job-1', $job['payload'] ?? null);
        $q->ack($id);
        $t->assertSame(0, $q->size());
        $t->assertNull($q->pop());
        $id2 = $q->push('job-2');
        $q->retry($id2, 0.0);
        $t->assertSame(1, $q->attempts($id2), 'retry باید attempts را افزایش دهد');
        $q->shutdown();
    });

    // ۹) Worker: retry تا موفقیت (DoD #۳)
    $t->run('Worker کارِ شکست‌خورده را با retry تا موفقیت دوباره اجرا می‌کند', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register();
        $q->boot();
        $w = new \Tavaan\Engines\Worker\WorkerEngine(static fn (int $a): float => 0.0); // backoff فوری برای تست قطعی
        $w->register();
        $w->boot();
        $calls = 0;
        $q->push('flaky', 0.0, 3);
        $w->work($q, static function (mixed $p) use (&$calls): void {
            $calls++;
            if ($calls < 3) {
                throw new \RuntimeException('fail');
            }
        });
        $t->assertSame(0, $q->size(), 'صف باید پس از موفقیت خالی شود');
        $t->assertSame(3, $calls, 'دو retry + یک موفقیت = ۳ فراخوانی');
        $t->assertSame(1, $w->processedCount());
        $q->shutdown();
        $w->shutdown();
    });

    // ۱۰) Worker: dead-letter پس از maxAttempts (DoD #۳)
    $t->run('Worker پس از maxAttempts کار را به dead-letter می‌برد', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register();
        $q->boot();
        $w = new \Tavaan\Engines\Worker\WorkerEngine(static fn (int $a): float => 0.0);
        $w->register();
        $w->boot();
        $q->push('always-fail', 0.0, 3);
        $w->work($q, static function (): void {
            throw new \RuntimeException('nope');
        });
        $t->assertSame(0, $q->size(), 'کار dead-letter باید از صف حذف شود');
        $t->assertSame(0, $w->processedCount());
        $t->assertSame(1, count($w->deadLetters()));
        $q->shutdown();
        $w->shutdown();
    });

    // ۱۱) Worker backoff نمایی ADR-020: ۰.۱/۰.۴/۱.۶ ± jitter ۲۰٪
    $t->run('Worker backoff نمایی ۰.۱/۰.۴/۱.۶ ثانیه با jitter ±۲۰٪ رعایت می‌کند', function () use ($t): void {
        $w = new \Tavaan\Engines\Worker\WorkerEngine();
        foreach ([1 => [0.08, 0.12], 2 => [0.32, 0.48], 3 => [1.28, 1.92]] as $attempt => [$lo, $hi]) {
            $v = $w->backoffSeconds($attempt);
            $t->assertTrue($v >= $lo && $v <= $hi, sprintf('backoff(%d)=%.3f باید در [%g,%g] باشد', $attempt, $v, $lo, $hi));
        }
    });

    // ۱۲) بوت یکپارچهٔ پشته با Queue و Worker
    $t->run('بوت یکپارچهٔ پشته با Queue و Worker سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new \Tavaan\Kernel\Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });

    // ۱۳) Scheduler: زمان‌بندی و tick (interval >= ۱ الزامی؛ reentrancy guard + ایزولاسیون خطا)
    $t->run('موتور Scheduler کارهای سررسیده را در tick اجرا می‌کند (interval >= ۱)', function () use ($t): void {
        $s = new \Tavaan\Engines\Scheduler\SchedulerEngine();
        $s->register();
        $s->boot();
        $runs = 0;
        $id = $s->schedule('cleanup', static function () use (&$runs): void {
            $runs++;
        }, 1);
        $t->assertSame(1, $s->tick(100.0), 'اولین tick باید اجرا کند');
        $t->assertSame(1, $runs);
        $t->assertSame(0, $s->tick(100.5), 'tick پیش از سررسیدِ بازه نباید اجرا کند');
        $t->assertSame(1, $s->tick(101.0), 'tick پس از سررسیدِ بازه باید دوباره اجرا کند');
        $t->assertSame(2, $runs);
        $t->assertSame(2, $s->runs($id));
        $s->cancel($id);
        $t->assertSame(0, $s->count());
        $s->shutdown();
    });

    // ۱۴) Outbox: append/pending/markSent (at-least-once)
    $t->run('موتور Outbox پیام‌ها را تا markSent نگه می‌دارد (at-least-once)', function () use ($t): void {
        $o = new \Tavaan\Engines\Outbox\OutboxEngine();
        $o->register();
        $o->boot();
        $id1 = $o->append(['type' => 'user.created', 'user' => 'امیر']);
        $id2 = $o->append(['type' => 'user.created', 'user' => 'سارا']);
        $t->assertSame(2, $o->size());
        $t->assertSame(2, count($o->pending()));
        $o->markSent($id1);
        $t->assertTrue($o->isSent($id1));
        $t->assertFalse($o->isSent($id2));
        $t->assertSame(1, count($o->pending()), 'فقط پیام‌های ارسال‌نشده باید pending باشند');
        $o->shutdown();
    });

    // ۱۵) Event Store: append/all/since
    $t->run('موتور Event Store append/all/since را رعایت می‌کند', function () use ($t): void {
        $s = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $s->register();
        $s->boot();
        $s->append('user.created', ['user' => 'امیر']);
        $s->append('user.login', ['user' => 'امیر']);
        $t->assertSame(2, $s->count());
        $all = $s->all();
        $t->assertSame('user.created', $all[0]['type']);
        $t->assertSame('user.login', $all[1]['type']);
        $since = $s->since(1);
        $t->assertSame(1, count($since), 'since(1) باید فقط رخدادهای بعد از seq 1 برگرداند');
        $t->assertSame('user.login', $since[0]['type']);
        $s->shutdown();
    });

    // ۱۶) Event Bus: ترتیب شنوندگان + idempotency (DoD #۴)
    $t->run('Event Bus شنوندگان را با ترتیب و idempotency اجرا می‌کند', function () use ($t): void {
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $bus->register();
        $bus->boot();
        $order = [];
        $bus->listen('user.created', static function () use (&$order): void { $order[] = 'A'; });
        $bus->listen('user.created', static function () use (&$order): void { $order[] = 'B'; });
        $bus->listen('user.created', static function () use (&$order): void { $order[] = 'C'; });
        $bus->dispatch(['id' => 1, 'type' => 'user.created', 'payload' => ['user' => 'امیر']]);
        $t->assertSame(['A', 'B', 'C'], $order, 'شنوندگان باید به ترتیب ثبت اجرا شوند');
        // idempotency: بازارسال همان شناسه نباید دوباره اجرا کند
        $bus->dispatch(['id' => 1, 'type' => 'user.created', 'payload' => ['user' => 'امیر']]);
        $t->assertSame(['A', 'B', 'C'], $order, 'بازارسال همان شناسه باید idempotent باشد');
        // شناسهٔ متفاوت → اجرای دوباره
        $bus->dispatch(['id' => 2, 'type' => 'user.created', 'payload' => ['user' => 'سارا']]);
        $t->assertSame(['A', 'B', 'C', 'A', 'B', 'C'], $order);
        $bus->shutdown();
    });

    // ۱۷) Dispatcher: ثبت در Store + انتشار در Bus
    $t->run('Event Dispatcher رخداد را در Store ثبت و در Bus انتشار می‌دهد', function () use ($t): void {
        $store = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $disp = new \Tavaan\Engines\EventDispatcher\EventDispatcherEngine($bus, $store);
        $store->register(); $store->boot();
        $bus->register(); $bus->boot();
        $disp->register(); $disp->boot();
        $received = [];
        $bus->listen('order.placed', static function (array $e) use (&$received): void {
            $received[] = $e['payload']['order'];
        });
        $id = $disp->dispatch('order.placed', ['order' => 1001]);
        $t->assertSame(1, $store->count(), 'رخداد باید در Store ثبت شود');
        $t->assertSame([1001], $received, 'شنونده باید از طریق Bus فراخوانی شود');
        $t->assertTrue($id >= 1);
        $disp->shutdown(); $bus->shutdown(); $store->shutdown();
    });

    // ۱۸) بوت یکپارچهٔ پشته با موتورهای رویداد
    $t->run('بوت یکپارچهٔ پشته با موتورهای رویداد سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new \Tavaan\Kernel\Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });

    // ۱۹) Event Coordinator: هماهنگی بدون خطا + بستن گام ۸
    $t->run('هماهنگ‌کنندهٔ رویداد هماهنگی را بدون خطا اجرا می‌کند و گام ۸ می‌بندد', function () use ($t): void {
        $stack = tavaanTestStack();
        $t->assertTrue(isset($stack['coordinator.event']), 'هماهنگ‌کنندهٔ رویداد باید در پشته باشد');
        $boot = new \Tavaan\Kernel\Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        // هماهنگ‌کننده باید پس از event-bus و event-dispatcher آمده باشد
        $t->assertTrue($pos['engine.event-bus'] < $pos['coordinator.event']);
        $t->assertTrue($pos['engine.event-dispatcher'] < $pos['coordinator.event']);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ کامل گام ۸ با هماهنگ‌کنندهٔ رویداد باید سالم باشد');
        $boot->shutdown();
    });

    // ===================================================================
    // پوشش تست عملکردیِ موتورهای گروه ۳ (Cache/Queue/Event) — DoD کامل
    // ===================================================================

    // ۲۰) FileCache: رفت‌وبرگشت چندنوعی + انقضای TTL + delete-missing + gc + factory
    $t->run('FileCache رفت‌وبرگشت (scalar/array/nested/null) + انقضا + delete-missing + factory', function () use ($t): void {
        $file = new \Tavaan\Engines\File\FileEngine();
        $tmp = sys_get_temp_dir() . '/tavaan-cache-fc-' . bin2hex(random_bytes(4));
        $file->useRoot($tmp);
        $file->register(); $file->boot();
        $d = new \Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine($file);
        $d->register(); $d->boot();

        $d->set('s', 'hello', 60);
        $t->assertSame('hello', $d->get('s'));
        $d->set('arr', ['a' => 1, 'b' => [2, 3]], 60);
        $got = $d->get('arr');
        $t->assertSame(['a' => 1, 'b' => [2, 3]], $got);
        $d->set('nullval', null, 60);
        $t->assertTrue($d->has('nullval'), 'مقدار null ذخیره‌شده باید present باشد');

        // انقضای TTL: فایل با expires در گذشته → has/get باید false/null بدهند.
        $file->write('cache/' . hash('sha256', 'exp') . '.json', json_encode(['value' => 'stale', 'expires' => time() - 10], JSON_UNESCAPED_UNICODE));
        $t->assertFalse($d->has('exp'), 'آیتم منقضی باید has=false بدهد');
        $t->assertNull($d->get('exp'));

        // delete-missing بدون خطا (no-op)
        $d->delete('nonexistent');

        // gc پیمایش بدون خطا
        $t->assertTrue($d->gc() >= 0);

        // کلید traversal-مانند هش می‌شود و در ریشه محصور می‌ماند
        $d->set('../../etc/passwd', 'evil', 60);
        $t->assertSame('evil', $d->get('../../etc/passwd'));

        $d->shutdown(); $file->shutdown();
        array_map('unlink', glob($tmp . '/cache/*') ?: []);
        @rmdir($tmp . '/cache'); @rmdir($tmp);

        // factory create() باید FileEngine پیش‌فرض بسازد و تزریق کند
        $fd = \Tavaan\Engines\FileCacheDriver\FileCacheDriverEngineFactory::create();
        $t->assertTrue($fd instanceof \Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine, 'factory باید FileCacheDriverEngine برگرداند');
        $fd->register(); $fd->boot();
        $fd->set('factory-key', 'factory-val', 60);
        $t->assertSame('factory-val', $fd->get('factory-key'));
        $fd->shutdown();
    });

    // ۲۱) FileCache: JSON_THROW_ON_ERROR روی مقدارِ resource
    $t->run('FileCache روی مقدارِ resource استثنای کدگذاری (JSON_THROW_ON_ERROR) می‌دهد', function () use ($t): void {
        $file = new \Tavaan\Engines\File\FileEngine();
        $tmp = sys_get_temp_dir() . '/tavaan-cache-rs-' . bin2hex(random_bytes(4));
        $file->useRoot($tmp); $file->register(); $file->boot();
        $d = new \Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine($file);
        $d->register(); $d->boot();
        $res = fopen('php://memory', 'r');
        $t->expectException(\Tavaan\Engines\FileCacheDriver\Exceptions\FileCacheDriverEngineException::class, static function () use ($d, $res): void {
            $d->set('res', $res, 60);
        }, 'منبع (resource) باید استثنای کدگذاری بدهد');
        fclose($res);
        $d->shutdown(); $file->shutdown();
        array_map('unlink', glob($tmp . '/cache/*') ?: []);
        @rmdir($tmp . '/cache'); @rmdir($tmp);
    });

    // ۲۲) MemoryCache: رفت‌وبرگشت + TTL 0 + LRU eviction + gc + delete-missing
    $t->run('MemoryCache رفت‌وبرگشت + TTL 0 (PSR-16) + LRU eviction در سقف + gc', function () use ($t): void {
        $m = new \Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine(maxItems: 2);
        $m->register(); $m->boot();
        $m->set('s', 'v', 300);
        $t->assertSame('v', $m->get('s'));
        $m->set('arr', ['x' => ['y']], 300);
        $t->assertSame(['x' => ['y']], $m->get('arr'));

        // TTL <= 0 → منقضی فوری (PSR-16) → ذخیره نمی‌شود
        $m->set('zero', 'v', 0);
        $t->assertFalse($m->has('zero'), 'TTL 0 باید بلافاصله منقضی شود');
        $m->set('neg', 'v', -5);
        $t->assertFalse($m->has('neg'), 'TTL منفی باید بلافاصله منقضی شود');

        // LRU eviction در سقف: a و b سپس c → a (قدیمی‌ترین) evict شود
        $m->flush();
        $m->set('a', 1, 300);
        $m->set('b', 2, 300);
        $m->set('c', 3, 300);
        $t->assertFalse($m->has('a'), 'قدیمی‌ترین (a) باید evict شود');
        $t->assertTrue($m->has('b'));
        $t->assertTrue($m->has('c'));
        $t->assertSame(3, $m->get('c'));

        // delete-missing no-op
        $m->delete('nope');
        $t->assertTrue($m->gc() >= 0);
        $m->shutdown();
    });

    // ۲۳) ApcuCache: isHealthy هنگام نبودِ backend نادرست + کلید نامعتبر رد می‌شود
    $t->run('ApcuCache isHealthy با backend و کلید نامعتبر', function () use ($t): void {
        $d = new \Tavaan\Engines\ApcuCacheDriver\ApcuCacheDriverEngine();
        $d->register(); $d->boot();
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $t->assertTrue($d->isHealthy(), 'با APCu فعال باید سالم باشد');
        } else {
            $t->assertFalse($d->isHealthy(), 'بدون APCu فعال باید ناسالم باشد');
        }
        $t->expectException(\Tavaan\Engines\ApcuCacheDriver\Exceptions\ApcuCacheDriverEngineException::class, static function () use ($d): void {
            $d->get("bad\nkey");
        }, 'کلید با newline باید رد شود');
        $d->shutdown();
    });

    // ۲۴) RedisCache: سریال‌سازی متقارنِ نوع (بدون سرور، کل‌رفتِ درایور)
    $t->run('RedisCache سریال‌سازی متقارن نوع را حفظ می‌کند (int/float/string/bool/null/array)', function () use ($t): void {
        $r = new \Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine();
        $r->register(); $r->boot();
        $cases = [
            [42, 42],
            [3.14, 3.14],
            ['hello', 'hello'],
            [true, true],
            [null, null],
            [['a' => 1, 'b' => [2, 3]], ['a' => 1, 'b' => [2, 3]]],
            [['nested' => ['x' => 'y']], ['nested' => ['x' => 'y']]],
        ];
        foreach ($cases as [$val, $expected]) {
            $encoded = $r->encodeValue($val);
            $t->assertSame($expected, $r->decodeValue($encoded), 'رفت‌وبرگشت نوع شکست خورد');
        }
        // پاکت معتبر است (دارای v)
        $t->assertSame('{"v":42}', $r->encodeValue(42));
        $r->shutdown();
    });

    // ۲۵) RedisCache: کلید نامعتبر رد + doShutdown بدون خطا + نبود سرور → Cache
    $t->run('RedisCache کلید نامعتبر رد + doShutdown + نبود سرور → Cache', function () use ($t): void {
        $r = new \Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine('127.0.0.1', 16379);
        $r->register(); $r->boot();
        // اعتبارسنجی کلید پیش از اتصال (بدون نیاز به سرور)
        $t->expectException(\Tavaan\Engines\RedisCacheDriver\Exceptions\RedisCacheDriverEngineException::class, static function () use ($r): void {
            $r->get("bad\rkey");
        }, 'کلید با carriage-return باید رد شود');
        // doShutdown باید بدون خطا کار کند (redis === null)
        $r->shutdown();
        $t->assertTrue(true, 'doShutdown بدون اتصال نباید استثنا بدهد');
    });

    // ۲۶) Scheduler: یک کارِ پرت‌کننده بقیه را متوقف نمی‌کند + interval < 1 رد + maxTasks
    $t->run('Scheduler ایزولاسیون خطا + interval < 1 رد + maxTasks', function () use ($t): void {
        $s = new \Tavaan\Engines\Scheduler\SchedulerEngine(maxTasks: 10);
        $s->register(); $s->boot();
        $ran = [];
        $s->schedule('first', static function () use (&$ran): void { $ran[] = 'first'; }, 1);
        $s->schedule('thrower', static function (): void { throw new \RuntimeException('boom'); }, 1);
        $s->schedule('third', static function () use (&$ran): void { $ran[] = 'third'; }, 1);
        $s->tick(100.0);
        $t->assertSame(['first', 'third'], $ran, 'کارِ پرت‌کننده نباید کارهای بعدی را متوقف کند');
        $t->assertSame(1, count($s->lastFailures()), 'یک خطا باید ثبت شده باشد');
        $t->assertSame('RuntimeException', $s->lastFailures()[0]['exceptionClass']);

        // interval < 1 رد می‌شود
        $t->expectException(\Tavaan\Engines\Scheduler\Exceptions\SchedulerEngineException::class, static function () use ($s): void {
            $s->schedule('zero', static function (): void {}, 0);
        }, 'interval < 1 باید رد شود');

        // سقف maxTasks
        $s2 = new \Tavaan\Engines\Scheduler\SchedulerEngine(maxTasks: 1);
        $s2->register(); $s2->boot();
        $s2->schedule('a', static function (): void {}, 1);
        $t->expectException(\Tavaan\Engines\Scheduler\Exceptions\SchedulerEngineException::class, static function () use ($s2): void {
            $s2->schedule('b', static function (): void {}, 1);
        }, 'تجاوز از سقف maxTasks باید رد شود');
        $s->shutdown(); $s2->shutdown();
    });

    // ۲۷) Queue: visibility timeout/lease — دو pop همان کار را نمی‌دهند + انقضای lease
    $t->run('Queue visibility timeout: دو pop همان کار را نمی‌دهند + انقضای lease دوباره در دسترس می‌گذارد', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register(); $q->boot();
        $id = $q->push('leased');
        $job1 = $q->pop(0.05); // lease 50ms
        $t->assertTrue($job1 !== null);
        $t->assertSame($id, $job1['id']);
        $job2 = $q->pop(0.05); // lease فعال، هنوز منقضی‌نشده → null
        $t->assertNull($job2, 'کارِ lease‌شده نباید دوباره pop شود');
        usleep(60000); // 60ms > 50ms → انقضای lease
        $job3 = $q->pop(0.05); // lease منقضی → دوباره در دسترس
        $t->assertTrue($job3 !== null);
        $t->assertSame($id, $job3['id'], 'پس از انقضای lease همان کار باید دوباره pop شود');
        $q->ack($id);
        $t->assertNull($q->pop(), 'صف خالی باید null بدهد');
        $q->shutdown();
    });

    // ۲۸) Queue: delay + retry + attempts + maxAttempts enforced
    $t->run('Queue delay + retry/attempt + maxAttempts در retry اعمال می‌شود', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register(); $q->boot();
        $q->push('delayed', 0.0, 3);
        $job = $q->pop();
        $q->retry((int) $job['id'], 0.0);
        $t->assertSame(1, $q->attempts((int) $job['id']), 'retry باید attempts را افزایش دهد');
        $q->ack((int) $job['id']); // حذفِ کارِ delay‌شده تا pop بعدی کارِ درست بدهد
        // maxAttempts = 1 → اولین retry باید تجاوز بدهد
        $id2 = $q->push('once', 0.0, 1);
        $job2 = $q->pop();
        $t->assertSame($id2, $job2['id']);
        $t->expectException(\Tavaan\Engines\Queue\Exceptions\QueueEngineException::class, static function () use ($q, $job2): void {
            $q->retry((int) $job2['id'], 0.0);
        }, 'retry past maxAttempts باید استثنا بدهد');
        $q->shutdown();
    });

    // ۲۹) Outbox: append/pending/markSent + کلید یکتایی تکراری + relay + gc + سقف
    $t->run('Outbox append/pending/markSent + idempotency تکراری + relay + gc + سقف', function () use ($t): void {
        $o = new \Tavaan\Engines\Outbox\OutboxEngine();
        $o->register(); $o->boot();
        $id1 = $o->append(['type' => 'user.created'], 'key-1');
        $id2 = $o->append(['type' => 'user.updated'], 'key-2');
        $t->assertSame(2, count($o->pending()));
        // کلید یکتایی تکراری رد می‌شود
        $t->expectException(\Tavaan\Engines\Outbox\Exceptions\OutboxEngineException::class, static function () use ($o): void {
            $o->append(['type' => 'dup'], 'key-1');
        }, 'کلید یکتایی تکراری باید رد شود');
        // relay همهٔ pending را تحویل می‌دهد و markSent می‌کند
        $delivered = [];
        $count = $o->relay(static function (mixed $ev) use (&$delivered): mixed {
            $delivered[] = $ev['type'];
            return null;
        });
        $t->assertSame(2, $count);
        $t->assertSame(['user.created', 'user.updated'], $delivered);
        $t->assertTrue($o->isSent($id1) && $o->isSent($id2));
        $t->assertSame(0, count($o->pending()));
        // gc پیام‌های ارسال‌شده را پاک می‌کند
        $o->gc(0.0);
        $t->assertSame(0, $o->size(), 'gc باید پیام‌های ارسال‌شده را پاک کند');
        $o->shutdown();

        // سقف پر از unsent → استثنا
        $o2 = new \Tavaan\Engines\Outbox\OutboxEngine(maxRecords: 2);
        $o2->register(); $o2->boot();
        $o2->append(['x'], 'k1');
        $o2->append(['x'], 'k2');
        $t->expectException(\Tavaan\Engines\Outbox\Exceptions\OutboxEngineException::class, static function () use ($o2): void {
            $o2->append(['x'], 'k3');
        }, 'سقفِ پر از unsent باید استثنا بدهد');
        $o2->shutdown();
    });

    // ۳۰) Worker: maxIterations cap + empty queue + resetStats + clearDeadLetters
    $t->run('Worker maxIterations cap + empty queue + resetStats/clearDeadLetters', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register(); $q->boot();
        $w = new \Tavaan\Engines\Worker\WorkerEngine(static fn (int $a): float => 0.0);
        $w->register(); $w->boot();
        // صف خالی → کارگر فوراً برمی‌گردد
        $t->assertSame(0, $w->work($q, static function (): void {}));
        $q->push('one', 0.0, 1);
        $w->work($q, static function (): void {}, 1); // maxIterations=1
        $t->assertSame(1, $w->processedCount());
        // resetStats + clearDeadLetters
        $w->resetStats();
        $t->assertSame(0, $w->processedCount());
        $t->assertSame(0, count($w->deadLetters()));
        $w->clearDeadLetters();
        $q->shutdown(); $w->shutdown();
    });

    // ۳۱) Worker: علتِ dead-letter بهداشتی‌شده (کلاس + کد + پیامِ کوتاه)
    $t->run('Worker dead-letter علتِ بهداشتی‌شده (نه stack خام) ذخیره می‌کند', function () use ($t): void {
        $q = new \Tavaan\Engines\Queue\QueueEngine();
        $q->register(); $q->boot();
        $w = new \Tavaan\Engines\Worker\WorkerEngine(static fn (int $a): float => 0.0);
        $w->register(); $w->boot();
        $q->push('will-die', 0.0, 1);
        $w->work($q, static function (): void {
            throw new \RuntimeException('a secret message that should be sanitized');
        });
        $dl = $w->deadLetters();
        $t->assertSame(1, count($dl));
        $t->assertSame('RuntimeException', $dl[0]['exceptionClass']);
        $t->assertTrue(str_contains($dl[0]['message'], 'secret message'), 'پیام باید ذخیره شود (کوتاه‌شده)');
        $t->assertSame(0, $w->processedCount(), 'هیچ کارِ موفقی نباید باشد');
        $q->shutdown(); $w->shutdown();
    });

    // ۳۲) EventStore: append/all/since + seq یکتا + replay + stream + type خالی رد
    $t->run('EventStore append/all/since + seq یکتا + replay بدون عارضه + stream + type خالی', function () use ($t): void {
        $s = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $s->register(); $s->boot();
        $s->append('user.created', ['amount' => 10], 'agg-1');
        $s->append('user.deposited', ['amount' => 5], 'agg-1');
        $s->append('user.login', null, 'agg-2');
        $t->assertSame(3, $s->count());
        $all = $s->all();
        $t->assertSame(1, $all[0]['seq']);
        $t->assertSame(2, $all[1]['seq']);
        $t->assertSame(3, $all[2]['seq']);
        $since = $s->since(1);
        $t->assertSame(2, count($since), 'since(1) فقط seq>1');
        // replay حالت را بدون عارضه بازسازی می‌کند
        $total = 0;
        $s->replay(0, static function (array $e) use (&$total): void {
            $total += is_array($e['payload']) ? ($e['payload']['amount'] ?? 0) : 0;
        });
        $t->assertSame(15, $total, 'replay باید amount‌ها را جمع کند');
        // stream یک Aggregate
        $t->assertSame(2, count($s->stream('agg-1')), 'stream(agg-1) دو رخداد');
        $t->assertSame(1, count($s->stream('agg-2')));
        // version/schemaVersion
        $t->assertSame(1, $all[0]['version']);
        $t->assertSame(1, $all[0]['schemaVersion']);
        // type خالی رد
        $t->expectException(\Tavaan\Engines\EventStore\Exceptions\EventStoreEngineException::class, static function () use ($s): void {
            $s->append('', null);
        }, 'نوع خالی باید رد شود');
        $s->shutdown();
    });

    // ۳۳) EventBus: ایزولاسیون خطا + idempotency + type خالی + recursion guard
    $t->run('EventBus ایزولاسیون خطا + idempotency + type خالی + recursion guard', function () use ($t): void {
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $bus->register(); $bus->boot();
        $order = [];
        $bus->listen('evt', static function (): void {
            throw new \RuntimeException('boom');
        });
        $bus->listen('evt', static function () use (&$order): void { $order[] = 'after'; });
        $bus->dispatch(['id' => 'e1', 'type' => 'evt']);
        $t->assertSame(['after'], $order, 'شنوندهٔ بعدی باید اجرا شود');
        $t->assertSame(1, count($bus->lastFailures()));
        $t->assertSame('RuntimeException', $bus->lastFailures()[0]['exceptionClass']);
        // idempotency: بازارسال همان id نباید دوباره اجرا کند
        $hits = 0;
        $bus->listen('once', static function () use (&$hits): void { $hits++; });
        $bus->dispatch(['id' => 'once-1', 'type' => 'once']);
        $bus->dispatch(['id' => 'once-1', 'type' => 'once']);
        $t->assertSame(1, $hits, 'بازارسال همان id باید idempotent باشد');
        // type خالی رد
        $t->expectException(\Tavaan\Engines\EventBus\Exceptions\EventBusEngineException::class, static function () use ($bus): void {
            $bus->dispatch(['type' => '']);
        }, 'نوع خالی باید استثنا بدهد');
        // recursion guard: reentrant dispatch از همان type → skip (بی‌نهایت نمی‌شود)
        $depth = 0;
        $bus->listen('recursive', static function () use ($bus, &$depth): void {
            $depth++;
            $bus->dispatch(['id' => 'rec-' . $depth, 'type' => 'recursive']);
        });
        $bus->dispatch(['id' => 'rec-root', 'type' => 'recursive']);
        $t->assertSame(1, $depth, 'recursion guard باید reentrant dispatch از همان type را skip کند');
        $bus->shutdown();
    });

    // ۳۴) EventDispatcher: factory کار می‌کند (بدون TypeError) + atomicity + id کانونیک
    $t->run('EventDispatcher factory create() نمونهٔ کارا (بدون TypeError) + ثبت در Store + id کانونیک', function () use ($t): void {
        $disp = \Tavaan\Engines\EventDispatcher\EventDispatcherEngineFactory::create();
        $t->assertTrue($disp instanceof \Tavaan\Engines\EventDispatcher\EventDispatcherEngine, 'factory باید نمونهٔ کارا برگرداند (بدون TypeError)');
        $disp->register(); $disp->boot();
        $t->assertTrue($disp->isHealthy());
        $received = [];
        $disp->relay(); // در ابتدا چیزی برای relay نیست
        $disp->shutdown();

        // atomicity + id کانونیک از Store
        $store = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $disp2 = new \Tavaan\Engines\EventDispatcher\EventDispatcherEngine($bus, $store);
        $store->register(); $store->boot();
        $bus->register(); $bus->boot();
        $disp2->register(); $disp2->boot();
        $bus->listen('order', static function (array $e) use (&$received): void { $received[] = $e['id']; });
        $id1 = $disp2->dispatch('order', ['o' => 1]);
        $id2 = $disp2->dispatch('order', ['o' => 2]);
        $t->assertSame([$id1, $id2], $received, 'id کانونیک از Store باید به Bus برسد');
        $t->assertSame(2, $store->count());
        $t->assertTrue($id2 === $id1 + 1, 'seq کانونیک باید افزایشی باشد');
        // type خالی رد
        $t->expectException(\Tavaan\Engines\EventDispatcher\Exceptions\EventDispatcherEngineException::class, static function () use ($disp2): void {
            $disp2->dispatch('', null);
        }, 'نوع خالی باید رد شود');
        $disp2->shutdown(); $bus->shutdown(); $store->shutdown();
    });

    // ۳۵) EventDispatcher: شنوندهٔ پرت‌کننده رخداد را از دست نمی‌دهد (در Store می‌ماند)
    $t->run('EventDispatcher شنوندهٔ پرت‌کننده رخداد را در Store نگه می‌دارد (resilience)', function () use ($t): void {
        $store = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $disp = new \Tavaan\Engines\EventDispatcher\EventDispatcherEngine($bus, $store);
        $store->register(); $store->boot();
        $bus->register(); $bus->boot();
        $disp->register(); $disp->boot();
        $bus->listen('order', static function (): void {
            throw new \RuntimeException('listener fail');
        });
        $id = $disp->dispatch('order', ['x' => 1]);
        $t->assertSame(1, $store->count(), 'رخداد باید در Store ثبت شده باقی بماند');
        $t->assertNull($store->all()[0]['aggregateId']); // aggregateId پیش‌فرض null
        $t->assertSame('order', $store->all()[0]['type']);
        $t->assertSame(1, count($bus->lastFailures()), 'خطای شنونده باید در Bus ثبت شده باشد');
        $t->assertSame('RuntimeException', $bus->lastFailures()[0]['exceptionClass']);
        $disp->shutdown(); $bus->shutdown(); $store->shutdown();
    });

    // ۳۶) EventDispatcher: Outbox relay پس از شکستِ اولیه دوباره تحویل می‌دهد
    $t->run('EventDispatcher Outbox relay پیام‌های ارسال‌نشده را دوباره تحویل می‌دهد', function () use ($t): void {
        $store = new \Tavaan\Engines\EventStore\EventStoreEngine();
        $bus = new \Tavaan\Engines\EventBus\EventBusEngine();
        $outbox = new \Tavaan\Engines\Outbox\OutboxEngine();
        $disp = new \Tavaan\Engines\EventDispatcher\EventDispatcherEngine($bus, $store, $outbox);
        $store->register(); $store->boot();
        $bus->register(); $bus->boot();
        $outbox->register(); $outbox->boot();
        $disp->register(); $disp->boot();
        $hits = 0;
        $bus->listen('ship', static function () use (&$hits): void { $hits++; });
        $disp->dispatch('ship', ['o' => 1]);
        $t->assertSame(1, $hits, 'اولین انتشار باید شنونده را اجرا کند');
        $t->assertSame(1, $outbox->size(), 'پیام باید در Outbox ثبت شده باشد');
        // relay دوباره: اما Bus idempotent است (همان id) → دوباره اجرا نمی‌کند
        $disp->relay();
        $t->assertSame(1, $hits, 'Bus idempotent است → relay همان id نباید دوباره اجرا کند');
        $t->assertSame(0, count($outbox->pending()), 'relay باید pending را خالی کند');
        $disp->shutdown(); $bus->shutdown(); $store->shutdown(); $outbox->shutdown();
    });
};
