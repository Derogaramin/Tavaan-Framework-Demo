<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Engines\PersianValidation\Exceptions\PersianValidationEngineException;

/**
 * مقدار-شیء کد پستی ایرانی (۱۰ رقم، نه همه‌یکسان، نه آغاز با صفر).
 */
final readonly class PostalCode
{
    public string $value;

    public function __construct(string $code, ?PersianValidationEngine $engine = null)
    {
        $validator = $engine ?? new PersianValidationEngine(new \Tavaan\Engines\Str\StringEngine());
        if (!$validator->postalCode($code)) {
            PersianValidationEngineException::raise(
                'کد پستی نامعتبر — invalid postal code: ' . $code,
                ['value' => $code],
            );
        }
        $this->value = $code;
    }
}
