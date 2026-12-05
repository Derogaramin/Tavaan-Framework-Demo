<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request\Exceptions;

use Tavaan\Exception\TavaanException;

class RequestEngineException extends TavaanException
{
    protected const CODE = 9463;
    public const MESSAGE_ID = 'ERR_Request';
    protected const DEFAULT_MESSAGE = 'خطای موتور درخواست';
}
