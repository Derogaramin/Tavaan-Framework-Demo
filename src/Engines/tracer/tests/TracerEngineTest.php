<?php

declare(strict_types=1);

use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Tracer\Exceptions\TracerEngineException;
use Tavaan\Engines\Tracer\Sampler;
use Tavaan\Engines\Tracer\Span;
use Tavaan\Engines\Tracer\TraceContext;
use Tavaan\Engines\Tracer\TracerEngine;
use Tavaan\Engines\Tracer\TracerEngineFactory;
use Tavaan\Engines\Ulid\UlidEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Tracer (موتور ۳۵، گروه ۹).
 *
 * پوشش HIGH: درخت span (والد-فرزند + durationMs)؛ attributes؛ W3C TraceContext
 * (`00-<trace>-<span>-01`) round-trip؛ نمونه‌گیری (0.0 → هیچ، 1.0 → همه)؛
 * هدایت به Logger؛ یکتایی شناسه (۱۰۰۰ span، ۱۰۰۰ یکتا)؛ استثنا TracerEngineException
 * (نه Infrastructure\Process).
 */

return static function (TestRunner $t): void {
    $mk = function (): array {
        $ulid = new UlidEngine();

        return [$ulid];
    };

    // کارخانه با Logger الزامی.
    $t->run('Tracer factory با Logger بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = TracerEngineFactory::create(new LoggerEngine());
        $t->assertInstanceOf(TracerEngine::class, $e);
        $t->assertSame('engine.tracer', $e->manifest()->id);
        $t->assertSame(['engine.logger', 'engine.clock'], $e->manifest()->dependsOn);
    });

    // درخت span والد-فرزند + durationMs.
    $t->run('Tracer درخت span والد-فرزند + durationMs', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $tr = new TracerEngine(null, null, $ulid);
        $root = $tr->startSpan('request');
        $child = $tr->startSpan('db.query', $root);
        usleep(20000);
        $childMs = $tr->endSpan($child);
        $rootMs = $tr->endSpan($root);
        $spans = $tr->finishedSpans();
        $t->assertSame(2, count($spans));
        $t->assertSame('request', $spans[0]['name']);
        $t->assertSame('db.query', $spans[1]['name']);
        $t->assertSame($root, $spans[1]['parent'], 'فرزند باید parentId والد را داشته باشد');
        $t->assertTrue($childMs >= 5.0, 'span فرزند باید مدت ≥ ۵ms داشته باشد');
        $t->assertTrue($rootMs >= $childMs, 'root باید ≥ فرزند باشد');
    });

    // attributes + events.
    $t->run('Tracer setAttribute/addEvent روی span', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $tr = new TracerEngine(null, null, $ulid);
        $id = $tr->startSpan('http');
        $tr->setAttribute($id, 'http.method', 'GET');
        $tr->setAttribute($id, 'http.status', 200);
        $tr->addEvent($id, 'cache.hit', ['key' => 'user:1']);
        $tr->endSpan($id);
        $spans = $tr->spans();
        $span = $spans[0];
        $t->assertInstanceOf(Span::class, $span);
        $t->assertSame('GET', $span->attributes['http.method']);
        $t->assertSame(200, $span->attributes['http.status']);
        $t->assertSame(1, count($span->events));
        $t->assertSame('cache.hit', $span->events[0]->name);
    });

    // W3C TraceContext round-trip.
    $t->run('Tracer W3C TraceContext: 00-<trace>-<span>-01 round-trip', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $tr = new TracerEngine(null, null, $ulid);
        $id = $tr->startSpan('rpc');
        $header = $tr->injectContext($id);
        // قالب W3C: 00-<32hex>-<16hex>-01.
        $t->assertTrue((bool) preg_match('/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/', $header), 'سرگرد باید W3C باشد: ' . $header);
        $ctx = $tr->extractContext($header);
        $t->assertInstanceOf(TraceContext::class, $ctx);
        $t->assertSame($header, $ctx->header(), 'round-trip باید هم‌ارز باشد');
        $t->expectException(TracerEngineException::class, static function () use ($tr): void {
            $tr->extractContext('invalid-header');
        });
    });

    // نمونه‌گیری: 0.0 → هیچ، 1.0 → همه.
    $t->run('Tracer Sampler: AlwaysOff → هیچ، AlwaysOn → همه ضبط', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $off = new TracerEngine(null, null, $ulid, Sampler::alwaysOff());
        $r1 = $off->startSpan('a');
        $off->endSpan($r1);
        $t->assertSame([], $off->finishedSpans(), 'AlwaysOff → هیچ span ضبط نمی‌شود');

        $on = new TracerEngine(null, null, $ulid, Sampler::alwaysOn());
        $r2 = $on->startSpan('a');
        $on->endSpan($r2);
        $t->assertSame(1, count($on->finishedSpans()), 'AlwaysOn → همه ضبط می‌شوند');
    });

    // هدایت به Logger.
    $t->run('Tracer Logger forwarding: start/end به لاگ هدایت می‌شود', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $logger = new LoggerEngine();
        $tr = new TracerEngine($logger, null, $ulid);
        $id = $tr->startSpan('x');
        $tr->endSpan($id);
        $t->assertSame(2, $logger->count(), 'start + end = ۲ رکورد لاگ');
        $t->assertSame(2, $logger->countByLevel('debug'));
    });

    // یکتایی شناسه: ۱۰۰۰ span، ۱۰۰۰ یکتا.
    $t->run('Tracer ID uniqueness: ۱۰۰۰ span → ۱۰۰۰ spanId یکتا', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $tr = new TracerEngine(null, null, $ulid);
        $ids = [];
        for ($i = 0; $i < 1000; $i++) {
            $ids[] = $tr->startSpan('s' . $i);
        }
        $t->assertSame(1000, count(array_unique($ids)), 'همهٔ spanIdها باید یکتا باشند');
    });

    // استثنا TracerEngineException (نه Process).
    $t->run('Tracer استثنا TracerEngineException (نه Process): پایان دوباره + والد ناشناس + span ناموجود', function () use ($t, $mk): void {
        [$ulid] = $mk();
        $tr = new TracerEngine(null, null, $ulid);
        $id = $tr->startSpan('a');
        $tr->endSpan($id);
        $t->expectException(TracerEngineException::class, static function () use ($tr, $id): void {
            $tr->endSpan($id); // پایان دوباره
        });
        $t->expectException(TracerEngineException::class, static function () use ($tr): void {
            $tr->startSpan('orphan', 'span-nonexistent'); // والد ناشناس
        });
        $t->expectException(TracerEngineException::class, static function () use ($tr): void {
            $tr->setAttribute('missing', 'k', 'v'); // span ناموجود
        });
    });
};
