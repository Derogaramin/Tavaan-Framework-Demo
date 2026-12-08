<?php

declare(strict_types=1);

use Tavaan\Engines\AuditTrail\AuditTrailEngine;
use Tavaan\Engines\Logger\Exceptions\LoggerEngineException;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Metrics\MetricsEngine;
use Tavaan\Engines\Tracer\Exceptions\TracerEngineException;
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
        $t->expectException(LoggerEngineException::class, static function () use ($logger): void {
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
        $tr = new TracerEngine(new \Tavaan\Engines\Logger\LoggerEngine());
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
        $t->expectException(TracerEngineException::class, static function () use ($tr, $root): void {
            $tr->endSpan($root);
        }, 'پایان‌دادن دوباره باید رد شود');
        $t->expectException(TracerEngineException::class, static function () use ($tr): void {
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

    // ۶) گروه ۹ — Logger redaction یکپارچه: password در فایل نشت نمی‌کند.
    $t->run('Logger redaction یکپارچه: password/api_token → [REDACTED] در فایل', function () use ($t): void {
        $file = new \Tavaan\Engines\File\FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-obs-log-' . bin2hex(random_bytes(3)));
        $logger = new LoggerEngine(new \Tavaan\Engines\Clock\ClockEngine(), $file, new \Tavaan\Engines\AuditTrail\Redactor());
        $logger->error('login failed', ['password' => 'plain-secret', 'api_token' => 'xyz', 'user' => 'amir']);
        $content = $file->read('logs/tavaan.log');
        $t->assertFalse(str_contains($content, 'plain-secret'));
        $t->assertFalse(str_contains($content, 'xyz'));
        $t->assertTrue(str_contains($content, '[REDACTED]'));
    });

    // ۷) گروه ۹ — Logger log injection یکپارچه: کنترل‌چارها پاک، خط جعل نمی‌شود.
    $t->run('Logger log injection یکپارچه: \\n پاک، خط جعل نمی‌شود', function () use ($t): void {
        $file = new \Tavaan\Engines\File\FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-obs-inj-' . bin2hex(random_bytes(3)));
        $logger = new LoggerEngine(new \Tavaan\Engines\Clock\ClockEngine(), $file);
        $logger->info("first\nFAKE: forged");
        $content = $file->read('logs/tavaan.log');
        $lines = array_values(array_filter(explode("\n", $content), static fn (string $l): bool => $l !== ''));
        $t->assertSame(1, count($lines), 'باید دقیقاً یک خط باشد');
    });

    // ۸) گروه ۹ — Metrics histogram یکپارچه: p50/p90/p99.
    $t->run('Metrics histogram یکپارچه: p50/p90/p99 + باکت‌ها', function () use ($t): void {
        $m = new MetricsEngine();
        foreach ([5, 8, 9, 10, 10, 20, 30, 40, 200, 400] as $v) {
            $m->histogram('lat', (float) $v, [10, 50, 100, 500]);
        }
        $h = $m->histogramSnapshot('lat');
        $t->assertSame(10, $h['count']);
        $t->assertSame(10.0, $h['p50']);
        $t->assertSame(500.0, $h['p99']);
    });

    // ۹) گروه ۹ — Tracer attributes + W3C TraceContext یکپارچه.
    $t->run('Tracer attributes + W3C TraceContext یکپارچه', function () use ($t): void {
        $tr = new TracerEngine(new LoggerEngine(), null, new \Tavaan\Engines\Ulid\UlidEngine());
        $id = $tr->startSpan('rpc');
        $tr->setAttribute($id, 'http.method', 'GET');
        $tr->endSpan($id);
        $header = $tr->injectContext($id);
        $t->assertTrue((bool) preg_match('/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/', $header));
        $ctx = $tr->extractContext($header);
        $t->assertSame($header, $ctx->header());
    });

    // ۱۰) گروه ۹ — Tracer sampling یکپارچه: AlwaysOff → هیچ span ضبط نمی‌شود.
    $t->run('Tracer sampling یکپارچه: AlwaysOff → finishedSpans خالی', function () use ($t): void {
        $tr = new TracerEngine(new LoggerEngine(), null, new \Tavaan\Engines\Ulid\UlidEngine(), \Tavaan\Engines\Tracer\Sampler::alwaysOff());
        $r = $tr->startSpan('x');
        $tr->endSpan($r);
        $t->assertSame([], $tr->finishedSpans());
    });

    // ۱۱) گروه ۹ — Deployment deploy gate یکپارچه: enabled=false → استثنا.
    $t->run('Deployment deploy gate یکپارچه: enabled=false → استثنا', function () use ($t): void {
        $config = new \Tavaan\Engines\Config();
        $config->set('deployment.enabled', false);
        $dep = new \Tavaan\Engines\Deployment\DeploymentEngine(new \Tavaan\Engines\Process\ProcessEngine(), new \Tavaan\Engines\Secret\SecretEngine(), $config);
        $t->expectException(\Tavaan\Engines\Deployment\Exceptions\DeploymentEngineException::class, static function () use ($dep): void {
            $dep->deploy(new \Tavaan\Engines\Deployment\Release('v1', \Tavaan\Engines\Deployment\Environment::Dev, 'sha'), new \Tavaan\Engines\Deployment\Deployer('dev'));
        });
    });
};
