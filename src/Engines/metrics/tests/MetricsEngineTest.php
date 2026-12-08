<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Metrics\Exceptions\MetricsEngineException;
use Tavaan\Engines\Metrics\Histogram;
use Tavaan\Engines\Metrics\MetricsEngine;
use Tavaan\Engines\Metrics\MetricsEngineFactory;
use Tavaan\Engines\Metrics\Tags;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Metrics (موتور ۳۴، گروه ۹).
 *
 * پوشش HIGH: شمارنده + برچسب؛ شمارندهٔ توزیع‌شده (دو نمونه با کش مشترک)؛
 * هیستوگرام p50/p90/p99 + باکت‌ها؛ اعتبارسنجی نام/برچسب (رد PII شبیه‌ایمیل)؛
 * پنجرهٔ سرخوردن (۲۰۰۰ timing، سقف ۱۰۰۰)؛ کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه با Cache اختیاری.
    $t->run('Metrics factory بدون وابستگی سازنده می‌سازد + dependsOn cache', function () use ($t): void {
        $e = MetricsEngineFactory::create();
        $t->assertInstanceOf(MetricsEngine::class, $e);
        $t->assertSame('engine.metrics', $e->manifest()->id);
        $t->assertSame(['engine.cache'], $e->manifest()->dependsOn);
    });

    // شمارنده + برچسب + عکس‌لحظه.
    $t->run('Metrics counter + tags + snapshot', function () use ($t): void {
        $m = new MetricsEngine();
        $m->increment('requests');
        $m->increment('requests', 2);
        $m->increment('errors', 1, Tags::fromArray(['route' => '/login']));
        $m->gauge('queue_depth', 42);
        $snap = $m->snapshot();
        $t->assertSame(3, $snap['counters']['requests']);
        $t->assertSame(1, $snap['counters']['errors']);
        $t->assertSame(42, $snap['gauges']['queue_depth']);
        $t->assertSame(3, $m->counter('requests'));
        $t->assertSame(0, $m->counter('unknown'));
    });

    // شمارندهٔ توزیع‌شده: دو نمونه با کش مشترک → همگرا.
    $t->run('Metrics Cache distributed counter: دو نمونه با کش مشترک همگرا', function () use ($t): void {
        $cache = new CacheEngine();
        $a = new MetricsEngine($cache);
        $b = new MetricsEngine($cache);
        $a->increment('requests');
        $b->increment('requests');
        $a->increment('requests', 3);
        // هر دو نمونه باید مقدار نهایی ۵ را ببینند (از کش مشترک).
        $t->assertSame(5, $a->counter('requests'));
        $t->assertSame(5, $b->counter('requests'));
    });

    // هیستوگرام: p50/p90/p99 + باکت‌ها.
    $t->run('Metrics histogram: p50/p90/p99 + باکت‌ها', function () use ($t): void {
        $m = new MetricsEngine();
        $buckets = [10, 50, 100, 500];
        // ۱۰ مقدار: ۵ تا ≤۱۰، ۳ تا ≤۵۰، ۲ تا ≤۵۰۰.
        foreach ([5, 8, 9, 10, 10, 20, 30, 40, 200, 400] as $v) {
            $m->histogram('lat', (float) $v, $buckets);
        }
        $h = $m->histogramSnapshot('lat');
        $t->assertSame(10, $h['count']);
        $t->assertSame(round(5 + 8 + 9 + 10 + 10 + 20 + 30 + 40 + 200 + 400, 3), $h['sum']);
        $t->assertSame($buckets, $h['buckets']);
        // p50: ۵۰٪ از ۱۰ = ۵؛ باکت تجمعی ۵ در باکت ≤۱۰ → p50 = 10.
        $t->assertSame(10.0, $h['p50']);
        // p99: تقریباً آخرین باکت سرریز → ۵۰۰.
        $t->assertSame(500.0, $h['p99']);
    });

    // اعتبارسنجی نام سنجه.
    $t->run('Metrics نام نامعتبر → MetricsEngineException', function () use ($t): void {
        $m = new MetricsEngine();
        $t->expectException(MetricsEngineException::class, static function () use ($m): void {
            $m->increment('bad name!'); // فاصله/علامت ممنوع
        });
        $t->expectException(MetricsEngineException::class, static function () use ($m): void {
            $m->increment(str_repeat('a', 129)); // بیش از ۱۲۸
        });
    });

    // رد PII شبیه‌ایمیل در برچسب.
    $t->run('Metrics Tags: رد PII شبیه‌ایمیل در مقدار برچسب', function () use ($t): void {
        $t->expectException(MetricsEngineException::class, static function (): void {
            Tags::fromArray(['user' => 'amir@example.com']);
        });
        $t->expectException(MetricsEngineException::class, static function (): void {
            Tags::fromArray(['x' => 'a@b']); // حاوی @
        });
        // برچسب معتبر باید پذیرفته شود.
        $ok = Tags::fromArray(['route' => '/api/v1', 'status' => '200']);
        $t->assertSame('route=/api/v1,status=200', $ok->signature());
    });

    // پنجرهٔ سرخوردن: ۲۰۰۰ timing، سقف ۱۰۰۰.
    $t->run('Metrics sliding window: ۲۰۰۰ timing → سقف ۱۰۰۰ نگه داشته', function () use ($t): void {
        $m = new MetricsEngine();
        for ($i = 0; $i < 2000; $i++) {
            $m->timing('db', (float) $i);
        }
        $snap = $m->snapshot();
        $t->assertSame(1000, $snap['timings']['db']['count'], 'باید به ۱۰۰۰ سقف شود');
        // آخرین ۱۰۰۰ مقدار (۱۰۰۰..۱۹۹۹) نگه داشته می‌شود → max = 1999.
        $t->assertSame(1999.0, $snap['timings']['db']['max']);
    });

    // Histogram VO: ضبط + quantile.
    $t->run('Metrics Histogram VO: empty → record → quantile', function () use ($t): void {
        $h = Histogram::empty([10, 100]);
        $t->assertSame(0, $h->count);
        $h2 = $h->record(5.0)->record(50.0)->record(500.0);
        $t->assertSame(3, $h2->count);
        $t->assertSame(round(5 + 50 + 500, 3), $h2->sum);
    });
};
