<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Engines\PersianValidation\Exceptions\PersianValidationEngineException;

/**
 * مقدار-شیء شبا ایرانی (IR + ۲۴ رقم) — اعتبارسنجی mod-97 هنگام ساخت.
 */
final readonly class Iban
{
    public string $value;

    public function __construct(string $iban, ?PersianValidationEngine $engine = null)
    {
        $validator = $engine ?? new PersianValidationEngine(new \Tavaan\Engines\Str\StringEngine());
        if (!$validator->iban($iban)) {
            PersianValidationEngineException::raise(
                'شبا نامعتبر — invalid IBAN: ' . $iban,
                ['value' => $iban],
            );
        }
        $this->value = $iban;
    }
}
