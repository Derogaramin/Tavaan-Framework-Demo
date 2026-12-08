<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Engines\PersianValidation\Exceptions\PersianValidationEngineException;

/**
 * مقدار-شیء موبایل ایرانی (۱۱ رقم با پیشوند ۰۹، یا ۱۲ رقم با ۹۸۹).
 * رقم سوم باید ۹ (پیشوند اپراتور معتبر) باشد؛ `090…` رد می‌شود.
 */
final readonly class Mobile
{
    public string $value;

    public function __construct(string $mobile, ?PersianValidationEngine $engine = null)
    {
        $validator = $engine ?? new PersianValidationEngine(new \Tavaan\Engines\Str\StringEngine());
        if (!$validator->mobile($mobile)) {
            PersianValidationEngineException::raise(
                'موبایل نامعتبر — invalid mobile: ' . $mobile,
                ['value' => $mobile],
            );
        }
        $this->value = $mobile;
    }
}
