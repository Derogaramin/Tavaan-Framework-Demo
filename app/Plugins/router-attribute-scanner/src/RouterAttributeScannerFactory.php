<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

/**
 * کارخانهٔ افزونهٔ پویشگر مسیر.
 */
final class RouterAttributeScannerFactory
{
    public static function create(): RouterAttributeScanner
    {
        return new RouterAttributeScanner();
    }
}
