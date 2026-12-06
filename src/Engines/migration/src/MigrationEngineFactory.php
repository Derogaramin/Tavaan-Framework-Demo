<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * کارخانهٔ MigrationEngine — DatabaseEngine + TransactionEngine می‌سازد، بوت و تزریق.
 *
 * هر مهاجرت در TransactionEngine->run() پیچیده می‌شود؛ بنابراین هر دو وابستگی
 * ساخته + register/boot شده و به MigrationEngine تزریق می‌گردند.
 */
final class MigrationEngineFactory
{
    public static function create(): MigrationEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $transaction = new TransactionEngine($database);
        $transaction->register();
        $transaction->boot();
        $engine = new MigrationEngine($database, $transaction);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
