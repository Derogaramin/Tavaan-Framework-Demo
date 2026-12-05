<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox\Exceptions;

use Tavaan\Exception\TavaanException;

class OutboxEngineException extends TavaanException
{
    protected const CODE = 9477;
    public const MESSAGE_ID = 'ERR_Outbox';
    protected const DEFAULT_MESSAGE = 'خطای موتور صندوق خروجی';
}
