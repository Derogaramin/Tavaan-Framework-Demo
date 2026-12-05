<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver\Exceptions;

use Tavaan\Exception\TavaanException;

class FileCacheDriverEngineException extends TavaanException
{
    protected const CODE = 9401;
    public const MESSAGE_ID = 'ERR_FileCacheDriver';
    protected const DEFAULT_MESSAGE = 'خطای موتور درایور کش فایل';
}
