<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

/**
 * قرارداد گزینه‌های موتور Server Port (scaffolding فاز مهاجرت).
 */
interface ServerPortEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
