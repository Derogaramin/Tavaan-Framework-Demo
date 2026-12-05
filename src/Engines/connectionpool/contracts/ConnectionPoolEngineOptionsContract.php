<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

/**
 * قرارداد گزینه‌های موتور Connection Pool (scaffolding فاز مهاجرت).
 */
interface ConnectionPoolEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
