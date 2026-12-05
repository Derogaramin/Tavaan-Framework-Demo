<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore\Exceptions;

use Tavaan\Exception\TavaanException;

class EventStoreEngineException extends TavaanException
{
    protected const CODE = 9412;
    public const MESSAGE_ID = 'ERR_EventStore';
    protected const DEFAULT_MESSAGE = 'خطای موتور ذخیرهٔ رویداد';
}
