<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload\Exceptions;

use Tavaan\Exception\TavaanException;

class UploadEngineException extends TavaanException
{
    protected const CODE = 9423;
    public const MESSAGE_ID = 'ERR_Upload';
    protected const DEFAULT_MESSAGE = 'خطای موتور آپلود';
}
