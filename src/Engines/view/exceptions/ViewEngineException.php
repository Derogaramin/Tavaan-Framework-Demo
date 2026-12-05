<?php

declare(strict_types=1);

namespace Tavaan\Engines\View\Exceptions;

use Tavaan\Exception\TavaanException;

class ViewEngineException extends TavaanException
{
    protected const CODE = 9473;
    public const MESSAGE_ID = 'ERR_View';
    protected const DEFAULT_MESSAGE = 'خطای موتور نما';
}
