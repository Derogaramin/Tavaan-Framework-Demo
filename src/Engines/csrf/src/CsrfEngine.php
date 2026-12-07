<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * موتور ۲۶ — CSRF: توکن ضدجعل (phase 350، security).
 *
 * تولید/چرخش توکن ۳۲ بایتی (۶۴ هگز) با TTL و حالت یکبار‌مصرف اختیاری. مقایسهٔ
 * زمان-ثابت (hash_equals). validate توکن موجود را مستقیم می‌خواند (بدون ضرب
 * تنبل) و در نبود توکن Access\Csrf می‌پراند. field() و meta() برای فرم/هدر.
 *
 * وابستگی: engine.session، engine.clock.
 */
final class CsrfEngine extends AbstractEngine
{
    public const SESSION_KEY = '_csrf_token';
    public const FIELD_NAME = '_csrf_token';

    public function __construct(
        private readonly SessionEngine $session,
        private readonly ClockEngine $clock,
        private readonly CsrfConfig $config = new CsrfConfig(),
    ) {}

    /** توکن جاری؛ اگر نباشد تازه ضرب و در نشست ذخیره می‌شود (با مهر زمان). */
    public function token(): string
    {
        $stored = $this->stored();
        if ($stored !== null && $stored['token'] !== '') {
            return $stored['token'];
        }
        $token = bin2hex(random_bytes(32));
        $this->store($token);

        return $token;
    }

    /**
     * اعتبارسنجی توکن ارائه‌شده؛ ناموفق = Access\Csrf.
     *
     * توکن موجود را مستقیم می‌خواند (بدون ضرب تنبل). بررسی TTL و مقایسهٔ
     * زمان-ثابت. در حالت singleUse، پس از موفقیت توکن چرخش می‌کند.
     */
    public function validate(?string $provided): void
    {
        $stored = $this->stored();
        if ($stored === null || $stored['token'] === '') {
            \Tavaan\Exception\Access\Csrf::raise('توکن CSRF موجود نیست — csrf token missing', []);
        }
        $age = $this->clock->nowUtc()->getTimestamp() - $stored['issuedAt'];
        if ($age > $this->config->ttlSeconds) {
            \Tavaan\Exception\Access\Csrf::raise('توکن CSRF منقضی شده — csrf token expired', ['age' => $age]);
        }
        if (!is_string($provided) || $provided === '' || !hash_equals($stored['token'], $provided)) {
            \Tavaan\Exception\Access\Csrf::raise('توکن CSRF نامعتبر — invalid CSRF token', []);
        }
        if ($this->config->singleUse) {
            $this->rotate(); // چرخش پس از موفقیت (یکبار‌مصرف)
        }
    }

    /** چرخش توکن (پس از لاگین و رخدادهای امنیتی). */
    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->store($token);

        return $token;
    }

    /** فیلد مخفی فرم: <input type="hidden" name="_csrf_token" value="...">. */
    public function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . $this->token() . '">';
    }

    /** تگ متا برای هدر meta: <meta name="csrf-token" content="...">. */
    public function meta(): string
    {
        return '<meta name="csrf-token" content="' . $this->token() . '">';
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.csrf',
            version: '0.1.0',
            name: 'CSRF',
            persianName: 'محافظت CSRF',
            layer: 2,
            phase: 350,
            group: 'security',
            dependsOn: ['engine.session', 'engine.clock'],
        );
    }

    /** @return array{token:string, issuedAt:int}|null توکن ذخیره‌شده (بدون ضرب تنبل). */
    private function stored(): ?array
    {
        $value = $this->session->get(self::SESSION_KEY);
        if (is_array($value) && isset($value['token'], $value['issuedAt']) && is_string($value['token']) && is_int($value['issuedAt'])) {
            return $value;
        }

        return null;
    }

    private function store(string $token): void
    {
        $this->session->set(self::SESSION_KEY, ['token' => $token, 'issuedAt' => $this->clock->nowUtc()->getTimestamp()]);
    }
}
