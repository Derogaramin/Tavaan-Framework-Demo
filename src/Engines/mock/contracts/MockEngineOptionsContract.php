<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * قرارداد گزینه‌های موتور Mock (scaffolding فاز مهاجرت).
 */
interface MockEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
