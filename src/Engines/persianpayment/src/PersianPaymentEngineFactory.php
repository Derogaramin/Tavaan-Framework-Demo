<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

final class PersianPaymentEngineFactory
{
    public static function create(): PersianPaymentEngine
    {
        return new PersianPaymentEngine();
    }
}
