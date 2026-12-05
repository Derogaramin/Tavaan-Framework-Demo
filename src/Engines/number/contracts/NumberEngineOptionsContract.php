<?php

declare(strict_types=1);

namespace Tavaan\Engines\Number;

/**
 * قرارداد گزینه‌های موتور Number (scaffolding فاز مهاجرت).
 */
interface NumberEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
