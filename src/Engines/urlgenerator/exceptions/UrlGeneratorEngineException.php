<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator\Exceptions;

use Tavaan\Exception\TavaanException;

class UrlGeneratorEngineException extends TavaanException
{
    protected const CODE = 9470;
    public const MESSAGE_ID = 'ERR_UrlGenerator';
    protected const DEFAULT_MESSAGE = 'خطای موتور تولیدکنندهٔ URL';
}
