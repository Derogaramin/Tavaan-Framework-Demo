<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization\Exceptions;

use Tavaan\Exception\TavaanException;

class LocalizationEngineException extends TavaanException
{
    protected const CODE = 9461;
    public const MESSAGE_ID = 'ERR_Localization';
    protected const DEFAULT_MESSAGE = 'خطای موتور بومی‌سازی';
}
