<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ SeederEngine — DatabaseEngine می‌سازد، بوت و تزریق؛ env از APP_ENV.
 *
 * محیط از getenv('APP_ENV') خوانده می‌شود (پیش‌فرض '' = غیر تولید).
 */
final class SeederEngineFactory
{
    public static function create(): SeederEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $env = (string) (getenv('APP_ENV') ?: '');
        $engine = new SeederEngine($database, $env);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
