<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent\Exceptions;

use Tavaan\Exception\TavaanException;

class DomainEventEngineException extends TavaanException
{
    protected const CODE = 9408;
    public const MESSAGE_ID = 'ERR_DomainEvent';
    protected const DEFAULT_MESSAGE = 'خطای موتور رویداد دامنه';
}
