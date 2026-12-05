<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Exceptions;

use Tavaan\Exception\TavaanException;

class CmsKitException extends TavaanException
{
    protected const CODE = 9001;
    public const MESSAGE_ID = 'ERR_CmsKit';
    protected const DEFAULT_MESSAGE = 'خطای واحد CmsKit';
}
