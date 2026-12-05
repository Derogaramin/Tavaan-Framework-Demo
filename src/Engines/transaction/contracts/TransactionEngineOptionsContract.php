<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;

/**
 * قرارداد گزینه‌های موتور Transaction (scaffolding فاز مهاجرت).
 */
interface TransactionEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
