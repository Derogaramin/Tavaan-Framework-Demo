<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

/**
 * قرارداد گزینه‌های موتور Captcha (scaffolding فاز مهاجرت).
 */
interface CaptchaEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
