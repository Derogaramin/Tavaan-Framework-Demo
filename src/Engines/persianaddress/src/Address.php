<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

use Tavaan\Engines\PersianAddress\Exceptions\PersianAddressEngineException;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;

/**
 * مقدار-شیء آدرس ایرانی — استان/شهر/خیابان/کدپستی/واحد با اعتبارسنجی هنگام ساخت.
 * کدپستی از طریق PersianValidationEngine تأیید می‌شود؛ استان از طریق Province enum.
 */
final readonly class Address
{
    public function __construct(
        public string $province,
        public string $city,
        public string $street,
        public string $postal,
        public ?string $unit = null,
        ?PersianValidationEngine $validation = null,
    ) {
        if (!Province::isValidName($province)) {
            PersianAddressEngineException::raise(
                'استان نامعتبر — invalid province: ' . $province,
                ['province' => $province],
            );
        }
        $validator = $validation ?? new PersianValidationEngine(new \Tavaan\Engines\Str\StringEngine());
        if (!$validator->postalCode($postal)) {
            PersianAddressEngineException::raise(
                'کد پستی نامعتبر — invalid postal code: ' . $postal,
                ['postal' => $postal],
            );
        }
        if ($city === '' || $street === '') {
            PersianAddressEngineException::raise(
                'شهر/خیابان خالی — city/street required',
                ['city' => $city, 'street' => $street],
            );
        }
    }
}
