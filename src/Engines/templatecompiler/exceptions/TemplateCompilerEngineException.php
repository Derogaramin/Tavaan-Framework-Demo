<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler\Exceptions;

use Tavaan\Exception\TavaanException;

class TemplateCompilerEngineException extends TavaanException
{
    protected const CODE = 9466;
    public const MESSAGE_ID = 'ERR_TemplateCompiler';
    protected const DEFAULT_MESSAGE = 'خطای موتور کامپایلر قالب';
}
