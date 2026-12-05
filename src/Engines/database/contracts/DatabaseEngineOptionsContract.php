<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

/**
 * قرارداد گزینه‌های موتور Database (scaffolding فاز مهاجرت).
 */
interface DatabaseEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
