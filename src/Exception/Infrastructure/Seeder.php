<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست بذرکاری — Seeder failure.
 *
 * کد یکتا: 2205 · شناسهٔ پیام: ERR_DB_SEEDER
 */
final class Seeder extends DatabaseException
{
    protected const CODE = 2205;

    public const MESSAGE_ID = 'ERR_DB_SEEDER';

    protected const DEFAULT_MESSAGE = 'شکست بذرکاری — Seeder failure';
}
