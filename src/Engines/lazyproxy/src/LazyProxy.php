<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

use Tavaan\Exception\Infrastructure\Hydration;

/**
 * پروکسی تنبل — بارگذاری واقعی فقط در نخستین دسترسی.
 *
 * نگاشت بارگذار Closure به یک نمای فقط‌خواندنی از شیء هدف:
 *  - __debugInfo: فقط loaded + targetClass را لو می‌دهد (هرگز Closure یا هدف خام —
 *    جلوگیری از نشت اعتبار/اتصال عبر var_dump).
 *  - شمارندهٔ عمق بازگشت (MAX_DEPTH=16): اگر بارگذار به‌طور بازگشتی load() را فراخواند
 *    یا خود پروکسی را برگرداند، پس از حد، Hydration پرتاب می‌شود (نه segfault).
 *  - هدف null → Hydration صریح (بدون fallback به stdClass).
 *  - __set همواره رد می‌شود (نما فقط‌خواندنی است).
 *  - dispose(): آزادسازی target + loader برای فرآیندهای طولانی‌مدت.
 */
final class LazyProxy
{
    /** بیشینهٔ عمق بارگذاری بازگشتی پیش از پرتاب. */
    public const MAX_DEPTH = 16;

    private ?object $target = null;

    private bool $loaded = false;

    private int $depth = 0;

    public function __construct(private ?\Closure $loader)
    {
    }

    public function __get(string $name): mixed
    {
        return $this->load()->{$name};
    }

    /** @param list<mixed> $args */
    public function __call(string $method, array $args): mixed
    {
        return $this->load()->{$method}(...$args);
    }

    public function __isset(string $name): bool
    {
        $target = $this->load();

        return isset($target->{$name});
    }

    public function __set(string $name, mixed $value): never
    {
        Hydration::raise(
            'پروکسی فقط‌خواندنی است — proxy is a read-only view',
            ['property' => $name],
        );
    }

    public function __toString(): string
    {
        $target = $this->load();
        if (!($target instanceof \Stringable) && !is_string($target)) {
            Hydration::raise('هدف پروکسی Stringable نیست — target not stringable', ['targetClass' => get_class($target)]);
        }

        return (string) $target;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'loaded' => $this->loaded,
            'targetClass' => ($this->loaded && $this->target !== null) ? get_class($this->target) : null,
        ];
    }

    public function load(): object
    {
        if ($this->loaded) {
            return $this->target ?? $this->fail('هدف بارگذاری‌شده null است — loaded target is null');
        }
        if ($this->depth++ > self::MAX_DEPTH) {
            $this->fail('بارگذاری تنبل بازگشتی — lazy load recursion');
        }
        $loader = $this->loader;
        if ($loader === null) {
            $this->fail('پروکسی آزاد شده — proxy disposed');
        }
        $target = $loader();
        if ($target === null) {
            $this->fail('بارگذاری تنبل شکست خورد — null target');
        }
        if ($target === $this) {
            $this->fail('بارگذار خود پروکسی را برگرداند — loader returned self');
        }
        $this->target = $target;
        $this->loaded = true;
        $this->depth = 0;

        return $target;
    }

    public function isLoaded(): bool
    {
        return $this->loaded;
    }

    public function dispose(): void
    {
        $this->target = null;
        $this->loader = null;
        $this->loaded = false;
        $this->depth = 0;
    }

    /** @return never */
    private function fail(string $message): object
    {
        Hydration::raise($message, []);
    }
}
