<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

/**
 * قرارداد گزینه‌های موتور Assertion (scaffolding فاز مهاجرت).
 */
interface AssertionEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
