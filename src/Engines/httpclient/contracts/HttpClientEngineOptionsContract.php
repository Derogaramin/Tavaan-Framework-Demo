<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

/**
 * قرارداد گزینه‌های موتور Http Client (scaffolding فاز مهاجرت).
 */
interface HttpClientEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
