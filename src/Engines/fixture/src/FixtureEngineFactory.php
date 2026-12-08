<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

final class FixtureEngineFactory
{
    public static function create(
        ?FileEngine $file = null,
        ?DatabaseEngine $database = null,
        ?TransactionEngine $transaction = null,
    ): FixtureEngine {
        return new FixtureEngine($file, $database, $transaction);
    }
}
