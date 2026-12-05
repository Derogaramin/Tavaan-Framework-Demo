<?php

declare(strict_types=1);

namespace Tavaan\Engines\Ulid;

/**
 * قرارداد گزینه‌های موتور ULID (scaffolding فاز مهاجرت).
 */
interface UlidEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
