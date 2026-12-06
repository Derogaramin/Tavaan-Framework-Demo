<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\Querybuilder\QueryBuilderEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * کارخانهٔ UnitOfWorkEngine — TransactionEngine + IdentityMapEngine + DatabaseEngine +
 * QueryBuilderEngine می‌سازد و تزریق می‌کند (واگذاری SQL به QueryBuilder برای رفع SQLi).
 */
final class UnitOfWorkEngineFactory
{
    public static function create(): UnitOfWorkEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $transaction = new TransactionEngine($database);
        $transaction->register();
        $transaction->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $engine = new UnitOfWorkEngine($transaction, $map, $database, $qb);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
