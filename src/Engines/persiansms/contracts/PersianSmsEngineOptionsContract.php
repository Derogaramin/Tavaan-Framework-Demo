<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * قرارداد گزینه‌های موتور Persian SMS (scaffolding فاز مهاجرت).
 */
interface PersianSmsEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
