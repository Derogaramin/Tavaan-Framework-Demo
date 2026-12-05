<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request;

/**
 * قرارداد گزینه‌های موتور Request (scaffolding فاز مهاجرت).
 */
interface RequestEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
