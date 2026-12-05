<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer\Exceptions;

use Tavaan\Exception\TavaanException;

class StaticAnalyzerEngineException extends TavaanException
{
    protected const CODE = 9476;
    public const MESSAGE_ID = 'ERR_StaticAnalyzer';
    protected const DEFAULT_MESSAGE = 'خطای موتور تحلیل‌گر ایستا';
}
