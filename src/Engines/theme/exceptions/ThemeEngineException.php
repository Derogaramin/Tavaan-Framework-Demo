<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme\Exceptions;

use Tavaan\Exception\TavaanException;

class ThemeEngineException extends TavaanException
{
    protected const CODE = 9468;
    public const MESSAGE_ID = 'ERR_Theme';
    protected const DEFAULT_MESSAGE = 'خطای موتور تم';
}
