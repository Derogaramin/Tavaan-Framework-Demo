<?php

declare(strict_types=1);

namespace Tavaan\Engines\Date;

/**
 * قرارداد گزینه‌های موتور Date (scaffolding فاز مهاجرت).
 */
interface DateEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
