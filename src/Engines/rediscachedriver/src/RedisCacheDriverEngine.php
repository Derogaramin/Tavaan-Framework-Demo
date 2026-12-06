<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\RedisCacheDriver\Exceptions\RedisCacheDriverEngineException;
use Tavaan\Exception\Infrastructure\Cache;

/**
 * موتور ۶۵ — درایور کش Redis (Redis Cache Driver، فقط پروفایل full).
 *
 * اتصال تنبل به Redis؛ نبود سرور = استثنای نوع‌دار Cache (graceful).
 *
 * سریال‌سازی متقارن: set همیشه مقدار را در پاکتِ {"v":...} با JSON_THROW_ON_ERROR
 * کدگذاری می‌کند و get همان را decode می‌کند — رفت‌وبرگشت نوع را حفظ می‌کند
 * (int 42 → int 42، array → array، null → null، bool → bool).
 * auth/TLS: سازنده auth/tls/db/persistent می‌پذیرد و در redis() پیکربندی می‌شود.
 * doShutdown اتصال را می‌بندد. isHealthy فقط در صورت اتصالِ ازپیش‌باز ping می‌زند
 * (تنبل). اعتبارسنجی کلید: ردِ کنترل‌کاراکترها → RedisCacheDriverEngineException.
 * پیام استثنا به‌هیچ‌رو $e->getMessage() را اضافه نمی‌کند (نشتِ محتملِ راز)؛
 * خطای خام فقط در context قرار می‌گیرد.
 * phase 630، layer 2، group cache، profile full، survival non-vital، swappable true.
 * وابستگی: engine.cache.
 */
final class RedisCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    private ?\Redis $redis = null;

    /**
     * @param ?string $auth        رمز Redis (یا user:pass برای ACL)
     * @param ?array  $tls         گزینه‌های SSL (مثلاً ['stream' => ['verify_peer' => true]])
     * @param int     $db          شمارهٔ پایگاه‌دادهٔ Redis
     * @param bool    $persistent  اتصال پایدار (pconnect)
     */
    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 6379,
        private readonly float $timeout = 1.0,
        private readonly ?string $auth = null,
        private readonly ?array $tls = null,
        private readonly int $db = 0,
        private readonly bool $persistent = false,
    ) {
    }

    private function redis(): \Redis
    {
        if ($this->redis !== null) {
            return $this->redis;
        }
        if (!class_exists(\Redis::class)) {
            Cache::raise('اکستنشن Redis موجود نیست — redis extension missing', ['host' => $this->host]);
        }
        $r = new \Redis();
        // TLS: پیشوند tls:// روی هاست + ارسال context (گزینه‌های SSL).
        $host = $this->tls !== null ? 'tls://' . $this->host : $this->host;
        try {
            if ($this->persistent) {
                $r->pconnect($host, $this->port, $this->timeout, null, 0, 0, $this->tls ?? []);
            } else {
                $r->connect($host, $this->port, $this->timeout, null, 0, 0, $this->tls ?? []);
            }
            if ($this->auth !== null) {
                $r->auth($this->auth);
            }
            if ($this->db !== 0) {
                $r->select($this->db);
            }
        } catch (\Throwable $e) {
            // بدون الحاق $e->getMessage() در پیام (نشتِ محتملِ راز)؛ خطای خام در context.
            Cache::raise(
                'اتصال Redis شکست خورد — redis connect failed',
                ['host' => $this->host, 'port' => $this->port, 'error' => $e->getMessage()],
                $e,
            );
        }
        $this->redis = $r;

        return $r;
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        $this->validateKey($key);
        $payload = $this->encodeValue($value);
        $this->redis()->setex($key, max(1, $ttlSeconds), $payload);
    }

    public function get(string $key): mixed
    {
        $this->validateKey($key);
        $raw = $this->redis()->get($key);

        return $raw === false ? null : $this->decodeValue((string) $raw);
    }

    public function has(string $key): bool
    {
        $this->validateKey($key);

        return (bool) $this->redis()->exists($key);
    }

    public function delete(string $key): void
    {
        $this->validateKey($key);
        $this->redis()->del($key);
    }

    public function flush(): void
    {
        $this->redis()->flushDb();
    }

    /**
     * کدگذاری متقارن: پاکت {"v": <value>} با JSON_THROW_ON_ERROR.
     * حفظ نوع در رفت‌وبرگشت (int/float/string/bool/null/array).
     */
    public function encodeValue(mixed $value): string
    {
        try {
            return json_encode(
                ['v' => $value],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (\JsonException $e) {
            RedisCacheDriverEngineException::raise(
                'شکست کدگذاری ارزش کش Redis — redis cache encode failed',
                ['valueType' => get_debug_type($value)],
                $e,
            );
        }
    }

    /** بازیابی متقارن: decode پاکت {"v":...} و بازگرداندن مقدار. */
    public function decodeValue(string $raw): mixed
    {
        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($data) && array_key_exists('v', $data) ? $data['v'] : null;
    }

    /** اعتبارسنجی کلید: ردِ کنترل‌کاراکترها (\r، \n و ...). */
    private function validateKey(string $key): void
    {
        if ($key === '' || preg_match('/[\x00-\x1F\x7F]/', $key)) {
            RedisCacheDriverEngineException::raise(
                'کلید کش Redis نامعتبر است — invalid redis key (کنترل‌کاراکتر یا خالی)',
                ['keyHash' => hash('sha256', $key)],
            );
        }
    }

    protected function doShutdown(): void
    {
        if ($this->redis !== null) {
            @$this->redis->close();
            $this->redis = null;
        }
    }

    protected function isHealthyCheck(): bool
    {
        // فقط در صورت اتصالِ ازپیش‌باز probe می‌زنیم (تنبل)؛ وگرنه سالم.
        if ($this->redis === null) {
            return true;
        }
        try {
            $this->redis->ping();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.redis',
            version: '0.1.0',
            name: 'Redis Cache Driver',
            persianName: 'درایور کش Redis',
            contract: 'EngineContract',
            layer: 2,
            phase: 630,
            group: 'cache',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
