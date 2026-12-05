<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

/**
 * قرارداد گزینه‌های موتور Session (scaffolding فاز مهاجرت).
 */
interface SessionEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
