<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer\Exceptions;

use Tavaan\Exception\TavaanException;

class ViewComposerEngineException extends TavaanException
{
    protected const CODE = 9472;
    public const MESSAGE_ID = 'ERR_ViewComposer';
    protected const DEFAULT_MESSAGE = 'خطای موتور آهنگر ویو';
}
