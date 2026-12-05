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

    // ۱۳) Scheduler: زمان‌بندی و tick
    $t->run('موتور Scheduler کارهای سررسیده را در tick اجرا می‌کند', function () use ($t): void {
        $s = new \Tavaan\Engines\Scheduler\SchedulerEngine();
        $s->register();
        $s->boot();
        $runs = 0;
        $id = $s->schedule('cleanup', static function () use (&$runs): void {
            $runs++;
        }, 0);
        $t->assertSame(1, $s->tick(), 'اولین tick باید اجرا کند');
        $t->assertSame(1, $runs);
        $t->assertSame(1, $s->tick(), 'tick دوم با interval 0 باید دوباره اجرا کند');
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
};
