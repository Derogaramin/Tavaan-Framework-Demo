<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver;

/**
 * قرارداد گزینه‌های موتور APCu Cache Driver (scaffolding فاز مهاجرت).
 */
interface ApcuCacheDriverEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
