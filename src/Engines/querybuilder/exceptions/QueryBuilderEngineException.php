<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder\Exceptions;

use Tavaan\Exception\TavaanException;

class QueryBuilderEngineException extends TavaanException
{
    protected const CODE = 9452;
    public const MESSAGE_ID = 'ERR_QueryBuilder';
    protected const DEFAULT_MESSAGE = 'خطای موتور سازندهٔ کوئری';
}
