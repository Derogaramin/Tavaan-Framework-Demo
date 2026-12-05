<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

/**
 * قرارداد گزینه‌های موتور CLI (scaffolding فاز مهاجرت).
 */
interface CliEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
