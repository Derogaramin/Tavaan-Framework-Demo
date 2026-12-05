<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot\Exceptions;

use Tavaan\Exception\TavaanException;

class HoneypotEngineException extends TavaanException
{
    protected const CODE = 9488;
    public const MESSAGE_ID = 'ERR_Honeypot';
    protected const DEFAULT_MESSAGE = 'خطای موتور تلهٔ عسل';
}
