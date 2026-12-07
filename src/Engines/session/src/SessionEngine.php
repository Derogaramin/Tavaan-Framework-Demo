<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CacheEngine;

/**
 * موتور ۳۱ — Session: نشست نوع‌دار Cache-backed (phase 400، security).
 *
 * شناسهٔ تصادفی ۱۶ بایتی (bin2hex → ۳۲ نویسه)؛ بار نشست در CacheEngine با
 * TTL = طول‌عمر پیکربندی. کوکی با HttpOnly + SameSite + (Secure از HTTPS).
 * regenerate داده را به شناسهٔ جدید منتقل کرده و کلید Cache قدیم را حذف
 * می‌کند (معادل session_regenerate_id(true) — ضد fixation).
 *
 * هوک consumeNonce (cross-group C، بستن محدودیت ۶a): nonce‌های مصرف‌شدهٔ
 * کپچا در مجموعه‌ای با TTL ۳۰۰ثانیه در بار نشست نگه‌داری می‌شوند؛ اولین
 * consume می‌پذیرد، دومین رد می‌شود → بازپخشِ درونِ پنجرهٔ انقضا بسته می‌شود.
 *
 * وابستگی: engine.cache.
 */
final class SessionEngine extends AbstractEngine
{
    private const CACHE_PREFIX = 'sess:';
    private const NONCE_TTL = 300;

    /** @var array<string, mixed>|null بار نشست (load-once per request) */
    private ?array $payload = null;

    private string $currentId = '';

    public function __construct(
        private readonly CacheEngine $cache,
        private readonly SessionConfig $config = new SessionConfig(),
    ) {}

    /** آغاز نشست تازه: ضرب شناسه، پایدارسازی بار خالی در Cache، تنظیم ini کوکی. */
    public function start(): string
    {
        $this->currentId = bin2hex(random_bytes(16));
        $this->payload = ['data' => [], 'nonces' => [], 'createdAt' => time()];
        $this->persist();
        $this->config->applyCookieIni();

        return $this->currentId;
    }

    /**
     * ازسرگیری نشست موجود با شناسه (شبیه‌سازی درخواست دوم از کوکی).
     * useStrictMode=true → شناسهٔ ناشناخته رد می‌شود (ضد fixation).
     */
    public function resume(string $sessionId): void
    {
        if (!$this->cache->has(self::CACHE_PREFIX . $sessionId)) {
            if ($this->config->useStrictMode) {
                \Tavaan\Exception\Access\InvalidCredentials::raise(
                    'شناسهٔ نشست ناشناخته — unknown session id (strict mode)',
                    ['session' => $sessionId],
                );
            }
            $this->start();

            return;
        }
        $this->currentId = $sessionId;
        $this->payload = $this->cache->get(self::CACHE_PREFIX . $sessionId);
        $this->config->applyCookieIni();
    }

    public function id(): string
    {
        if ($this->currentId === '') {
            \Tavaan\Exception\AccessException::raise('نشست آغاز نشده — session not started', []);
        }

        return $this->currentId;
    }

    public function set(string $key, mixed $value): void
    {
        $payload = $this->loaded();
        $payload['data'][$key] = $value;
        $this->payload = $payload;
        $this->persist();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $payload = $this->loaded();

        return $payload['data'][$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->loaded()['data']);
    }

    public function remove(string $key): void
    {
        $payload = $this->loaded();
        unset($payload['data'][$key]);
        $this->payload = $payload;
        $this->persist();
    }

    /** بازتولید شناسه: انتقال داده به شناسهٔ جدید + حذف کلید Cache قدیم. */
    public function regenerate(): string
    {
        $oldId = $this->id();
        $data = $this->loaded();
        $this->cache->delete(self::CACHE_PREFIX . $oldId);
        $this->currentId = bin2hex(random_bytes(16));
        $this->payload = $data;
        $this->persist();

        return $this->currentId;
    }

    /** تخریب: حذف کلید Cache + پخش کوکی منقضی + بازنشانی شناسه. */
    public function destroy(): void
    {
        if ($this->currentId !== '') {
            $this->cache->delete(self::CACHE_PREFIX . $this->currentId);
        }
        $this->payload = null;
        $this->currentId = '';
    }

    public function exists(string $sessionId): bool
    {
        return $this->cache->has(self::CACHE_PREFIX . $sessionId);
    }

    /**
     * هدر Set-Cookie نشست جاری — برای بازرسی تست (HttpOnly; SameSite=Lax; Secure).
     * پس از destroy (یا نشست آغازنشده) هدر کوکیِ منقضی (پاک‌سازی کلاینت) برمی‌گردد.
     */
    public function cookieHeader(): string
    {
        return $this->currentId === ''
            ? $this->config->expiredCookieHeader()
            : $this->config->activeCookieHeader($this->currentId);
    }

    /**
     * مصرف nonce کپچا (single-use واقعی، cross-group C).
     * اولین فراخوانی برای nonce → true (علامت‌گذاری مصرف‌شده)؛
     * دومین فراخوانی → false (بازپخش رد می‌شود، حتی درون پنجرهٔ انقضا).
     */
    public function consumeNonce(string $nonce): bool
    {
        if ($nonce === '') {
            return false;
        }
        $payload = $this->loaded();
        $now = time();
        $this->pruneNonces($payload['nonces'], $now);
        if (isset($payload['nonces'][$nonce])) {
            $this->payload = $payload;
            $this->persist();

            return false;
        }
        $payload['nonces'][$nonce] = $now;
        $this->payload = $payload;
        $this->persist();

        return true;
    }

    public function isNonceConsumed(string $nonce): bool
    {
        $payload = $this->loaded();
        $this->pruneNonces($payload['nonces'], time());

        return isset($payload['nonces'][$nonce]);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->cache !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.session',
            version: '0.1.0',
            name: 'Session',
            persianName: 'نشست',
            layer: 2,
            phase: 400,
            group: 'security',
            dependsOn: ['engine.cache'],
        );
    }

    /** بارِ بارگذاری‌شده (load-once). */
    private function loaded(): array
    {
        if ($this->payload === null) {
            if ($this->currentId === '') {
                \Tavaan\Exception\AccessException::raise('نشست آغاز نشده — session not started', []);
            }
            $this->payload = $this->cache->get(self::CACHE_PREFIX . $this->currentId, ['data' => [], 'nonces' => [], 'createdAt' => time()]);
        }

        return $this->payload;
    }

    private function persist(): void
    {
        if ($this->currentId === '' || $this->payload === null) {
            return;
        }
        $this->cache->set(self::CACHE_PREFIX . $this->currentId, $this->payload, $this->config->lifetimeSeconds);
    }

    /** هرس nonce‌های منقضی‌شده (بسیارتر از NONCE_TTL ثانیه). */
    private function pruneNonces(array &$nonces, int $now): void
    {
        foreach ($nonces as $nonce => $ts) {
            if ($now - $ts > self::NONCE_TTL) {
                unset($nonces[$nonce]);
            }
        }
    }
}
