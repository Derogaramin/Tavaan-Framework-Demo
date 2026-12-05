<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;

/**
 * قرارداد گزینه‌های موتور Archive (scaffolding فاز مهاجرت).
 */
interface ArchiveEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
