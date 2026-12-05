<?php

declare(strict_types=1);

namespace Tavaan\Engines\Arr;

/**
 * قرارداد گزینه‌های موتور Array (scaffolding فاز مهاجرت).
 */
interface ArrayEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
