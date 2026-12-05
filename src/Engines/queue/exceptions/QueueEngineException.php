<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue\Exceptions;

use Tavaan\Exception\TavaanException;

class QueueEngineException extends TavaanException
{
    protected const CODE = 9478;
    public const MESSAGE_ID = 'ERR_Queue';
    protected const DEFAULT_MESSAGE = 'خطای موتور صف';
}
