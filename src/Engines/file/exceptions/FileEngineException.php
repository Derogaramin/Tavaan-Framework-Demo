<?php

declare(strict_types=1);

namespace Tavaan\Engines\File\Exceptions;

use Tavaan\Exception\TavaanException;

class FileEngineException extends TavaanException
{
    protected const CODE = 9416;
    public const MESSAGE_ID = 'ERR_File';
    protected const DEFAULT_MESSAGE = 'خطای موتور فایل';
}
