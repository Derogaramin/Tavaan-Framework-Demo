<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * برگهٔ نهایی درخت استثنا: خطای شبکه — Network error.
 *
 * کد یکتا: 2401 · شناسهٔ پیام: ERR_NETWORK
 */
final class Network extends InfrastructureException
{
    protected const CODE = 2401;

    public const MESSAGE_ID = 'ERR_NETWORK';

    protected const DEFAULT_MESSAGE = 'خطای شبکه — Network error';
}
