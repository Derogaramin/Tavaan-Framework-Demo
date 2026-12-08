<?php

declare(strict_types=1);

use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Config;
use Tavaan\Engines\Debug\DebugEngine;
use Tavaan\Engines\Debug\DebugEngineFactory;
use Tavaan\Engines\Debug\DebugEntry;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Debug (موتور ۹۲، گروه ۹).
 *
 * پوشش CRITICAL: دروازهٔ production (Config enabled=false → dump/log/backtrace
 * no-op)؛ رداکت (enabled + dump password → [REDACTED])؛ ارجاع دورو (بدون crash،
 * عمق محدود)؛ backtrace پاک‌شده (basename + line + function، بدون مقدار آرگومان)؛
 * کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه بدون Config → enabled=true (زمینهٔ توسعه).
    $t->run('Debug factory بدون Config → enabled=true + dependsOn config', function () use ($t): void {
        $e = DebugEngineFactory::create();
        $t->assertInstanceOf(DebugEngine::class, $e);
        $t->assertTrue($e->isEnabled(), 'بدون Config باید enabled باشد (زمینهٔ توسعه)');
        $t->assertSame('engine.debug', $e->manifest()->id);
        $t->assertSame(['engine.config'], $e->manifest()->dependsOn);
    });

    // CRITICAL: دروازهٔ production — Config enabled=false → no-op.
    $t->run('Debug CRITICAL prod gating: Config enabled=false → dump/log/backtrace no-op', function () use ($t): void {
        $config = new Config();
        $config->set('debug.enabled', false);
        $d = new DebugEngine($config);
        $t->assertFalse($d->isEnabled());
        $d->dump(['x' => 1], 'label');
        $d->log('msg');
        $t->assertSame([], $d->backtrace(), 'backtrace باید در حالت غیرفعال خالی باشد');
        $t->assertSame(0, count($d->entries()), 'dump/log باید no-op باشند');
    });

    // CRITICAL: رداکت — enabled + dump password → [REDACTED].
    $t->run('Debug CRITICAL redaction: dump password → [REDACTED]', function () use ($t): void {
        $config = new Config();
        $config->set('debug.enabled', true);
        $d = new DebugEngine($config, null, new Redactor());
        $d->dump(['username' => 'amir', 'password' => 'plain-secret', 'api_key' => 'k']);
        $content = $d->entries()[0]->content;
        $t->assertFalse(str_contains($content, 'plain-secret'), 'password نباید در dump نشت کند');
        $t->assertFalse(str_contains($content, "'k'"), 'api_key نباید در dump نشت کند');
        $t->assertTrue(str_contains($content, '[REDACTED]'), '[REDACTED] باید در dump باشد');
        $t->assertTrue(str_contains($content, 'amir'), 'username نباید پنهان شود');
    });

    // ارجاع دورو — بدون crash، عمق محدود، *RECURSION*.
    $t->run('Debug circular ref: بدون crash، *RECURSION* نشان داده می‌شود', function () use ($t): void {
        $d = new DebugEngine();
        $obj = new \stdClass();
        $obj->self = $obj; // ارجاع دورو
        $obj->name = 'node';
        $d->dump($obj, 'cycle');
        $content = $d->entries()[0]->content;
        $t->assertTrue(str_contains($content, '*RECURSION*'), 'باید *RECURSION* را نشان دهد');
        $t->assertTrue(str_contains($content, 'node'), 'ویژگی غیردورو باید حفظ شود');
    });

    // backtrace پاک‌شده — basename + line + function، بدون مقدار آرگومان.
    $t->run('Debug backtrace: basename + line + function، بدون مقدار آرگومان', function () use ($t): void {
        $d = new DebugEngine();
        $frames = $d->backtrace();
        $t->assertTrue(count($frames) >= 1, 'باید حداقل یک frame داشته باشد');
        $f = $frames[0];
        $t->assertTrue(isset($f['file']) && !str_contains($f['file'], '/'), 'file باید basename باشد (بدون مسیر کامل)');
        $t->assertTrue(isset($f['line']));
        $t->assertTrue(isset($f['function']));
        // بدون کلید args (DEBUG_BACKTRACE_IGNORE_ARGS).
        $t->assertFalse(array_key_exists('args', $f), 'نباید args داشته باشد (بدون نشت مقدار)');
    });

    // DebugEntry VO تغییرناپذیر + entries.
    $t->run('Debug DebugEntry VO تغییرناپذیر + entries', function () use ($t): void {
        $d = new DebugEngine();
        $d->dump(['x' => 1], 'lbl');
        $d->log('msg');
        $entries = $d->entries();
        $t->assertSame(2, count($entries));
        $t->assertInstanceOf(DebugEntry::class, $entries[0]);
        $t->assertSame('lbl', $entries[0]->label);
        $t->assertSame('msg', $entries[1]->content);
    });
};
