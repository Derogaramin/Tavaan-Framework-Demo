<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

/**
 * قرارداد گزینه‌های موتور Test Runner (scaffolding فاز مهاجرت).
 */
interface TestRunnerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
