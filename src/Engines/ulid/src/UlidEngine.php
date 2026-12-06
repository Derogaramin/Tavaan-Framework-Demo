<?php

declare(strict_types=1);

namespace Tavaan\Engines\Ulid;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Ulid\Exceptions\UlidEngineException;

/**
 * موتور ۱۲۰ — ULID: شناسهٔ یکتای مرتب زمانی (phase 192، utility).
 *
 * ۴۸ بیت زمان (میلی‌ثانیه) + ۸۰ بیت تصادفی با الفبای Crockford Base32.
 * کاراکتر نامعتبر در timestampMs = UlidEngineException (نه ۰ خاموش).
 */
final class UlidEngine extends AbstractEngine
{
    private const string ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public function generate(): string
    {
        $time = (int) (microtime(true) * 1000);
        $random = random_bytes(10);

        return $this->encodeTime($time) . $this->encodeRandom($random);
    }

    public function isValid(string $ulid): bool
    {
        return preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', strtoupper($ulid)) === 1;
    }

    /** استخراج زمان ساخت (میلی‌ثانیه) از ULID معتبر. */
    public function timestampMs(string $ulid): int
    {
        $ulid = strtoupper($ulid);
        if (!$this->isValid($ulid)) {
            UlidEngineException::raise('ULID نامعتبر است — invalid ULID: ' . $ulid, ['ulid' => $ulid]);
        }
        $value = 0;
        foreach (str_split(substr($ulid, 0, 10)) as $char) {
            $pos = strpos(self::ALPHABET, $char);
            if ($pos === false) {
                UlidEngineException::raise('کاراکتر نامعتبر در ULID — invalid ULID char: ' . $char, ['ulid' => $ulid, 'char' => $char]);
            }
            $value = $value * 32 + (int) $pos;
        }

        return $value;
    }

    private function encodeTime(int $ms): string
    {
        $out = '';
        for ($i = 9; $i >= 0; $i--) {
            $out = self::ALPHABET[$ms % 32] . $out;
            $ms = intdiv($ms, 32);
        }

        return $out;
    }

    private function encodeRandom(string $bytes): string
    {
        $number = gmp_init(bin2hex($bytes), 16);
        $out = '';
        while (strlen($out) < 16) {
            $out = self::ALPHABET[gmp_intval(gmp_mod($number, 32))] . $out;
            $number = gmp_div_q($number, 32);
        }

        return $out;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.ulid',
            version: '0.1.0',
            name: 'ULID',
            persianName: 'شناسهٔ مرتب زمانی',
            contract: 'EngineContract',
            layer: 0,
            phase: 192,
            group: 'utility',
            dependsOn: [],
        );
    }
}
