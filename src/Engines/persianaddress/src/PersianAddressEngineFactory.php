<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

final class PersianAddressEngineFactory
{
    public static function create(): PersianAddressEngine
    {
        return new PersianAddressEngine();
    }
}
