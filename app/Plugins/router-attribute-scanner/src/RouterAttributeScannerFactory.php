<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

final class RouterAttributeScannerFactory
{
    public static function create(): RouterAttributeScanner
    {
        return new RouterAttributeScanner();
    }
}
