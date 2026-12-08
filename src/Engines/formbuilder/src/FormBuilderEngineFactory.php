<?php

declare(strict_types=1);

namespace Tavaan\Engines\FormBuilder;

use Tavaan\Engines\Csrf\CsrfEngine;

/**
 * کارخانهٔ موتور سازندهٔ فرم.
 *
 * وابستگی واقعی تزریق می‌شود: CsrfEngine (auto-CSRF + نام فیلد _csrf_token).
 * هیچ‌سازی بدون آرگومان مجاز نیست.
 */
final class FormBuilderEngineFactory
{
    public static function create(CsrfEngine $csrf): FormBuilderEngine
    {
        return new FormBuilderEngine($csrf);
    }
}
