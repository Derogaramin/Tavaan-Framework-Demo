<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus\Exceptions;

use Tavaan\Exception\TavaanException;

class EventBusEngineException extends TavaanException
{
    protected const CODE = 9410;
    public const MESSAGE_ID = 'ERR_EventBus';
    protected const DEFAULT_MESSAGE = 'خطای موتور گذار رویداد';
}
