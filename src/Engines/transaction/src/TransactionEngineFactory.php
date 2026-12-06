<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ TransactionEngine — وابستگی‌ها را می‌سازد، بوت می‌کند و تزریق می‌کند.
 *
 * DatabaseEngine ساخته + register/boot می‌شود و به TransactionEngine تزریق می‌گردد
 * (DatabaseEngine اکنون DatabaseConnection را پیاده می‌کند).
 */
final class TransactionEngineFactory
{
    public static function create(): TransactionEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $engine = new TransactionEngine($database);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
