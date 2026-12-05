<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver\Exceptions;

use Tavaan\Exception\TavaanException;

class ApcuCacheDriverEngineException extends TavaanException
{
    protected const CODE = 9400;
    public const MESSAGE_ID = 'ERR_ApcuCacheDriver';
    protected const DEFAULT_MESSAGE = 'خطای موتور درایور کش APCu';
}
