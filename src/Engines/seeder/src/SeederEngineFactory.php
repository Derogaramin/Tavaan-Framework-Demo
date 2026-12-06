<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ SeederEngine — DatabaseEngine می‌سازد، بوت و تزریق؛ env از APP_ENV.
 *
 * محیط از getenv('APP_ENV') خوانده می‌شود. fail-closed: اگر APP_ENV تنظیم‌نشده
 * باشد (استقرار اشتباه، کلون تازه، کانتینر بدون env)، پیش‌فرض 'production' در نظر
 * گرفته می‌شود — یعنی seed() بدون --force مسدود می‌ماند تا زمانی که APP_ENV به‌طور
 * صریح به development/testing/staging تنظیم شود.
 */
final class SeederEngineFactory
{
    public static function create(): SeederEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $env = (string) (getenv('APP_ENV') ?: 'production');
        $engine = new SeederEngine($database, $env);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
