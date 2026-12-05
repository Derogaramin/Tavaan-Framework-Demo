<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

/**
 * قرارداد گزینه‌های موتور File Cache Driver (scaffolding فاز مهاجرت).
 */
interface FileCacheDriverEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
