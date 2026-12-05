<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;

final class TransactionEngineFactory
{
    public static function create(): TransactionEngine
    {
        return new TransactionEngine();
    }
}
