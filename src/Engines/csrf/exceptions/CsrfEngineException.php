<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf\Exceptions;

use Tavaan\Exception\TavaanException;

class CsrfEngineException extends TavaanException
{
    protected const CODE = 9484;
    public const MESSAGE_ID = 'ERR_Csrf';
    protected const DEFAULT_MESSAGE = 'خطای موتور محافظت CSRF';
}
