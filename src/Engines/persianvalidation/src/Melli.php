<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Engines\PersianValidation\Exceptions\PersianValidationEngineException;

/**
 * مقدار-شیء کد ملی ایرانی — اعتبارسنجی هنگام ساخت (mod-11، وزن‌های ۱۰..۲).
 * `۱۲۳۴۵۶۷۸۹۱` معتبر است؛ ورودی نامعتبر → PersianValidationEngineException.
 */
final readonly class Melli
{
    public string $value;

    public function __construct(string $code, ?PersianValidationEngine $engine = null)
    {
        $validator = $engine ?? new PersianValidationEngine(new \Tavaan\Engines\Str\StringEngine());
        if (!$validator->nationalId($code)) {
            PersianValidationEngineException::raise(
                'کد ملی نامعتبر — invalid national id: ' . $code,
                ['value' => $code],
            );
        }
        $this->value = $code;
    }
}
