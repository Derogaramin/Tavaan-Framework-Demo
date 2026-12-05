<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

/**
 * قرارداد گزینه‌های موتور Persian Number (scaffolding فاز مهاجرت).
 */
interface PersianNumberEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
