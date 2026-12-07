<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\SecurityMonitor\SecurityMonitorEngine;
use Tavaan\Engines\SecurityMonitor\SecurityMonitorEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Security Monitor (موتور ۳۷، گروه ۶b).
 *
 * پوشش MEDIUM: شمارندهٔ پنجره‌ای + سطح تهدید (green/yellow/red)؛ هشدار red به
 * LoggerEngine + هوک onRed؛ clear برای بازیابی؛ decay پنجره‌ای (پس از عبور Clock
 * از پنجره → green)؛ آستانه/پنجره از ConfigEngine.
 */

return static function (TestRunner $t): void {
    // متادیفکت: کارخانه با Config بدون TypeError.
    $t->run('SecurityMonitor factory با Config بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = SecurityMonitorEngineFactory::create(new Config());
        $t->assertInstanceOf(SecurityMonitorEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // MEDIUM: ۵ افزایش → red + لاگ error.
    $t->run('SecurityMonitor ۵ افزایش → red + logger error', function () use ($t): void {
        $config = new Config();
        $logger = new LoggerEngine();
        $monitor = new SecurityMonitorEngine($config, new CacheEngine(), $logger);
        for ($i = 0; $i < 5; $i++) {
            $monitor->increment('failed_login');
        }
        $status = $monitor->status();
        $t->assertSame('red', $status['threat_level'], 'پس از ۵ افزایش (آستانه ۵) باید red باشد');
        $t->assertSame(5, $status['total']);
        $t->assertTrue($logger->countByLevel('error') >= 1, 'گذار به red باید یک خطای logger ثبت کند');
    });

    // MEDIUM: clear → green.
    $t->run('SecurityMonitor clear → green (بازیابی)', function () use ($t): void {
        $config = new Config();
        $monitor = new SecurityMonitorEngine($config, new CacheEngine());
        for ($i = 0; $i < 5; $i++) {
            $monitor->increment('csrf_fail');
        }
        $t->assertSame('red', $monitor->status()['threat_level']);
        $monitor->clear();
        $status = $monitor->status();
        $t->assertSame('green', $status['threat_level'], 'clear باید سطح را به green برگرداند');
        $t->assertSame(0, $status['total']);
        // clear یک رخداد
        $monitor->increment('failed_login');
        $monitor->increment('failed_login');
        $monitor->clear('failed_login');
        $t->assertSame(0, $monitor->counter('failed_login'), 'clear(event) باید فقط آن رخداد را صفر کند');
    });

    // MEDIUM: decay پنجره‌ای — عبور Clock از پنجره → green.
    $t->run('SecurityMonitor decay: عبور Clock از پنجره → green', function () use ($t): void {
        $config = new Config();
        $config->set('security.monitor.window_seconds', 60);
        $config->set('security.monitor.threshold', 3);
        $clock = new ClockEngine();
        $now = new \DateTimeImmutable('2026-12-07T12:00:00+00:00');
        $clock->freezeAt($now);
        $monitor = new SecurityMonitorEngine($config, new CacheEngine(), null, $clock);
        for ($i = 0; $i < 3; $i++) {
            $monitor->increment('failed_login');
        }
        $t->assertSame('red', $monitor->status()['threat_level'], 'درون پنجره باید red باشد');
        // ۱۰ دقیقه بعد (پس از پنجره ۶۰ثانیه) → decay → green.
        $clock->freezeAt($now->modify('+10 minutes'));
        $status = $monitor->status();
        $t->assertSame('green', $status['threat_level'], 'پس از عبور پنجره باید counters decay و green شود');
        $t->assertSame(0, $monitor->counter('failed_login'));
        $clock->unfreeze();
    });

    // MEDIUM: آستانه از Config.
    $t->run('SecurityMonitor آستانه از Config (security.monitor.threshold)', function () use ($t): void {
        $config = new Config();
        $config->set('security.monitor.threshold', 3);
        $monitor = new SecurityMonitorEngine($config);
        $monitor->increment('rate_limited');
        $monitor->increment('rate_limited');
        $t->assertSame('yellow', $monitor->status()['threat_level'], '۲ < ۳ → yellow');
        $monitor->increment('rate_limited');
        $t->assertSame('red', $monitor->status()['threat_level'], '۳ >= ۳ → red');
    });

    // MEDIUM: onRed هوک گذار به red.
    $t->run('SecurityMonitor onRed: هوک گذار به red فراخوانی می‌شود', function () use ($t): void {
        $config = new Config();
        $config->set('security.monitor.threshold', 2);
        $monitor = new SecurityMonitorEngine($config);
        $fired = false;
        $monitor->onRed(static function () use (&$fired): void {
            $fired = true;
        });
        $monitor->increment('captcha_fail');
        $t->assertFalse($fired, '۱ افزایش نباید هوک red بزند');
        $monitor->increment('captcha_fail');
        $t->assertTrue($fired, 'گذار به red باید هوک را فراخوانی کند');
    });

    // useThreshold بازنویسی آستانه.
    $t->run('SecurityMonitor useThreshold بازنویسی آستانه سراسری', function () use ($t): void {
        $config = new Config();
        $monitor = new SecurityMonitorEngine($config);
        $monitor->increment('failed_login');
        $t->assertSame('yellow', $monitor->status()['threat_level']); // ۱ < ۵
        $monitor->useThreshold(1);
        $t->assertSame('red', $monitor->status()['threat_level'], 'useThreshold(1) → ۱ >= ۱ → red');
    });

    // مانیفست + dependsOn.
    $t->run('SecurityMonitor مانیفست + dependsOn (cache+logger افزوده شد)', function () use ($t): void {
        $e = SecurityMonitorEngineFactory::create(new Config());
        $m = $e->manifest();
        $t->assertSame('engine.security-monitor', $m->id);
        $t->assertSame('observability', $m->group);
        $t->assertSame(490, $m->phase);
        $t->assertSame(['engine.config', 'engine.cache', 'engine.logger'], $m->dependsOn, 'cache+logger افزوده شد');
    });
};
