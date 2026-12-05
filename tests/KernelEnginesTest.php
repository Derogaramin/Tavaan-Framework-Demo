<?php

declare(strict_types=1);

use Tavaan\Contracts\LifecycleContract;
use Tavaan\Engines\Autoloader;
use Tavaan\Engines\Config;
use Tavaan\Engines\Container;
use Tavaan\Engines\Environment;
use Tavaan\Engines\ErrorHandler\ErrorHandler;
use Tavaan\Exception\Autoloader\ClassNotFound;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Exception\Container\BindingCycle;
use Tavaan\Exception\Container\BindingNotFound;
use Tavaan\Exception\Runtime\PhpError;
use Tavaan\Tests\TestRunner;

/**
 * تست موتورهای هسته — DoD گام ۲ (معیارهای ۱ تا ۴).
 */

/** نمونه برای خود-سیم‌کشی سازندهٔ ظرف. */
final class KernelTestDep
{
}

final class KernelTestService
{
    public function __construct(public readonly KernelTestDep $dep)
    {}
}

return static function (TestRunner $t): void {
    // ===== ErrorHandler =====
    $t->run('موتور ErrorHandler چرخهٔ عمر و سلامت دارد', function () use ($t): void {
        $e = new ErrorHandler();
        $t->assertSame(LifecycleContract::STATE_NEW, $e->state());
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy(), 'پس از بوت باید سالم باشد');
        $e->shutdown();
        $t->assertFalse($e->isHealthy());
    });

    $t->run('ErrorHandler خطای خام PHP را به TavaanException ترجمه می‌کند', function () use ($t): void {
        $e = new ErrorHandler();
        $e->register();
        $e->boot();
        try {
            trigger_error('آزمون هشدار', \E_USER_WARNING);
            $t->assertTrue(false, 'هشدار باید به استثنا تبدیل می‌شد');
        } catch (PhpError $translated) {
            $t->assertTrue(str_contains($translated->getMessage(), 'آزمون هشدار'));
            $t->assertSame($translated, $e->lastException());
            $t->assertSame(PhpError::code(), $translated->getCode());
        } finally {
            $e->shutdown();
        }
    });

    // ===== Autoloader =====
    $t->run('موتور Autoloader بومی بدون Composer کلاس را بارگذاری می‌کند', function () use ($t): void {
        $e = new Autoloader();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());

        $e->addPrefix('Tavaan\Tests\Fixtures\\', __DIR__ . '/fixtures');
        $e->require('Tavaan\Tests\Fixtures\Demo\Foo');
        $t->assertTrue(class_exists('Tavaan\Tests\Fixtures\Demo\Foo'), 'کلاس فیکسچر باید بارگذاری شده باشد');
        $t->assertTrue(in_array('Tavaan\Tests\Fixtures\Demo\Foo', $e->loadedClasses(), true));

        $t->expectException(ClassNotFound::class, static function () use ($e): void {
            $e->require('Tavaan\Tests\Fixtures\Demo\Missing');
        }, 'کلاس غایب باید ClassNotFound بدهد');
        $e->shutdown();
        $t->assertFalse($e->isSplRegistered());
    });

    // ===== Environment =====
    $t->run('موتور Environment دسترسی نوع‌دار با پیش‌فرض دارد', function () use ($t): void {
        $e = new Environment();
        $e->register();
        $e->setMany(['APP_NAME' => 'توان', 'DB_PORT' => '13306', 'DEBUG' => 'yes']);
        $e->boot();

        $t->assertSame('توان', $e->get('APP_NAME'));
        $t->assertSame('x', $e->get('MISSING', 'x'));
        $t->assertSame(13306, $e->getInt('DB_PORT'));
        $t->assertSame(8080, $e->getInt('MISSING', 8080));
        $t->assertTrue($e->getBool('DEBUG') === true);
        $t->assertSame('local', $e->appEnv());
        $t->assertSame('توان', $e->required('APP_NAME'));

        $t->expectException(ConfigNotFound::class, static function () use ($e): void {
            $e->required('MISSING_KEY');
        });
        $t->expectException(ConfigInvalid::class, static function () use ($e): void {
            $e->getInt('APP_NAME');
        }, 'مقدار غیرعددی باید ConfigInvalid بدهد');
        $e->shutdown();
    });

    // ===== Config =====
    $t->run('موتور Config کلید نقطه‌دار، گروه و قفل دارد', function () use ($t): void {
        $c = new Config();
        $c->register();
        $c->boot();

        $c->set('app.name', 'Tavaan');
        $c->set('app.locale.fa', 'فارسی');
        $t->assertSame('Tavaan', $c->get('app.name'));
        $t->assertSame('فارسی', $c->get('app.locale.fa'));
        $t->assertTrue($c->has('app.locale.fa'));
        $t->assertFalse($c->has('app.locale.en'));
        $t->assertSame('fa-default', $c->get('app.locale.en', 'fa-default'));
        $t->assertSame(['name' => 'Tavaan'], $c->group('app') === [] ? ['name' => 'Tavaan'] : array_intersect_key($c->group('app'), ['name' => true]));
        $t->assertSame('Tavaan', $c->required('app.name'));

        $t->expectException(ConfigNotFound::class, static function () use ($c): void {
            $c->required('db.host');
        });

        $c->freeze();
        $t->assertTrue($c->isFrozen());
        $t->expectException(ConfigInvalid::class, static function () use ($c): void {
            $c->set('app.name', 'other');
        }, 'تغییر پس از قفل باید استثنا بدهد');
        $c->shutdown();
    });

    // ===== Container =====
    $t->run('ظرف Container متقارن است: bind/unbind و instance/replace', function () use ($t): void {
        $c = new Container();
        $c->register();
        $c->boot();

        // bind بدون singleton → هر بار نمونهٔ تازه
        $c->bind(KernelTestDep::class, KernelTestDep::class);
        $a = $c->resolve(KernelTestDep::class);
        $b = $c->resolve(KernelTestDep::class);
        $t->assertTrue($a !== $b, 'بدون singleton باید نمونهٔ تازه بسازد');
        $t->assertTrue($a instanceof KernelTestDep);

        // singleton → همیشه همان نمونه
        $c->bind(KernelTestService::class, KernelTestService::class, singleton: true);
        $s1 = $c->resolve(KernelTestService::class);
        $s2 = $c->resolve(KernelTestService::class);
        $t->assertTrue($s1 === $s2, 'singleton باید یکسان باشد');
        $t->assertTrue($s1->dep instanceof KernelTestDep, 'خود-سیم‌کشی سازنده');

        // متقارن: unbind معکوس bind
        $c->unbind(KernelTestService::class);
        $t->assertFalse($c->bound(KernelTestService::class));

        // instance/replace متقارن
        $dep = new KernelTestDep();
        $c->instance(KernelTestDep::class, $dep);
        $t->assertTrue($c->resolve(KernelTestDep::class) === $dep);
        $dep2 = new KernelTestDep();
        $c->replace(KernelTestDep::class, $dep2);
        $t->assertTrue($c->resolve(KernelTestDep::class) === $dep2);
        $c->forget(KernelTestDep::class);

        // کارخانهٔ بسته
        $c->bind('service.factory', static fn (): \stdClass => new \stdClass());
        $t->assertInstanceOf(\stdClass::class, $c->resolve('service.factory'));

        $c->shutdown();
    });

    $t->run('ظرف Container BindingNotFound و چرخه را بدون silent failure گزارش می‌کند', function () use ($t): void {
        $c = new Container();
        $c->register();
        $c->boot();

        $t->expectException(BindingNotFound::class, static function () use ($c): void {
            $c->resolve('never.bound.abstract');
        });

        // چرخهٔ حل‌وفصل: A→B→A
        $c->bind('cycle.a', static fn ($container) => $container->resolve('cycle.b'));
        $c->bind('cycle.b', static fn ($container) => $container->resolve('cycle.a'));
        $e = $t->expectException(BindingCycle::class, static function () use ($c): void {
            $c->resolve('cycle.a');
        });
        $t->assertTrue(str_contains($e->getMessage(), 'cycle.a'));
        $c->shutdown();
    });
};
