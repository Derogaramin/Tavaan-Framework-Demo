<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy\Exceptions;

use Tavaan\Exception\TavaanException;

class LazyProxyEngineException extends TavaanException
{
    protected const CODE = 9434;
    public const MESSAGE_ID = 'ERR_LazyProxy';
    protected const DEFAULT_MESSAGE = 'خطای موتور پراکسی تنبل';
}
