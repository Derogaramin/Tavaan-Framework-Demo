<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit\Exceptions;

use Tavaan\Exception\TavaanException;

class RateLimitEngineException extends TavaanException
{
    protected const CODE = 9490;
    public const MESSAGE_ID = 'ERR_RateLimit';
    protected const DEFAULT_MESSAGE = 'خطای موتور محدودیت نرخ';
}
