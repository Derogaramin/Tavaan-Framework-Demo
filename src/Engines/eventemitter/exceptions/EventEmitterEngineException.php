<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter\Exceptions;

use Tavaan\Exception\TavaanException;

class EventEmitterEngineException extends TavaanException
{
    protected const CODE = 9405;
    public const MESSAGE_ID = 'ERR_EventEmitter';
    protected const DEFAULT_MESSAGE = 'خطای موتور صدورکنندهٔ رویداد';
}
