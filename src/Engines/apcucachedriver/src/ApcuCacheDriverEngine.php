<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\ApcuCacheDriver\Exceptions\ApcuCacheDriverEngineException;
use Tavaan\Exception\Infrastructure\Cache;

/**
 * موتور ۶۴ — درایور کش APCu (APCu Cache Driver).
 *
 * ذخیرهٔ اشتراکی درون‌فرایندی با TTL و پیشوندِ فضای‌نام (tavaan:cache:) برای
 * ایزوله‌سازی کلیدها از سایر کاربرانِ APCu. نبود اکستنشن یا فعال‌نبودن
 * enable_cli → استثنای نوع‌دار Cache (graceful degradation، بدون silent failure).
 * اعتبارسنجی کلید: ردِ کاراکترهای کنترلی (\r، \n و ...) → ApcuCacheDriverEngineException.
 * کلید خام در context استثنا قرار نمی‌گیرد (هش برای ردیابی).
 * isHealthy: function_exists('apcu_enabled') && apcu_enabled().
 * flush: تلاش برای حذفِ فقط کلیدهای پیشوندی (apcu_cache_info)؛ در نبود info،
 * پاکسازی سراسری APCu (مستند شده).
 * phase 620، layer 1، group cache، profile shared+full، survival non-vital، swappable true.
 * وابستگی: engine.cache.
 */
final class ApcuCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    private const PREFIX = 'tavaan:cache:';

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        $this->validateKey($key);
        $stored = self::PREFIX . $key;
        if (!function_exists('apcu_store') || apcu_store($stored, $value, max(1, $ttlSeconds)) === false) {
            Cache::raise(
                'شکست ذخیرهٔ APCu — apcu store failed (شاید enable_cli فعال نیست)',
                ['keyHash' => hash('sha256', $key)],
            );
        }
    }

    public function get(string $key): mixed
    {
        $this->validateKey($key);
        if (!function_exists('apcu_fetch')) {
            return null;
        }
        $ok = false;
        $v = apcu_fetch(self::PREFIX . $key, $ok);

        return $ok ? $v : null;
    }

    public function has(string $key): bool
    {
        $this->validateKey($key);

        return function_exists('apcu_exists') && apcu_exists(self::PREFIX . $key);
    }

    public function delete(string $key): void
    {
        $this->validateKey($key);
        if (function_exists('apcu_delete')) {
            apcu_delete(self::PREFIX . $key);
        }
    }

    /**
     * پاکسازی: تلاش برای حذفِ فقط کلیدهای پیشوندی (apcu_cache_info)؛
     * در نبود info یا غیرفعال‌بودن، پاکسازی سراسری APCu (مستند شده).
     */
    public function flush(): void
    {
        if (!function_exists('apcu_clear_cache')) {
            return;
        }
        if (function_exists('apcu_cache_info') && apcu_cache_info()) {
            $info = apcu_cache_info();
            $list = is_array($info) && isset($info['cache_list']) && is_array($info['cache_list'])
                ? $info['cache_list']
                : [];
            foreach ($list as $entry) {
                $name = (string) ($entry['info'] ?? '');
                if (str_starts_with($name, self::PREFIX) && function_exists('apcu_delete')) {
                    apcu_delete($name);
                }
            }

            return;
        }
        // بازگشت: پاکسازی سراسری APCu (فراتر از پیشوند).
        apcu_clear_cache();
    }

    /** اعتبارسنجی کلید: ردِ کاراکترهای کنترلی. */
    private function validateKey(string $key): void
    {
        if ($key === '' || preg_match('/[\x00-\x1F\x7F]/', $key)) {
            ApcuCacheDriverEngineException::raise(
                'کلید کش نامعتبر است — invalid cache key (کنترل‌کاراکتر یا خالی)',
                ['keyHash' => hash('sha256', $key)],
            );
        }
    }

    protected function isHealthyCheck(): bool
    {
        return function_exists('apcu_enabled') && apcu_enabled();
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.apcu',
            version: '0.1.0',
            name: 'APCu Cache Driver',
            persianName: 'درایور کش APCu',
            contract: 'EngineContract',
            layer: 1,
            phase: 620,
            group: 'cache',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
