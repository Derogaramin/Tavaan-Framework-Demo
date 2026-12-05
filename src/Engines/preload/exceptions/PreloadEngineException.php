<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload\Exceptions;

use Tavaan\Exception\TavaanException;

class PreloadEngineException extends TavaanException
{
    protected const CODE = 9496;
    public const MESSAGE_ID = 'ERR_Preload';
    protected const DEFAULT_MESSAGE = 'خطای موتور پیش‌بارگذاری';
}
