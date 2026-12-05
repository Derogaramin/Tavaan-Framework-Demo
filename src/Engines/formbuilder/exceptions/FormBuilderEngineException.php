<?php

declare(strict_types=1);

namespace Tavaan\Engines\FormBuilder\Exceptions;

use Tavaan\Exception\TavaanException;

class FormBuilderEngineException extends TavaanException
{
    protected const CODE = 9460;
    public const MESSAGE_ID = 'ERR_FormBuilder';
    protected const DEFAULT_MESSAGE = 'خطای موتور سازندهٔ فرم';
}
