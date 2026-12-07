<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Hashing\HashingEngine;

/**
 * موتور ۲۱ — Encryption: رمزنگاری AES-256-GCM (phase 300، security).
 *
 * کلید ۳۲ بایتی از HKDF-SHA256 مشتق‌شده (تزریق به HashingEngine، اصل SRP)؛
 * IV تصادفی ۱۲ بایتی هر بار (NIST SP 800-38D، سقف ۲³۲ پیام)؛ tag اصالت ۱۶ بایتی؛
 * AAD اختیاری برای بستن متن‌رمز به کانتکست (شناسهٔ کاربر/رکورد → جلوگیری از
 * بازپخش متقاطع). شکست = Security\Encryption.
 *
 * وابستگی: engine.hashing (برای HKDF).
 */
final class EncryptionEngine extends AbstractEngine
{
    private const CIPHER = 'aes-256-gcm';
    private const HKDF_INFO = 'tavaan-encryption/v1';
    private const IV_LEN = 12;
    private const TAG_LEN = 16;
    /** حداقل طول بار = iv(۱۲) + tag(۱۶) = ۲۸ بایت (متن‌خالی دقیقاً ۲۸ بایت). */
    private const MIN_PAYLOAD_LEN = self::IV_LEN + self::TAG_LEN;

    private string $key = '';

    public function __construct(
        private readonly HashingEngine $hashing,
    ) {
    }

    /** تنظیم کلید از رشتهٔ هگز ۶۴ نویسه (۳۲ بایت) → HKDF به کلید کانتکست‌بند. */
    public function useKeyHex(string $hex): void
    {
        if (preg_match('/^[0-9a-f]{64}$/i', $hex) !== 1) {
            \Tavaan\Exception\Security\Encryption::raise(
                'کلید باید ۶۴ نویسهٔ هگز باشد — key must be 64 hex chars',
                [],
            );
        }
        $this->key = $this->hashing->hkdf(hex2bin($hex), 0, self::HKDF_INFO);
    }

    /** کلید تصادفی تازه ۳۲ بایتی (raw، بدون HKDF — کلید یکبار مصرف). */
    public function useRandomKey(): void
    {
        $this->key = random_bytes(32);
    }

    /** رمزنگاری → base64(iv . tag . ciphertext) با AAD اختیاری. */
    public function encrypt(string $plain, string $aad = ''): string
    {
        if ($this->key === '') {
            \Tavaan\Exception\Security\Encryption::raise(
                'کلید رمزنگاری تنظیم نشده — encryption key not set',
                [],
            );
        }
        $iv = random_bytes(self::IV_LEN);
        $tag = '';
        $cipher = openssl_encrypt(
            $plain,
            self::CIPHER,
            $this->key,
            \OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad,
            self::TAG_LEN,
        );
        if ($cipher === false) {
            \Tavaan\Exception\Security\Encryption::raise(
                'شکست رمزنگاری — encrypt failure',
                [],
            );
        }

        return base64_encode($iv . $tag . $cipher);
    }

    /** رمزگشایی با AAD اختیاری؛ کلید/AAD نادرست یا دستکاری = استثنا. */
    public function decrypt(string $payload, string $aad = ''): string
    {
        if ($this->key === '') {
            \Tavaan\Exception\Security\Encryption::raise(
                'کلید رمزنگاری تنظیم نشده — encryption key not set',
                [],
            );
        }
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < self::MIN_PAYLOAD_LEN) {
            \Tavaan\Exception\Security\Encryption::raise(
                'بار رمزنگاری‌شده نامعتبر — invalid ciphertext payload',
                [],
            );
        }
        $iv = substr($raw, 0, self::IV_LEN);
        $tag = substr($raw, self::IV_LEN, self::TAG_LEN);
        $cipher = substr($raw, self::IV_LEN + self::TAG_LEN);
        $plain = openssl_decrypt(
            $cipher,
            self::CIPHER,
            $this->key,
            \OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad,
        );
        if ($plain === false) {
            \Tavaan\Exception\Security\Encryption::raise(
                'رمزگشایی شکست خورد (کلید/AAD/دستکاری) — decrypt failure',
                [],
            );
        }

        return $plain;
    }

    /**
     * شناسهٔ کلید غیرمحرمانه برای لاگِ چرخش کلید (key rotation logging).
     *
     * ۸ بایت هگز اولِ sha256(key) — قطعی، بدون نشت کلید. برای پیوند دادن
     * متن‌رمزها به نسخهٔ کلید در زمان رمزگشایی/چرخش.
     */
    public function keyId(): string
    {
        if ($this->key === '') {
            return '';
        }

        return substr(bin2hex(hash('sha256', $this->key, true)), 0, 8);
    }

    /** سلامت معنا‌دار: کلید تنظیم‌شده. */
    protected function isHealthyCheck(): bool
    {
        return $this->key !== '';
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.encryption', version: '0.1.0', name: 'Encryption', persianName: 'رمزنگاری', layer: 1, phase: 300, group: 'security', dependsOn: ['engine.hashing']);
    }
}
