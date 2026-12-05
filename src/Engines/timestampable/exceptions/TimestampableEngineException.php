<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable\Exceptions;

use Tavaan\Exception\TavaanException;

class TimestampableEngineException extends TavaanException
{
    protected const CODE = 9439;
    public const MESSAGE_ID = 'ERR_Timestampable';
    protected const DEFAULT_MESSAGE = 'خطای موتور زمان‌سنج';
}
