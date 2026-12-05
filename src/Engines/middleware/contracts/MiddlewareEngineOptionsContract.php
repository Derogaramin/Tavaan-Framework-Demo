<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware;

/**
 * قرارداد گزینه‌های موتور Middleware (scaffolding فاز مهاجرت).
 */
interface MiddlewareEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
