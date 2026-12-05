<?php

declare(strict_types=1);

namespace Tavaan\Engines\FormBuilder;

final class FormBuilderEngineFactory
{
    public static function create(): FormBuilderEngine
    {
        return new FormBuilderEngine();
    }
}
