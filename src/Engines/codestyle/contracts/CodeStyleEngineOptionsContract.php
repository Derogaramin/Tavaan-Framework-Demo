<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

/**
 * قرارداد گزینه‌های موتور Code Style (scaffolding فاز مهاجرت).
 */
interface CodeStyleEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
