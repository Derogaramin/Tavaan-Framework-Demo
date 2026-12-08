<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\Str\StringEngine;

/**
 * موتور ۸۴ — Persian Address: قالب‌بندی و اعتبارسنجی آدرس ایرانی (استان/شهر/خیابان/کدپستی).
 *
 * HIGH (گروه ۸): وابستگی engine.persian-validation اکنون واقعاً سیم‌کشی شده —
 * ctor param غیر-nullable `PersianValidationEngine` (رفع anti-pattern `?? new …`).
 * Province enum (۳۱ استان) + Address VO با اعتبارسنجی هنگام ساخت.
 * `format()` با ویرگول فارسی `،`؛ `validate()` کیسهٔ خطا برمی‌گرداند.
 *
 * phase 870، layer 1، group persian-first، profile shared+full، survival vital.
 */
final class PersianAddressEngine extends AbstractEngine
{
    public function __construct(
        private readonly PersianValidationEngine $validation,
        private readonly StringEngine $str = new StringEngine(),
    ) {
    }

    /**
     * قالب‌بندی آرایهٔ آدرس با ویرگول فارسی.
     *
     * @param array{province?:string, city?:string, street?:string, postal?:string} $address
     */
    public function format(array $address): string
    {
        $parts = array_filter(
            [$address['province'] ?? null, $address['city'] ?? null, $address['street'] ?? null, $address['postal'] ?? null],
            static fn ($v): bool => $v !== null && $v !== '',
        );
        $joined = implode('، ', $parts);

        return $this->str::toPersianDigits($joined);
    }

    /** قالب‌بندی از روی Address VO (اعتبارسنجی‌شده هنگام ساخت). */
    public function formatAddress(Address $address): string
    {
        $parts = array_filter(
            [$address->province, $address->city, $address->street, $address->postal, $address->unit],
            static fn ($v): bool => $v !== null && $v !== '',
        );

        return $this->str::toPersianDigits(implode('، ', $parts));
    }

    public function validatePostal(string $postal): bool
    {
        return $this->validation->postalCode($postal);
    }

    /**
     * اعتبارسنجی کامل آدرس — کیسهٔ خطا (آرایهٔ پیام‌ها).
     *
     * @param array{province?:string, city?:string, street?:string, postal?:string} $address
     * @return list<string>
     */
    public function validate(array $address): array
    {
        $errors = [];
        if (($address['province'] ?? '') === '' || !Province::isValidName((string) ($address['province'] ?? ''))) {
            $errors[] = 'استان نامعتبر است — invalid province';
        }
        if (($address['city'] ?? '') === '') {
            $errors[] = 'شهر الزامی است — city is required';
        }
        if (($address['street'] ?? '') === '') {
            $errors[] = 'خیابان الزامی است — street is required';
        }
        if (($address['postal'] ?? '') === '' || !$this->validation->postalCode((string) ($address['postal'] ?? ''))) {
            $errors[] = 'کد پستی نامعتبر است — invalid postal code';
        }

        return $errors;
    }

    public function validation(): PersianValidationEngine
    {
        return $this->validation;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-address',
            version: '0.1.0',
            name: 'Persian Address',
            persianName: 'آدرس فارسی',
            contract: 'EngineContract',
            layer: 1,
            phase: 870,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.persian-validation'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
