<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * قرارداد گزینه‌های موتور Persian Payment (scaffolding فاز مهاجرت).
 */
interface PersianPaymentEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
