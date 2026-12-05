<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie\Exceptions;

use Tavaan\Exception\TavaanException;

class CookieEngineException extends TavaanException
{
    protected const CODE = 9415;
    public const MESSAGE_ID = 'ERR_Cookie';
    protected const DEFAULT_MESSAGE = 'خطای موتور کوکی';
}
