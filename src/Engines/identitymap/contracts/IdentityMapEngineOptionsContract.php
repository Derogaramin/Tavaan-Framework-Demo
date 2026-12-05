<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap;

/**
 * قرارداد گزینه‌های موتور Identity Map (scaffolding فاز مهاجرت).
 */
interface IdentityMapEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
