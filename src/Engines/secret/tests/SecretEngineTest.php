<?php

declare(strict_types=1);

use Tavaan\Engines\Environment;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Engines\Secret\SecretEngineFactory;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Secret (موتور ۲۹).
 *
 * پوشش: verify زمان-ثابت (درست/غلط/کلید غایب بدون استثنا)، zeroization در
 * shutdown، required غایب → ConfigNotFound، loadFromEnvironment نادیده‌گرفتن
 * مقادیر خالی، شناسه‌های مانیفست.
 */

return static function (TestRunner $t): void {
    $t->run('Secret verify: کلید درست=true، غلط=false، غایب=false (بدون استثنا)', function () use ($t): void {
        $s = new SecretEngine();
        $s->set('webhook-key', 'tavaan-webhook-secret-123');
        $t->assertTrue($s->verify('webhook-key', 'tavaan-webhook-secret-123'), 'verify با مقدار درست باید true');
        $t->assertFalse($s->verify('webhook-key', 'wrong-value'), 'verify با مقدار غلط باید false');
        // کلید غایب: false بدون استثنا (نه نشت وجود/عدم وجود)
        $t->assertFalse($s->verify('missing-key', 'anything'), 'verify کلید غایب باید false بدون استثنا');
    });

    $t->run('Secret shutdown: zeroization → get() برمی‌گردد null', function () use ($t): void {
        $s = new SecretEngine();
        $s->register();
        $s->boot();
        $s->set('api-key', 'sk-live-abcdef');
        $t->assertSame('sk-live-abcdef', $s->get('api-key'));
        $s->shutdown();
        $t->assertNull($s->get('api-key'), 'پس از shutdown راز باید صفر/پاک شده باشد');
        $t->assertFalse($s->has('api-key'), 'has پس از shutdown باید false');
    });

    $t->run('Secret required غایب → ConfigNotFound', function () use ($t): void {
        $s = new SecretEngine();
        $t->expectException(ConfigNotFound::class, static function () use ($s): void {
            $s->required('never-set');
        }, 'required کلید غایب باید ConfigNotFound بدهد');
    });

    $t->run('Secret loadFromEnvironment مقادیر خالی را نادیده می‌گیرد', function () use ($t): void {
        $env = new Environment();
        $env->setMany([
            'TAVAAN_FILLED' => 'value-1',
            'TAVAAN_EMPTY' => '',
        ]);
        $s = new SecretEngine();
        $s->loadFromEnvironment($env, ['TAVAAN_FILLED', 'TAVAAN_EMPTY', 'TAVAAN_ABSENT']);
        $t->assertSame('value-1', $s->get('TAVAAN_FILLED'), 'مقدار پر باید بارگذاری شود');
        $t->assertNull($s->get('TAVAAN_EMPTY'), 'مقدار خالی باید نادیده گرفته شود');
        $t->assertNull($s->get('TAVAAN_ABSENT'), 'کلید غایب باید نادیده گرفته شود');
    });

    $t->run('SecretEngine مانیفست + بدون وابستگی', function () use ($t): void {
        $s = SecretEngineFactory::create();
        $m = $s->manifest();
        $t->assertSame('engine.secret', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(380, $m->phase);
        $t->assertSame([], $m->dependsOn, 'Secret وابستگی ندارد (Environment آرگومان متد است)');
    });
};
