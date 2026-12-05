<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

/**
 * قرارداد گزینه‌های موتور Response (scaffolding فاز مهاجرت).
 */
interface ResponseEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
