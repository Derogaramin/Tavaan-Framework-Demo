<?php

declare(strict_types=1);

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\Autoloader;
use Tavaan\Engines\Config;
use Tavaan\Engines\Container;
use Tavaan\Engines\Environment;
use Tavaan\Engines\ErrorHandler\ErrorHandler;
use Tavaan\Engines\Utility\ArrayEngine;
use Tavaan\Engines\Utility\ClockEngine;
use Tavaan\Engines\Utility\DateEngine;
use Tavaan\Engines\Utility\JsonEngine;
use Tavaan\Engines\Utility\MathEngine;
use Tavaan\Engines\Utility\NumberEngine;
use Tavaan\Engines\Utility\StringEngine;
use Tavaan\Exception\Manifest\Conflict as ManifestConflict;
use Tavaan\Kernel\Boot;
use Tavaan\Manifest\Check;
use Tavaan\Manifest\Reader;
use Tavaan\Tests\TestRunner;

/**
 * تست یکپارچه بوت هسته — DoD گام ۲ (معیار ۵ + مانیفست هر موتور).
 */

/** مانیفست‌های روی دیسک را می‌سازد و موتورهای گام ۲ را ثبت می‌کند. */
function kernelTestEngines(): array
{
    return [
        'engine.errorhandler' => new ErrorHandler(),
        'engine.autoloader'   => new Autoloader(),
        'engine.environment'  => new Environment(),
        'engine.config'       => new Config(),
        'engine.container'    => new Container(),
        'engine.string'       => new StringEngine(),
        'engine.array'        => new ArrayEngine(),
        'engine.number'       => new NumberEngine(),
        'engine.date'         => new DateEngine(),
        'engine.math'         => new MathEngine(),
        'engine.json'         => new JsonEngine(),
        'engine.clock'        => new ClockEngine(),
    ];
}

return static function (TestRunner $t): void {
    // ۱) مانیفست هر ۱۲ موتور معتبر است (هم کد، هم فایل رسمی روی دیسک)
    $t->run('مانیفست هر ۱۲ موتور گام ۲ معتبر است (کد + فایل رسمی)', function () use ($t): void {
        foreach (kernelTestEngines() as $id => $engine) {
            $t->assertSame([], Check::validate($engine->manifest()->toArray()), "مانیفست کد {$id} نامعتبر است");
        }
        $kernelIds = array_keys(kernelTestEngines());
        $matched = 0;
        foreach (glob(__DIR__ . '/../manifests/engine-*.json') as $file) {
            $m = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            if (!in_array($m['id'], $kernelIds, true)) {
                continue;
            }
            $matched++;
            $t->assertSame([], Check::validate($m), 'مانیفست دیسک نامعتبر: ' . basename($file));
            Reader::register($m);
            $loaded = Reader::load((string) $m['id']);
            $t->assertSame($m['id'], $loaded['id']);
        }
        $t->assertSame(count($kernelIds), $matched, 'هر ۱۲ موتور هسته باید مانیفست رسمی داشته باشند');
        Reader::reset();
    });

    // ۲) هم‌خوانی مانیفست کد با مانیفست رسمی روی دیسک (قاعدهٔ AUDIT_INCONSISTENT)
    $t->run('مانیفست کد هر موتور با مانیفست رسمی دیسک هم‌خوان است', function () use ($t): void {
        foreach (kernelTestEngines() as $id => $engine) {
            $file = null;
            foreach (glob(__DIR__ . '/../manifests/engine-*.json') as $candidate) {
                $m = json_decode((string) file_get_contents($candidate), true, 512, JSON_THROW_ON_ERROR);
                if ($m['id'] === $id) {
                    $file = $m;
                    break;
                }
            }
            $t->assertTrue($file !== null, "فایل مانیفست {$id} یافت نشد");
            $code = $engine->manifest()->toArray();
            foreach (['name', 'contract', 'layer', 'phase', 'group', 'survival'] as $field) {
                $t->assertSame($file[$field], $code[$field] ?? ($field === 'contract' ? 'EngineContract' : null), "ناهم‌خوانی {$field} در {$id}");
            }
            $t->assertSame($file['depends_on'], $code['depends_on'], "ناهم‌خوانی depends_on در {$id}");
        }
    });

    // ۳) ترتیب توپولوژیک بوت: errorhandler اول؛ config پیش از container؛ clock پیش از date
    $t->run('ترتیب فعال‌سازی وابستگی‌محور است (قاعدهٔ فاز ADR-002)', function () use ($t): void {
        $boot = new Boot(kernelTestEngines());
        $order = $boot->resolveOrder();
        $t->assertSame(12, count($order));
        $t->assertSame('engine.errorhandler', $order[0], 'errorhandler باید اول باشد');
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.config'] < $pos['engine.container'], 'config باید پیش از container فعال شود');
        $t->assertTrue($pos['engine.clock'] < $pos['engine.date'], 'clock باید پیش از date فعال شود');
        $t->assertTrue($pos['engine.environment'] < $pos['engine.config'], 'environment پیش از config');
    });

    // ۴) بوت کامل: همهٔ موتورها سالم؛ خاموشی معکوس سبز
    $t->run('بوت کامل پشتهٔ هسته سبز است و خاموشی معکوس کار می‌کند', function () use ($t): void {
        $engines = kernelTestEngines();
        $boot = new Boot($engines);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پس از بوت، کل پشته باید سالم باشد');
        $t->assertSame(12, count($boot->bootedIds()));
        foreach ($engines as $id => $engine) {
            $t->assertSame('booted', $engine->state(), "{$id} باید booted باشد");
        }
        $boot->shutdown();
        $t->assertFalse($boot->isHealthy());
        foreach ($engines as $id => $engine) {
            $t->assertSame('shutdown', $engine->state(), "{$id} باید shutdown باشد");
        }
    });

    // ۵) چرخهٔ وابستگی در سطح پشته: بدون بوت، استثنای نوع‌دار
    $t->run('چرخهٔ وابستگی موتورها پیش از بوت با استثنا رد می‌شود', function () use ($t): void {
        $mk = static function (string $id, array $deps): EngineContract {
            return new class($id, $deps) implements EngineContract {
                public function __construct(
                    private readonly string $id,
                    private readonly array $deps,
                ) {}

                public function register(): void {}

                public function boot(): void {}

                public function shutdown(): void {}

                public function state(): string
                {
                    return 'new';
                }

                public function manifest(): Manifest
                {
                    return new Manifest(id: $this->id, version: '0.1.0', name: 'Fake', persianName: 'ساختگی', dependsOn: $this->deps);
                }
            };
        };
        $boot = new Boot([
            'engine.a' => $mk('engine.a', ['engine.b']),
            'engine.b' => $mk('engine.b', ['engine.a']),
        ]);
        $t->expectException(ManifestConflict::class, static function () use ($boot): void {
            $boot->resolveOrder();
        }, 'چرخه باید با MANIFEST_DEPS_CYCLE رد شود');
    });
};
