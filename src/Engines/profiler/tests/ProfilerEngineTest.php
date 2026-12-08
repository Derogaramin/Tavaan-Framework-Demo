<?php

declare(strict_types=1);

use Tavaan\Engines\Config;
use Tavaan\Engines\Profiler\Aggregate;
use Tavaan\Engines\Profiler\Exceptions\ProfilerEngineException;
use Tavaan\Engines\Profiler\Profile;
use Tavaan\Engines\Profiler\ProfileMark;
use Tavaan\Engines\Profiler\ProfilerEngine;
use Tavaan\Engines\Profiler\ProfilerEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Profiler (موتور ۹۳، گروه ۹).
 *
 * پوشش CRITICAL: دروازهٔ production (Config enabled=false → start/stop no-op)؛
 * استاندارد ms؛ تجمیع (۳× start/stop، count/avg/min/max)؛ memoryDelta روی نشان
 * ناموجود استثنا (نه ۰ خاموش)؛ peakMemory؛ کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه بدون Config → enabled=true.
    $t->run('Profiler factory بدون Config → enabled=true + dependsOn config', function () use ($t): void {
        $e = ProfilerEngineFactory::create();
        $t->assertInstanceOf(ProfilerEngine::class, $e);
        $t->assertTrue($e->isEnabled());
        $t->assertSame('engine.profiler', $e->manifest()->id);
        $t->assertSame(['engine.config'], $e->manifest()->dependsOn);
    });

    // CRITICAL: دروازهٔ production — Config enabled=false → no-op.
    $t->run('Profiler CRITICAL prod gating: Config enabled=false → start/stop no-op', function () use ($t): void {
        $config = new Config();
        $config->set('profiler.enabled', false);
        $p = new ProfilerEngine($config);
        $t->assertFalse($p->isEnabled());
        $p->start('seg');
        $elapsed = $p->stop('seg');
        $t->assertSame(0.0, $elapsed, 'stop باید ۰ در حالت غیرفعال باشد');
        $t->assertSame([], $p->marks(), 'نباید نشان ثبت شود');
    });

    // استاندارد ms: stop → میلی‌ثانیه (نه ثانیه).
    $t->run('Profiler ms standard: stop → میلی‌ثانیه', function () use ($t): void {
        $p = new ProfilerEngine();
        $p->start('seg');
        usleep(5000); // ۵ms
        $ms = $p->stop('seg');
        $t->assertTrue($ms >= 1.0, 'باید ≥ ۱ms باشد');
        $t->assertTrue($ms < 1000.0, 'باید به‌فرم ms باشد (نه ثانیه) — کمتر از ۱۰۰۰');
    });

    // تجمیع: ۳× start/stop → count/avg/min/max.
    $t->run('Profiler aggregate: ۳× start/stop → count/avg/min/max', function () use ($t): void {
        $p = new ProfilerEngine();
        for ($i = 0; $i < 3; $i++) {
            $p->start('loop');
            usleep(3000);
            $p->stop('loop');
        }
        $agg = $p->aggregate('loop');
        $t->assertInstanceOf(Aggregate::class, $agg);
        $t->assertSame(3, $agg->count);
        $t->assertTrue($agg->avgMs > 0.0);
        $t->assertTrue($agg->minMs <= $agg->maxMs);
        $t->assertTrue($agg->totalMs >= $agg->avgMs);
    });

    // memoryDelta روی نشان ناموجود → استثنا (نه ۰ خاموش).
    $t->run('Profiler memoryDelta: نشان ناموجود → ProfilerEngineException (نه ۰ خاموش)', function () use ($t): void {
        $p = new ProfilerEngine();
        $t->expectException(ProfilerEngineException::class, static function () use ($p): void {
            $p->memoryDelta('missing');
        });
        // stop روی نشان ناموجود نیز استثنا.
        $t->expectException(ProfilerEngineException::class, static function () use ($p): void {
            $p->stop('missing');
        });
    });

    // peakMemory + profile VO.
    $t->run('Profiler peakMemory + profile VO', function () use ($t): void {
        $p = new ProfilerEngine();
        $p->start('a');
        $peak = $p->peakMemory();
        $t->assertTrue($peak > 0, 'peakMemory باید مثبت باشد');
        $prof = $p->profile();
        $t->assertInstanceOf(Profile::class, $prof);
        $t->assertTrue(count($prof->marks) >= 1, 'باید نشان فعال داشته باشد');
        $t->assertInstanceOf(ProfileMark::class, $prof->marks[0]);
        $t->assertSame($peak, $prof->peakMemory);
    });
};
