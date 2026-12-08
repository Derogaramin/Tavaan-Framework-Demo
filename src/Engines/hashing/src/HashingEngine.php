<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hashing;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۲ — Hashing: درهم‌سازی امن (phase 310، security).
 *
 * مالک یکتای همهٔ ابتدارات کلید/مک (KDF/MAC) در فریمورک (اصل SRP):
 * SHA-256، HMAC، مقایسهٔ زمان-ثابت hash_equals و HKDF.
 *
 * نکتهٔ مهم: برای رمزهای عبور از PasswordEngine استفاده کنید — NOT this engine.
 * این موتور برای داده‌های غیررمز-عبور (شناسه‌ها، توکن‌ها، امضای وب‌هوک،
 * مشتق‌سازی کلید متقارن) است. PasswordEngine از password_hash با Argon2id استفاده
 * می‌کند که salt داخلی و فاکتور هزینه دارد و برای رمز عبور مناسب است.
 *
 * وابستگی: هیچ (لایهٔ ۱، پایهٔ امنیت).
 */
final class HashingEngine extends AbstractEngine
{
    public function sha256(string $data): string
    {
        return hash('sha256', $data);
    }

    public function hmac(string $data, string $key): string
    {
        return hash_hmac('sha256', $data, $key);
    }

    /**
     * HMAC-SHA1 (هگز) — الگوریتم امضای callback برخی دروازه‌های ایرانی (مانند سامان).
     *
     * نکته: SHA-1 برای امضای وب‌هوک/آی‌دی‌تأیید استفاده می‌شود (نه برای رمز عبور یا
     * مشتق‌سازی کلید). موتورهای پرداخت از این متد برای بازمحاسبهٔ امضای callback
     * سامان استفاده می‌کنند. خروجی هگز ۴۰ کاراکتری است.
     */
    public function hmacSha1(string $data, string $key): string
    {
        return hash_hmac('sha1', $data, $key);
    }

    /**
     * مشتق‌سازی کلید HKDF-SHA256 — مالک یکتای KDF (RFC 5869).
     *
     * طول ۰ = طول کامل هش (۳۲ بایت برای sha256). info کانتکست را به کلید می‌بندد
     * (مثلاً 'tavaan-encryption/v1') تا کلیدهای مشتق‌شده از یک IKM در کانتکست‌های
     * مختلف جدا بمانند. توصیهٔ OWASP برای KDF کلید متقارن.
     *
     * @param int<0, 255> $length طول خروجی به بایت (۰ = ۳۲ بایت کامل)
     */
    public function hkdf(string $ikm, int $length = 32, string $info = ''): string
    {
        return hash_hkdf('sha256', $ikm, $length, $info);
    }

    /** مقایسهٔ زمان-ثابت دو هش/مک (جلوگیری از حملهٔ زمان‌سنجی). */
    public function safeCompare(string $known, string $provided): bool
    {
        return hash_equals($known, $provided);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.hashing', version: '0.1.0', name: 'Hashing', persianName: 'درهم‌سازی', layer: 1, phase: 310, group: 'security', dependsOn: []);
    }
}
