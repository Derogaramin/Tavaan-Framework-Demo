<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver\Exceptions;

use Tavaan\Exception\TavaanException;

class FileSessionDriverEngineException extends TavaanException
{
    protected const CODE = 9486;
    public const MESSAGE_ID = 'ERR_FileSessionDriver';
    protected const DEFAULT_MESSAGE = 'خطای موتور راه‌انداز جلسهٔ فایلی';
}
