<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official\Exceptions;

use Tavaan\Exception\TavaanException;

class OfficialException extends TavaanException
{
    protected const CODE = 9001;
    public const MESSAGE_ID = 'ERR_Official';
    protected const DEFAULT_MESSAGE = 'خطای واحد Official';
}
