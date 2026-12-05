<?php

declare(strict_types=1);

namespace Tavaan\Engines\Xml\Exceptions;

use Tavaan\Exception\TavaanException;

class XmlEngineException extends TavaanException
{
    protected const CODE = 9361;
    public const MESSAGE_ID = 'ERR_Xml';
    protected const DEFAULT_MESSAGE = 'خطای موتور اکس‌ام‌ال';
}
