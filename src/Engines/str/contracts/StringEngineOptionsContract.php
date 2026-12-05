<?php

declare(strict_types=1);

namespace Tavaan\Engines\Str;

/**
 * قرارداد گزینه‌های موتور String (scaffolding فاز مهاجرت).
 */
interface StringEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
