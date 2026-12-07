<?php

declare(strict_types=1);

namespace Tavaan\Engines\Secret;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۹ — Secret: مدیریت رازها (phase 380، security).
 *
 * ذخیره‌سازی درون‌حافظه‌ای + خواندن از محیط؛ required بدون مقدار = استثنا.
 *
 * **مقرض ایمنی**: برای رازهای امضای وب‌هوک/کلید مشترک از verify() استفاده کنید
 * (مقایسهٔ زمان-ثابت hash_equals) تا caller مجبور به باز‌نویسی === نشود. برای
 * رازهای fetch-and-use (کلید API) مستقیماً get() را صدا بزنید و مقدار را مصرف کنید.
 *
 * **zeroization**: در shutdown مقادیر راز با sodium_memzero صفر می‌شوند (best-effort
 * — رشته‌های PHP کپی‌درهنگام‌نوشتن‌اند اما این بهداشت استاندارد است).
 *
 * وابستگی: هیچ (Environment آرگومان متد است نه تزریق سازنده).
 */
final class SecretEngine extends AbstractEngine
{
    /** @var array<string, string> */
    private array $secrets = [];

    public function set(string $key, string $value): void
    {
        $this->secrets[$key] = $value;
    }

    /** بارگذاری از متغیر محیط (مقادیر خالی/غایب نادیده گرفته می‌شوند). */
    public function loadFromEnvironment(\Tavaan\Engines\Environment $env, array $keys): void
    {
        foreach ($keys as $key) {
            $value = $env->get($key);
            if ($value !== null && $value !== '') {
                $this->secrets[$key] = $value;
            }
        }
    }

    public function get(string $key): ?string
    {
        return $this->secrets[$key] ?? null;
    }

    public function required(string $key): string
    {
        $value = $this->secrets[$key] ?? null;
        if ($value === null || $value === '') {
            \Tavaan\Exception\Configuration\ConfigNotFound::raise(
                'راز الزامی یافت نشد — required secret missing: ' . $key,
                ['key' => $key],
            );
        }

        return $value;
    }

    public function has(string $key): bool
    {
        return isset($this->secrets[$key]) && $this->secrets[$key] !== '';
    }

    /**
     * تأیید راز با مقایسهٔ زمان-ثابت hash_equals.
     *
     * برای امضای وب‌هوک/کلید مشترک: کلید موجود نباشد → false (بدون استثنا)؛
     * در غیر این صورت hash_equals(stored, provided). برای رازهای fetch-and-use
     * (کلید API) به‌جای این متد get() را صدا بزنید.
     */
    public function verify(string $key, string $provided): bool
    {
        if (!$this->has($key)) {
            return false;
        }

        return hash_equals($this->secrets[$key], $provided);
    }

    /**
     * خاموشی: zeroization best-effort رازها سپس پاک‌سازی آرایه.
     *
     * sodium_memzero روی هر مقدار صدا زده می‌شود؛ رشته‌های PHP COW هستند پس این
     * بهداشت استاندارد است (تضمین قطعی نیست اما نشت را به‌ حداقل می‌رساند).
     */
    protected function doShutdown(): void
    {
        foreach ($this->secrets as $value) {
            sodium_memzero($value);
        }
        $this->secrets = [];
    }

    /** سلامت معنا‌دار: حداقل یک راز ذخیره‌شده. */
    protected function isHealthyCheck(): bool
    {
        return count($this->secrets) > 0;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.secret', version: '0.1.0', name: 'Secret', persianName: 'راز', layer: 1, phase: 380, group: 'security', dependsOn: []);
    }
}
