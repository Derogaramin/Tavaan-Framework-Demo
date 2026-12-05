<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

/**
 * قرارداد گزینه‌های موتور File (scaffolding فاز مهاجرت).
 */
interface FileEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
