<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response\Exceptions;

use Tavaan\Exception\TavaanException;

class ResponseEngineException extends TavaanException
{
    protected const CODE = 9464;
    public const MESSAGE_ID = 'ERR_Response';
    protected const DEFAULT_MESSAGE = 'خطای موتور پاسخ';
}
