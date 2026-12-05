<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Kernel\ConfigContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;

use function strlen;

/**
 * موتور ۴ — Config: پیکربندی نقطه‌دار (layer 1، phase 30، group kernel).
 *
 * دسترسی dot-key به گروه‌ها با پیش‌فرض و قفل (freeze)؛ پس از قفل، تغییر = استثنا.
 * وابستگی: engine.environment.
 */
final class Config implements ConfigContract
{
    /** @var array<string, mixed> */
    private array $items = [];
    private bool $frozen = false;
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
            id: 'engine.config',
            version: '0.1.0',
            name: 'Config',
            persianName: 'پیکربندی',
            contract: 'ConfigContract',
            layer: 1,
            phase: 30,
            group: 'kernel',
            dependsOn: ['engine.environment'],
        );
    }

    /**
     * تنظیم مقدار با کلید نقطه‌دار؛ پس از freeze ممنوع.
     *
     * @param mixed $value
     */
    public function set(string $key, mixed $value): void
    {
        if ($this->frozen) {
            ConfigInvalid::raise(
                'پیکربندی قفل است؛ تغییر مجاز نیست — config is frozen: ' . $key,
                ['key' => $key],
            );
        }
        if (strlen($key) === 0) {
            ConfigInvalid::raise('کلید خالی مجاز نیست — empty config key', []);
        }
        $segments = explode('.', $key);
        $node = &$this->items;
        foreach ($segments as $segment) {
            if (!isset($node[$segment]) || !is_array($node[$segment])) {
                $node[$segment] = [];
            }
            $node = &$node[$segment];
        }
        $node = $value;
    }

    /** خواندن با کلید نقطه‌دار و پیش‌فرض. */
    public function get(string $key, mixed $default = null): mixed
    {
        $node = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return $default;
            }
            $node = $node[$segment];
        }

        return $node;
    }

    /** مقدار الزامی؛ غیبت = ConfigNotFound. */
    public function required(string $key): mixed
    {
        if (!$this->has($key)) {
            ConfigNotFound::raise(
                'کلید پیکربندی الزامی یافت نشد — required config key missing: ' . $key,
                ['key' => $key],
            );
        }

        return $this->get($key);
    }

    public function has(string $key): bool
    {
        $node = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return false;
            }
            $node = $node[$segment];
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function group(string $name): array
    {
        $node = $this->get($name, []);

        return is_array($node) ? $node : [];
    }

    /** قفل پیکربندی پس از بوت کامل (بدون silent failure). */
    public function freeze(): void
    {
        $this->frozen = true;
    }

    public function isFrozen(): bool
    {
        return $this->frozen;
    }
}
