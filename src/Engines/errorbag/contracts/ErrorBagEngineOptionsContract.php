<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag;

/**
 * قرارداد گزینه‌های موتور Error Bag (scaffolding فاز مهاجرت).
 */
interface ErrorBagEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
