<?php

declare(strict_types=1);

use Tavaan\Core\Contracts\CoordinatorContract;
use Tavaan\Core\Contracts\EngineContract;
use Tavaan\Core\Contracts\KitContract;
use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Core\Contracts\ModuleContract;
use Tavaan\Core\Contracts\PluginContract;
use Tavaan\Core\Contracts\ServiceContract;
use Tavaan\Core\Contracts\ThemeContract;
use Tavaan\Core\Contracts\Type0101LifecycleContract;
use Tavaan\Core\Contracts\Type0102LifecycleContract;
use Tavaan\Core\Contracts\Type0103LifecycleContract;
use Tavaan\Core\Contracts\Type0104LifecycleContract;
use Tavaan\Core\Contracts\Type0105LifecycleContract;
use Tavaan\Core\Contracts\Type0106LifecycleContract;
use Tavaan\Tests\TestRunner;

/**
 * تست قراردادهای پایه — DoD گام ۱، معیار ۲:
 * «قراردادهای پایهٔ شش‌گانه پیاده و نوع‌دهی‌شده».
 */

/** موتور نمونه برای سنجش چرخهٔ عمر مطابق قرارداد. */
final class SampleEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.sample',
            version: '0.1.0',
            name: 'SampleEngine',
            persianName: 'موتور نمونه',
        );
    }
}

return static function (TestRunner $t): void {
    // ۱) شش قالب نوع همگی LifecycleContract را گسترش می‌دهند
    $t->run('شش قرارداد Type01xx از LifecycleContract ارث می‌برند', function () use ($t): void {
        $types = [
            Type0101LifecycleContract::class, Type0102LifecycleContract::class,
            Type0103LifecycleContract::class, Type0104LifecycleContract::class,
            Type0105LifecycleContract::class, Type0106LifecycleContract::class,
        ];
        foreach ($types as $type) {
            $t->assertTrue(
                is_subclass_of($type, LifecycleContract::class),
                "{$type} باید LifecycleContract را گسترش دهد",
            );
        }
    });

    // ۲) نام‌های معنایی به قالب‌های درست متصل‌اند
    $t->run('نام‌های معنایی قراردادها به قالب درست متصل هستند', function () use ($t): void {
        $map = [
            EngineContract::class => Type0101LifecycleContract::class,
            ModuleContract::class => Type0102LifecycleContract::class,
            PluginContract::class => Type0103LifecycleContract::class,
            ServiceContract::class => Type0104LifecycleContract::class,
            ThemeContract::class => Type0105LifecycleContract::class,
            KitContract::class => Type0106LifecycleContract::class,
        ];
        foreach ($map as $alias => $parent) {
            $t->assertTrue(is_subclass_of($alias, $parent), "{$alias} باید {$parent} را گسترش دهد");
        }
    });

    // ۳) پیاده‌سازی موتور نمونه چرخهٔ عمر قطعی را رعایت می‌کند
    $t->run('چرخهٔ عمر register → boot → shutdown مطابق قرارداد است', function () use ($t): void {
        $engine = new SampleEngine();
        $t->assertSame(LifecycleContract::STATE_NEW, $engine->state());

        $engine->register();
        $t->assertSame(LifecycleContract::STATE_REGISTERED, $engine->state());

        $engine->boot();
        $t->assertSame(LifecycleContract::STATE_BOOTED, $engine->state());

        $engine->shutdown();
        $t->assertSame(LifecycleContract::STATE_SHUTDOWN, $engine->state());
    });

    // ۴) EngineContract متدهای manifest و چرخهٔ عمر را الزامی می‌کند
    $t->run('EngineContract مانیفست و چرخهٔ عمر را الزامی می‌کند', function () use ($t): void {
        $methods = (new ReflectionClass(EngineContract::class))->getMethods();
        $names = array_map(static fn ($m): string => $m->getName(), $methods);
        sort($names);
        $t->assertSame(['boot', 'manifest', 'register', 'shutdown', 'state'], $names);
    });

    // ۵) CoordinatorContract مانیفست و coordinate را الزامی می‌کند
    $t->run('CoordinatorContract مانیفست و coordinate را الزامی می‌کند', function () use ($t): void {
        $names = array_map(
            static fn ($m): string => $m->getName(),
            (new ReflectionClass(CoordinatorContract::class))->getMethods(),
        );
        sort($names);
        $t->assertSame(['coordinate', 'manifest'], $names);
    });

    // ۶) مانیفست تغییرناپذیر است (readonly)
    $t->run('مانیفست تغییرناپذیر (readonly) است', function () use ($t): void {
        $m = new Manifest(id: 'engine.errorhandler', version: '1.0.0');
        $reflection = new ReflectionClass($m);
        $t->assertTrue($reflection->isReadonly(), 'Manifest باید final readonly باشد');

        $t->expectException(\Error::class, static function () use ($m): void {
            /** @psalm-suppress UndefinedPropertyAssignment */
            $m->id = 'engine.other'; // @phpstan-ignore-line
        }, 'تغییر مانیفست readonly باید خطا دهد');
    });

    // ۷) fromArray / toArray رفت و برگت کامل دارند
    $t->run('fromArray و toArray رفت‌وبرگشت کامل دارند', function () use ($t): void {
        $data = [
            'id' => 'engine.errorhandler',
            'version' => '1.0.0',
            'name' => 'ErrorHandler',
            'persian_name' => 'مدیریت خطا',
            'contract' => 'EngineContract',
            'number' => 1,
            'layer' => 0,
            'phase' => 0,
            'group' => 'kernel',
            'profile' => ['shared', 'full'],
            'survival' => 'vital',
            'depends_on' => [],
            'swappable' => false,
            'min_implementations' => 1,
        ];
        $m = Manifest::fromArray($data);
        $t->assertSame('engine.errorhandler', $m->id);
        $t->assertSame('مدیریت خطا', $m->persianName);
        $t->assertSame(['shared', 'full'], $m->profile);
        $t->assertSame('vital', $m->survival);

        $back = $m->toArray();
        unset($data['number']); // number در شیء مقدار گام ۱ نگه‌داری نمی‌شود
        foreach ($data as $key => $value) {
            $t->assertSame($value, $back[$key], "فیلد {$key} در رفت‌وبرگشت تغییر کرده است");
        }
    });
};
