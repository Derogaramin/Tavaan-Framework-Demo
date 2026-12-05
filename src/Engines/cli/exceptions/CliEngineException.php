<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli\Exceptions;

use Tavaan\Exception\TavaanException;

class CliEngineException extends TavaanException
{
    protected const CODE = 9495;
    public const MESSAGE_ID = 'ERR_Cli';
    protected const DEFAULT_MESSAGE = 'خطای موتور خط فرمان';
}
