<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

use Tavaan\Engines\Hashing\HashingEngine;

/**
 * کارخانهٔ موتور رمزنگاری.
 *
 * HashingEngine تزریق می‌شود چون Encryption کلید خود را از HKDF (مالک:
 * HashingEngine) مشتق می‌کند. ظرف در زمان بوت، HashingEngine را از رجیستر
 * می‌گیرد و به این کارخانه می‌دهد.
 */
final class EncryptionEngineFactory
{
    public static function create(HashingEngine $hashing): EncryptionEngine
    {
        return new EncryptionEngine($hashing);
    }
}
