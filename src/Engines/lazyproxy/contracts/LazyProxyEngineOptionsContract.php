<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

/**
 * قرارداد گزینه‌های موتور Lazy Proxy (scaffolding فاز مهاجرت).
 */
interface LazyProxyEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
