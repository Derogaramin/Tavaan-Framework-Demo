<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url\Exceptions;

use Tavaan\Exception\TavaanException;

class UrlEngineException extends TavaanException
{
    protected const CODE = 9424;
    public const MESSAGE_ID = 'ERR_Url';
    protected const DEFAULT_MESSAGE = 'خطای موتور URL';
}
