<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme;

/**
 * قرارداد گزینه‌های موتور Theme (scaffolding فاز مهاجرت).
 */
interface ThemeEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
