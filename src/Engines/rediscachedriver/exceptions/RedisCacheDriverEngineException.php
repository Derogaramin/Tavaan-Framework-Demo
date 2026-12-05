<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver\Exceptions;

use Tavaan\Exception\TavaanException;

class RedisCacheDriverEngineException extends TavaanException
{
    protected const CODE = 9403;
    public const MESSAGE_ID = 'ERR_RedisCacheDriver';
    protected const DEFAULT_MESSAGE = 'خطای موتور درایور کش Redis';
}
