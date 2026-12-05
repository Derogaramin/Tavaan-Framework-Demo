<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۴ — Persian Address: قالب‌بندی و اعتبارسنجی آدرس ایرانی (استان/شهر/خیابان/کدپستی).
 * phase 870، layer 1، group persian-first، profile shared+full، survival vital.
 * وابستگی: engine.persian-validation (برای کدپستی).
 */
final class PersianAddressEngine extends AbstractEngine
{
    public function __construct(private readonly ?PersianValidationEngine $validation = null)
    {
    }

    /**
     * @param array{province?:string, city?:string, street?:string, postal?:string} $address
     */
    public function format(array $address): string
    {
        $parts = array_filter(
            [$address['province'] ?? null, $address['city'] ?? null, $address['street'] ?? null, $address['postal'] ?? null],
            static fn ($v): bool => $v !== null && $v !== '',
        );

        return implode('، ', $parts);
    }

    public function validatePostal(string $postal): bool
    {
        return ($this->validation ?? new PersianValidationEngine())->postalCode($postal);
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
