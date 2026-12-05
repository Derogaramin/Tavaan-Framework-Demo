<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard\Exceptions;

use Tavaan\Exception\TavaanException;

class DeprecationGuardEngineException extends TavaanException
{
    protected const CODE = 9475;
    public const MESSAGE_ID = 'ERR_DeprecationGuard';
    protected const DEFAULT_MESSAGE = 'خطای موتور محافظ منسوخی';
}
