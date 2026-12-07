<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

/**
 * کارخانهٔ موتور رمز عبور.
 *
 * Argon2Params اختیاری است؛ ظرف می‌تواند پارامترهای سخت‌افزار-هدف را تزریق کند
 * یا پیش‌فرض OWASP (new Argon2Params) استفاده شود.
 */
final class PasswordEngineFactory
{
    public static function create(?Argon2Params $params = null): PasswordEngine
    {
        return new PasswordEngine($params ?? new Argon2Params());
    }
}
