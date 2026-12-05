<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient\Exceptions;

use Tavaan\Exception\TavaanException;

class HttpClientEngineException extends TavaanException
{
    protected const CODE = 9417;
    public const MESSAGE_ID = 'ERR_HttpClient';
    protected const DEFAULT_MESSAGE = 'خطای موتور کلاینت HTTP';
}
