<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

/**
 * قرارداد گزینه‌های موتور Static Analyzer (scaffolding فاز مهاجرت).
 */
interface StaticAnalyzerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
