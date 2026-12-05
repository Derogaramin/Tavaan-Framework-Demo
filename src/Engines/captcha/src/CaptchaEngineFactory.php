<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

final class CaptchaEngineFactory
{
    public static function create(): CaptchaEngine
    {
        return new CaptchaEngine();
    }
}
