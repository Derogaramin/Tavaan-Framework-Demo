<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Kernel\ContainerContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Container\BindingCycle;
use Tavaan\Exception\Container\BindingNotFound;
use Tavaan\Exception\Container\BindingResolution;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;
use Tavaan\Exception\TavaanException;

/**
 * موتور ۵ — Container: ظرف تزریق وابستگی (layer 0، phase 40، group kernel).
 *
 * رفتار متقارن: bind ↔ unbind، singleton ↔ forget، instance ↔ replace —
 * هر عملیات معکوس‌پذیر و قابل تست است (DoD گام ۲، معیار ۲).
 * خود-سیم‌کشی سازنده برای کلاس‌های concrete و تشخیص چرخهٔ حل‌وفصل.
 * وابستگی: engine.config.
 */
final class Container implements ContainerContract
{
    /** @var array<string, string|callable> نگاشت انتزاع → concrete یا کارخانه */
    private array $bindings = [];

    /** @var array<string, bool> اتصال‌های singleton */
    private array $singletons = [];

    /** @var array<string, object> نمونه‌های ساخته‌شده (singleton/instance) */
    private array $instances = [];

    /** @var list<string> زنجیرهٔ حل‌وفصل برای تشخیص چرخه */
    private array $resolutionStack = [];

    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        if ($this->state !== LifecycleContract::STATE_NEW && $this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('register فقط از حالت new مجاز است — register only allowed from new', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        if ($this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('بوت بدون register مجاز نیست — boot before register', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        if ($this->state !== LifecycleContract::STATE_BOOTED) {
            EngineShutdown::raise('خاموشی فقط از حالت booted مجاز است — shutdown only from booted', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.container',
            version: '0.1.0',
            name: 'Container',
            persianName: 'ظرف تزریق وابستگی',
            contract: 'ContainerContract',
            layer: 0,
            phase: 40,
            group: 'kernel',
            dependsOn: ['engine.config'],
        );
    }

    /**
     * اتصال انتزاع به concrete یا کارخانه (معکوس: unbind).
     *
     * @param string|callable $concrete
     */
    public function bind(string $abstract, string|callable $concrete, bool $singleton = false): void
    {
        $this->bindings[$abstract] = $concrete;
        unset($this->instances[$abstract]);
        if ($singleton) {
            $this->singletons[$abstract] = true;
        } else {
            unset($this->singletons[$abstract]);
        }
    }

    /** حذف اتصال (معکوس bind). */
    public function unbind(string $abstract): void
    {
        unset($this->bindings[$abstract], $this->singletons[$abstract], $this->instances[$abstract]);
    }

    /** ثبت نمونهٔ آماده (معکوس: replace). */
    public function instance(string $abstract, object $object): void
    {
        $this->instances[$abstract] = $object;
    }

    /** جایگزینی نمونه (معکوس instance). */
    public function replace(string $abstract, object $object): void
    {
        if (!isset($this->instances[$abstract])) {
            BindingNotFound::raise(
                'نمونه‌ای برای جایگزینی وجود ندارد — no instance to replace: ' . $abstract,
                ['abstract' => $abstract],
            );
        }
        $this->instances[$abstract] = $object;
    }

    public function bound(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    public function forget(string $abstract): void
    {
        unset($this->instances[$abstract]);
    }

    /**
     * حل‌وفصل یک انتزاع یا کلاس؛ با خود-سیم‌کشی سازنده و تشخیص چرخه.
     *
     * @throws BindingNotFound انتزاع ثبت‌نشده
     * @throws BindingCycle    چرخهٔ حل‌وفصل
     * @throws BindingResolution شکست ساخت
     */
    public function resolve(string $abstract): object
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (in_array($abstract, $this->resolutionStack, true)) {
            $chain = [...$this->resolutionStack, $abstract];
            BindingCycle::raise(
                'چرخهٔ حل‌وفصل ظرف — container resolution cycle: ' . implode(' → ', $chain),
                ['chain' => $chain],
            );
        }

        $binding = $this->bindings[$abstract] ?? $abstract;
        if (!isset($this->bindings[$abstract]) && !class_exists($abstract) && !interface_exists($abstract)) {
            BindingNotFound::raise(
                'اتصال یافت نشد — binding not found: ' . $abstract,
                ['abstract' => $abstract],
            );
        }

        $this->resolutionStack[] = $abstract;
        try {
            $object = is_callable($binding)
                ? $binding($this)
                : $this->instantiate((string) $binding);
        } catch (TavaanException $e) {
            array_pop($this->resolutionStack);
            throw $e;
        } catch (\Throwable $e) {
            array_pop($this->resolutionStack);
            BindingResolution::raise(
                'شکست در حل اتصال — binding resolution failed: ' . $abstract . ' (' . $e->getMessage() . ')',
                ['abstract' => $abstract],
                $e,
            );
        }
        array_pop($this->resolutionStack);

        // سازگاری نوع: اگر انتزاع یک اینترفیس باشد، concrete باید آن را پیاده کند
        if (interface_exists($abstract) && !($object instanceof $abstract)) {
            BindingResolution::raise(
                'نوع concrete با انتزاع ناسازگار است — concrete does not implement abstract: ' . $abstract,
                ['abstract' => $abstract, 'concrete' => $object::class],
            );
        }

        if (isset($this->singletons[$abstract])) {
            $this->instances[$abstract] = $object;
        }

        return $object;
    }

    /** ساخت کلاس concrete با خود-سیم‌کشی سازنده. */
    private function instantiate(string $class): object
    {
        if (!class_exists($class)) {
            BindingNotFound::raise(
                'کلاس concrete وجود ندارد — concrete class missing: ' . $class,
                ['class' => $class],
            );
        }
        $reflection = new \ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            BindingResolution::raise(
                'کلاس concrete قابل ساخت نیست (انتزاع/abstract) — not instantiable: ' . $class,
                ['class' => $class],
            );
        }
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }
        $args = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            $typeName = ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) ? $type->getName() : null;
            if ($typeName !== null) {
                $args[] = $this->resolve($typeName);
                continue;
            }
            if ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
                continue;
            }
            BindingResolution::raise(
                'پارامتر سازندهٔ حل‌ناشدنی — unresolvable constructor parameter: ' . $class . '::' . $param->getName(),
                ['class' => $class, 'parameter' => $param->getName()],
            );
        }

        return $reflection->newInstanceArgs($args);
    }
}
