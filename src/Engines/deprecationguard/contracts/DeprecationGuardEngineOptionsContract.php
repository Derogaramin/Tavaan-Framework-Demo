<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

/**
 * قرارداد گزینه‌های موتور Deprecation Guard (scaffolding فاز مهاجرت).
 */
interface DeprecationGuardEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
