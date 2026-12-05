<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

/**
 * قرارداد گزینه‌های موتور Cookie (scaffolding فاز مهاجرت).
 */
interface CookieEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
