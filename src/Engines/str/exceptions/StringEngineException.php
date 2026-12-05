<?php

declare(strict_types=1);

namespace Tavaan\Engines\Str\Exceptions;

use Tavaan\Exception\TavaanException;

class StringEngineException extends TavaanException
{
    protected const CODE = 9503;
    public const MESSAGE_ID = 'ERR_Str';
    protected const DEFAULT_MESSAGE = 'خطای موتور رشته';
}
