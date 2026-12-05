<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner\Exceptions;

use Tavaan\Exception\TavaanException;

class RouterAttributeScannerException extends TavaanException
{
    protected const CODE = 9001;
    public const MESSAGE_ID = 'ERR_RouterAttributeScanner';
    protected const DEFAULT_MESSAGE = 'خطای واحد RouterAttributeScanner';
}
