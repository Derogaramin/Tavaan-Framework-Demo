<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset\Exceptions;

use Tavaan\Exception\TavaanException;

class AssetEngineException extends TavaanException
{
    protected const CODE = 9457;
    public const MESSAGE_ID = 'ERR_Asset';
    protected const DEFAULT_MESSAGE = 'خطای موتور منابع';
}
