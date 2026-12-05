<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver;

/**
 * قرارداد گزینه‌های موتور Memory Cache Driver (scaffolding فاز مهاجرت).
 */
interface MemoryCacheDriverEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
