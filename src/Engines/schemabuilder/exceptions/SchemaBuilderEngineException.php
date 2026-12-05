<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder\Exceptions;

use Tavaan\Exception\TavaanException;

class SchemaBuilderEngineException extends TavaanException
{
    protected const CODE = 9454;
    public const MESSAGE_ID = 'ERR_SchemaBuilder';
    protected const DEFAULT_MESSAGE = 'خطای موتور سازندهٔ طرح‌واره';
}
