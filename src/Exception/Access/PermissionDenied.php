<?php

declare(strict_types=1);

namespace Tavaan\Exception\Access;

use Tavaan\Exception\AccessException;

/**
 * برگهٔ نهایی درخت استثنا: دسترسی مجاز نیست — Permission denied.
 *
 * کد یکتا: 4105 · شناسهٔ پیام: ERR_PERMISSION_DENIED
 */
final class PermissionDenied extends AccessException
{
    protected const CODE = 4105;

    public const MESSAGE_ID = 'ERR_PERMISSION_DENIED';

    protected const DEFAULT_MESSAGE = 'دسترسی مجاز نیست — Permission denied';
}
