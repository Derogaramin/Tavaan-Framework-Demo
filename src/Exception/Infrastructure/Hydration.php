<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست هیدراتاسیون — Hydration failure.
 *
 * کد یکتا: 2206 · شناسهٔ پیام: ERR_DB_HYDRATION
 */
final class Hydration extends DatabaseException
{
    protected const CODE = 2206;

    public const MESSAGE_ID = 'ERR_DB_HYDRATION';

    protected const DEFAULT_MESSAGE = 'شکست هیدراتاسیون — Hydration failure';
}
