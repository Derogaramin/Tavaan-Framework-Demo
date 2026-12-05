<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination\Exceptions;

use Tavaan\Exception\TavaanException;

class PaginationEngineException extends TavaanException
{
    protected const CODE = 9436;
    public const MESSAGE_ID = 'ERR_Pagination';
    protected const DEFAULT_MESSAGE = 'خطای موتور صفحه‌بندی';
}
