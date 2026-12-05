<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString;

/**
 * قرارداد گزینه‌های موتور Persian String (scaffolding فاز مهاجرت).
 */
interface PersianStringEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
