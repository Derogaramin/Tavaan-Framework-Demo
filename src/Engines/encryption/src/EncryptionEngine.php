<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۱ — Encryption: رمزنگاری AES-256-GCM (phase 300، security).
 *
 * کلید ۳۲ بایتی؛ IV تصادفی هر بار؛ tag اصالت؛ شکست = Encryption exception.
 * وابستگی: هیچ (لایهٔ ۱).
 */
final class EncryptionEngine extends AbstractEngine
{
    private const CIPHER = 'aes-256-gcm';
    private string $key = '';

    /** تنظیم کلید از رشتهٔ هگز ۶۴ نویسه (۳۲ بایت). */
    public function useKeyHex(string $hex): void
    {
        if (preg_match('/^[0-9a-f]{64}$/i', $hex) !== 1) {
            \Tavaan\Exception\Security\Encryption::raise('کلید باید ۶۴ نویسهٔ هگز باشد — key must be 64 hex chars', []);
        }
        $this->key = hash('sha256', hex2bin($hex), true);
    }

    /** کلید تصادفی تازه. */
    public function useRandomKey(): void
    {
        $this->key = random_bytes(32);
    }

    /** رمزنگاری → رشتهٔ base64(iv.tag.ciphertext). */
    public function encrypt(string $plain): string
    {
        if ($this->key === '') {
            \Tavaan\Exception\Security\Encryption::raise('کلید رمزنگاری تنظیم نشده — encryption key not set', []);
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, $this->key, \OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            \Tavaan\Exception\Security\Encryption::raise('شکست رمزنگاری — encrypt failure', []);
        }

        return base64_encode($iv . $tag . $cipher);
    }

    /** رمزگشایی؛ کلید نادرست یا دستکاری = استثنا. */
    public function decrypt(string $payload): string
    {
        if ($this->key === '') {
            \Tavaan\Exception\Security\Encryption::raise('کلید رمزنگاری تنظیم نشده — encryption key not set', []);
        }
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 29) {
            \Tavaan\Exception\Security\Encryption::raise('بار رمزنگاری‌شده نامعتبر — invalid ciphertext payload', []);
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, self::CIPHER, $this->key, \OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            \Tavaan\Exception\Security\Encryption::raise('رمزگشایی شکست خورد (کلید/دستکاری) — decrypt failure', []);
        }

        return $plain;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.encryption', version: '0.1.0', name: 'Encryption', persianName: 'رمزنگاری', layer: 1, phase: 300, group: 'security', dependsOn: []);
    }
}
