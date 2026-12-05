<?php

declare(strict_types=1);

namespace Tavaan\Engines\Dto\Exceptions;

use Tavaan\Exception\TavaanException;

class DtoEngineException extends TavaanException
{
    protected const CODE = 9430;
    public const MESSAGE_ID = 'ERR_Dto';
    protected const DEFAULT_MESSAGE = 'خطای موتور شیء انتقال داده';
}
