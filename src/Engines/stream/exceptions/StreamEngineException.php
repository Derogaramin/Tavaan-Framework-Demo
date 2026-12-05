<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream\Exceptions;

use Tavaan\Exception\TavaanException;

class StreamEngineException extends TavaanException
{
    protected const CODE = 9421;
    public const MESSAGE_ID = 'ERR_Stream';
    protected const DEFAULT_MESSAGE = 'خطای موتور جریان';
}
