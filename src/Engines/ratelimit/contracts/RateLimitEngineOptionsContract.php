<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

/**
 * قرارداد گزینه‌های موتور Rate Limit (scaffolding فاز مهاجرت).
 */
interface RateLimitEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
