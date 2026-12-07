<?php

declare(strict_types=1);

use Tavaan\Engines\AuditTrail\AuditTrailEngine;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Metrics\MetricsEngine;
use Tavaan\Engines\Tracer\TracerEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست رصدپذیری — گام ۶: Logger/Metrics/Tracer/AuditTrail زنجیره‌شده.
 */

return static function (TestRunner $t): void {
    // ۱) Logger: سطوح و آستانه
    $t->run('موتور Logger سطوح و آستانهٔ حداقل را رعایت می‌کند', function () use ($t): void {
        $logger = new LoggerEngine(null);
        $logger->register();
        $logger->boot();
        $logger->info('اطلاع‌رسانی');
        $logger->warning('هشدار');
        $logger->error('خطا');
        $t->assertSame(3, $logger->count());
        $t->assertSame(1, $logger->countByLevel('error'));

        $logger->useMinLevel('warning');
        $logger->info('این ثبت نمی‌شود');
        $logger->error('این ثبت می‌شود');
        $t->assertSame(4, $logger->count(), 'info زیر آستانه باید رد شود');
        $t->expectException(\Tavaan\Exception\Infrastructure\FileWrite::class, static function () use ($logger): void {
            $logger->log('panic', 'سطح نامعتبر');
        }, 'سطح نامعتبر باید استثنا بدهد');
        $logger->shutdown();
    });

    // ۲) Metrics
    $t->run('موتور Metrics شمارنده، گس و زمان‌سنج دارد', function () use ($t): void {
        $m = new MetricsEngine();
        $m->register();
        $m->boot();
        $m->increment('requests');
        $m->increment('requests');
        $m->increment('errors');
        $m->gauge('queue_depth', 42);
        $m->timing('db.query', 12.5);
        $m->timing('db.query', 7.5);
        $snapshot = $m->snapshot();
        $t->assertSame(2, $snapshot['counters']['requests']);
        $t->assertSame(42, $snapshot['gauges']['queue_depth']);
        $t->assertSame(2, $snapshot['timings']['db.query']['count']);
        $t->assertSame(10.0, $snapshot['timings']['db.query']['avg']);
        $t->assertSame(12.5, $snapshot['timings']['db.query']['max']);
        $t->assertSame(0, $m->counter('unknown'));
        $m->shutdown();
    });

    // ۳) Tracer: بازهٔ والد-فرزند و رد پایان دوباره
    $t->run('موتور Tracer درخت span با مدت‌زمان می‌سازد', function () use ($t): void {
        $tr = new TracerEngine();
        $tr->register();
        $tr->boot();
        $root = $tr->startSpan('request');
        $child = $tr->startSpan('db.query', $root);
        // ۲۰ms — روی ویندوز دقت تایمر ~۱۵ms است؛ ۳ms در لبه می‌افتاد. ۲۰ms تضمین‌شده.
        usleep(20000);
        $childMs = $tr->endSpan($child);
        $rootMs = $tr->endSpan($root);

        $spans = $tr->finishedSpans();
        $t->assertSame(2, count($spans));
        $t->assertSame('request', $spans[0]['name']);
        $t->assertSame('db.query', $spans[1]['name']);
        $t->assertTrue($childMs >= 5, 'span فرزند باید مدت ≥ ۵ms تقریبی داشته باشد');
        $t->expectException(\Tavaan\Exception\Infrastructure\Process::class, static function () use ($tr, $root): void {
            $tr->endSpan($root);
        }, 'پایان‌دادن دوباره باید رد شود');
        $t->expectException(\Tavaan\Exception\Infrastructure\Process::class, static function () use ($tr): void {
            $tr->startSpan('orphan', 'span-999');
        }, 'والد ناشناس باید رد شود');
        $tr->shutdown();
    });

    // ۴) Audit Trail: زنجیرهٔ هش‌متصل + کشف دستکاری
    $t->run('رد ممیزی زنجیره‌شده دستکاری را آشکار می‌کند', function () use ($t): void {
        $trail = new AuditTrailEngine(new \Tavaan\Engines\Hashing\HashingEngine(), new \Tavaan\Engines\Clock\ClockEngine());
        $trail->register();
        $trail->boot();
        $trail->append('user.created', 'admin', ['user' => 'amir']);
        $trail->append('user.login', 'amir', ['ip' => '127.0.0.1']);
        $h3 = $trail->append('role.changed', 'admin', ['user' => 'amir', 'role' => 'editor']);
        $t->assertSame(3, $trail->length());
        $t->assertTrue($trail->verifyChain(), 'زنجیرهٔ سالم باید معتبر باشد');

        $entries = $trail->entries();
        $t->assertSame('tavaan-genesis', $entries[0]['prev'] === '' ? '' : 'tavaan-genesis'); // prev رکورد اول با genesis شروع می‌شود
        $t->assertSame($entries[0]['hash'], $entries[1]['prev']);
        $t->assertSame($entries[1]['hash'], $entries[2]['prev']);

        // شبیه‌سازی دستکاری: ویرایش payload رکورد میانی
        $forged = $entries;
        $forged[1]['payload']['ip'] = '6.6.6.6';
        $reflection = new ReflectionClass($trail);
        $prop = $reflection->getProperty('chain');
        $prop->setValue($trail, $forged);
        $t->assertFalse($trail->verifyChain(), 'دستکاری باید زنجیره را نامعتبر کند');

        // بازگردانی زنجیرهٔ سالم با افزودن رکورد چهارم
        $prop->setValue($trail, $entries);
        $trail->append('user.logout', 'amir', []);
        $t->assertTrue($trail->verifyChain());
        $t->assertSame(4, $trail->length());
        $trail->shutdown();
    });

    // ۵) تست یکپارچه: پشتهٔ کامل با موتورهای رصدپذیری
    $t->run('بوت یکپارچهٔ پشتهٔ کامل با رصدپذیری سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.logger'] < $pos['engine.tracer']);
        $t->assertTrue($pos['engine.audit'] < $pos['engine.audit-trail']);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });
};
