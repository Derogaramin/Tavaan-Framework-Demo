<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration\Exceptions;

use Tavaan\Exception\TavaanException;

class MigrationEngineException extends TavaanException
{
    protected const CODE = 9451;
    public const MESSAGE_ID = 'ERR_Migration';
    protected const DEFAULT_MESSAGE = 'خطای موتور مهاجرت';
}
