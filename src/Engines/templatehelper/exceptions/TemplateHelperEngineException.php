<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper\Exceptions;

use Tavaan\Exception\TavaanException;

class TemplateHelperEngineException extends TavaanException
{
    protected const CODE = 9467;
    public const MESSAGE_ID = 'ERR_TemplateHelper';
    protected const DEFAULT_MESSAGE = 'خطای موتور کمکی قالب';
}
