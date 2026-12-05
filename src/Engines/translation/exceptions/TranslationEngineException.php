<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation\Exceptions;

use Tavaan\Exception\TavaanException;

class TranslationEngineException extends TavaanException
{
    protected const CODE = 9469;
    public const MESSAGE_ID = 'ERR_Translation';
    protected const DEFAULT_MESSAGE = 'خطای موتور ترجمه';
}
