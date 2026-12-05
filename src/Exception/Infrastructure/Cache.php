<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * برگهٔ نهایی: شکست عملیات کش — Cache backend failure.
 *
 * کد یکتا: ۲۵۰۱ · شناسهٔ پیام: ERR_CACHE.
 * شامل: نبود backend (APCu/Redis)، شکست ذخیره/بازیابی/اتصال درایور کش.
 */
final class Cache extends InfrastructureException
{
    protected const CODE = 2501;

    public const MESSAGE_ID = 'ERR_CACHE';

    protected const DEFAULT_MESSAGE = 'شکست عملیات کش — Cache operation failure';
}
