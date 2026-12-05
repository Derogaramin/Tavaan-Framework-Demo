<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Kernel\EnvironmentContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;

/**
 * موتور ۳ — Environment: متغیرهای محیط نوع‌دار (layer 0، phase 20، group kernel).
 *
 * دسترسی نوع‌دار با مقدار پیش‌فرض؛ متغیر الزامیِ غایب = استثنا (بدون silent failure).
 * وابستگی: engine.errorhandler.
 */
final class Environment implements EnvironmentContract
{
    private const VALID_APP_ENVS = ['local', 'dev', 'test', 'staging', 'prod'];

    /** @var array<string, string> */
    private array $vars = [];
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
        // بارگذاری متغیرهای واقعی محیط به‌عنوان پایه؛ مقادیر از پیش‌تنظیم‌شده (setMany) حفظ می‌شوند
        $this->vars += array_map('strval', $_ENV);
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
            id: 'engine.environment',
            version: '0.1.0',
            name: 'Environment',
            persianName: 'محیط',
            contract: 'EnvironmentContract',
            layer: 0,
            phase: 20,
            group: 'kernel',
            dependsOn: ['engine.errorhandler'],
        );
    }

    /** @param array<string, string> $vars */
    public function setMany(array $vars): void
    {
        foreach ($vars as $k => $v) {
            $this->vars[(string) $k] = (string) $v;
        }
    }

    /** مقدار رشته‌ای متغیر یا پیش‌فرض. */
    public function get(string $key, ?string $default = null): ?string
    {
        return $this->vars[$key] ?? $default;
    }

    /** متغیر الزامی؛ غیبت = استثنای ConfigNotFound. */
    public function required(string $key): string
    {
        $value = $this->vars[$key] ?? null;
        if ($value === null || $value === '') {
            ConfigNotFound::raise(
                'متغیر محیط الزامی یافت نشد — required environment variable missing: ' . $key,
                ['key' => $key],
            );
        }

        return $value;
    }

    /** مقدار بولی (۱/true/yes/on = true). */
    public function getBool(string $key, ?bool $default = null): ?bool
    {
        $raw = $this->vars[$key] ?? null;
        if ($raw === null) {
            return $default;
        }
        $normalized = strtolower(trim($raw));

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }

    /** مقدار صحیح؛ نامعتبر = استثنای ConfigInvalid. */
    public function getInt(string $key, ?int $default = null): ?int
    {
        $raw = $this->vars[$key] ?? null;
        if ($raw === null) {
            return $default;
        }
        if (preg_match('/^-?\d+$/', trim($raw)) !== 1) {
            ConfigInvalid::raise(
                'متغیر محیط صحیح نیست — environment variable is not an integer: ' . $key,
                ['key' => $key, 'value' => $raw],
            );
        }

        return (int) $raw;
    }

    /** محیط اجرا (local/dev/test/staging/prod)؛ پیش‌فرض local. */
    public function appEnv(): string
    {
        $env = strtolower($this->get('APP_ENV', 'local') ?? 'local');
        if (!in_array($env, self::VALID_APP_ENVS, true)) {
            ConfigInvalid::raise(
                'مقدار APP_ENV نامعتبر است — invalid APP_ENV: ' . $env,
                ['APP_ENV' => $env, 'valid' => self::VALID_APP_ENVS],
            );
        }

        return $env;
    }

    /** آیا در محیط تولید هستیم؟ */
    public function isProduction(): bool
    {
        return $this->appEnv() === 'prod';
    }

    /** @return array<string, string> کل مقادیر (فقط برای تست/پایش) */
    public function all(): array
    {
        return $this->vars;
    }
}
