<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher\Exceptions;

use Tavaan\Exception\TavaanException;

class EventDispatcherEngineException extends TavaanException
{
    protected const CODE = 9411;
    public const MESSAGE_ID = 'ERR_EventDispatcher';
    protected const DEFAULT_MESSAGE = 'خطای موتور توزیع‌کنندهٔ رویداد';
}
