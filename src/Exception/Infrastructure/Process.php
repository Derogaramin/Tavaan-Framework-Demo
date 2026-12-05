<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * برگهٔ نهایی درخت استثنا: شکست فرایند — Process failure.
 *
 * کد یکتا: 2402 · شناسهٔ پیام: ERR_PROCESS
 */
final class Process extends InfrastructureException
{
    protected const CODE = 2402;

    public const MESSAGE_ID = 'ERR_PROCESS';

    protected const DEFAULT_MESSAGE = 'شکست فرایند — Process failure';
}
