<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver\Exceptions;

use Tavaan\Exception\TavaanException;

class MemoryCacheDriverEngineException extends TavaanException
{
    protected const CODE = 9402;
    public const MESSAGE_ID = 'ERR_MemoryCacheDriver';
    protected const DEFAULT_MESSAGE = 'خطای موتور درایور کش حافظه';
}
