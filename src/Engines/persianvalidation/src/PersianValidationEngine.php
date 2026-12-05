<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۰ — Persian Validation: اعتبارسنجی بومی (کدملی، شبا IR، موبایل، کدپستی).
 * phase 830، layer 1، group persian-first، profile shared+full، survival vital.
 */
final class PersianValidationEngine extends AbstractEngine
{
    /** کد ملی ۱۰رقمی با الگوریتم چک‌سام (وزن‌های ۱۰..۲). */
    public function nationalId(string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== 10 || preg_match('/^(\d)\1+$/', $code)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $code[$i] * (10 - $i);
        }
        $rem = $sum % 11;
        $check = ($rem < 2) ? $rem : 11 - $rem;

        return $check === (int) $code[9];
    }

    /** شبا ایرانی (IR + ۲۴ رقم) با بررسی mod 97. */
    public function iban(string $iban): bool
    {
        $iban = strtoupper((string) preg_replace('/\s+/', '', $iban));
        if (!preg_match('/^IR\d{24}$/', $iban)) {
            return false;
        }
        $bban = substr($iban, 4);        // ۲۲ رقم BBAN
        $check = substr($iban, 2, 2);    // ۲ رقم کنترل
        $rearranged = $bban . '1827' . $check; // BBAN + IR(1827) + کنترل
        $rem = 0;
        $len = strlen($rearranged);
        for ($i = 0; $i < $len; $i++) {
            $rem = ($rem * 10 + (int) $rearranged[$i]) % 97;
        }

        return $rem === 1;
    }

    /** موبایل ایرانی: 09xxxxxxxxx یا 989xxxxxxxxx. */
    public function mobile(string $mobile): bool
    {
        $m = preg_replace('/\D/', '', $mobile) ?? '';
        if (strlen($m) === 11 && str_starts_with($m, '09')) {
            return true;
        }
        if (strlen($m) === 12 && str_starts_with($m, '989')) {
            return true;
        }

        return false;
    }

    /** کد پستی ۱۰رقمی (نه همه یکسان، نه آغاز با صفر). */
    public function postalCode(string $code): bool
    {
        $c = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($c) !== 10 || preg_match('/^(\d)\1+$/', $c) || $c[0] === '0') {
            return false;
        }

        return true;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-validation',
            version: '0.1.0',
            name: 'Persian Validation',
            persianName: 'اعتبارسنجی فارسی',
            contract: 'EngineContract',
            layer: 1,
            phase: 830,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
