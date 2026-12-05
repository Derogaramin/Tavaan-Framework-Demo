<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag\Exceptions;

use Tavaan\Exception\TavaanException;

class ErrorBagEngineException extends TavaanException
{
    protected const CODE = 9458;
    public const MESSAGE_ID = 'ERR_ErrorBag';
    protected const DEFAULT_MESSAGE = 'خطای موتور کیسهٔ خطا';
}
