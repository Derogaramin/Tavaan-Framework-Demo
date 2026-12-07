<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * کارخانهٔ راه‌انداز نشست فایلی.
 *
 * وابستگی‌ها تزریق می‌شوند: SessionEngine (شناسهٔ نشست جاری)، FileEngine
 * (backend فایلی، الزامی) و EncryptionEngine اختیاری (رمزنگاری درجا با AAD=
 * sessionId). هیچ‌سازی بدون آرگومان مجاز نیست (رفع متادیفکت کارخانهٔ صفرآرگومان).
 */
final class FileSessionDriverEngineFactory
{
    public static function create(
        SessionEngine $session,
        FileEngine $file,
        ?EncryptionEngine $encryption = null,
    ): FileSessionDriverEngine {
        return new FileSessionDriverEngine($session, $file, $encryption);
    }
}
