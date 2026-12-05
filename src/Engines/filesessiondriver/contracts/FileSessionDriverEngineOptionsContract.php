<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

/**
 * قرارداد گزینه‌های موتور File Session Driver (scaffolding فاز مهاجرت).
 */
interface FileSessionDriverEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
