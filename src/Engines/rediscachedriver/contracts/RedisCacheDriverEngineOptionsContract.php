<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

/**
 * قرارداد گزینه‌های موتور Redis Cache Driver (scaffolding فاز مهاجرت).
 */
interface RedisCacheDriverEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
