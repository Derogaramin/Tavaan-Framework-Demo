<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

/**
 * قرارداد گزینه‌های موتور View (scaffolding فاز مهاجرت).
 */
interface ViewEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
