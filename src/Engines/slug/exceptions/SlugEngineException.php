<?php

declare(strict_types=1);

namespace Tavaan\Engines\Slug\Exceptions;

use Tavaan\Exception\TavaanException;

class SlugEngineException extends TavaanException
{
    protected const CODE = 9420;
    public const MESSAGE_ID = 'ERR_Slug';
    protected const DEFAULT_MESSAGE = 'خطای موتور اسلاگ';
}
