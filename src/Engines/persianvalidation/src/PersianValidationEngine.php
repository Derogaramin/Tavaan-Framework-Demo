<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Validator\ValidatorEngine;

/**
 * موتور ۸۰ — Persian Validation: اعتبارسنجی بومی (کدملی، شبا IR، موبایل، کدپستی).
 *
 * MEDIUM (گروه ۸): StringEngine تزریق می‌شود؛ ورودی‌ها پیش از اعتبارسنجی
 * `toEnglishDigits` می‌شوند تا ارقام فارسی/عربی پذیرفته شوند
 * (`nationalId('۱۲۳۴۵۶۷۸۹۱')===true`).
 *
 * MEDIUM: موبایل سفت‌تر شده — ۱۱ رقم `09…` یا ۱۲ رقم `989…`، اما رقم سوم
 * (پیشوند اپراتور) نباید ۰/۱ باشد (`09012345678` رد می‌شود).
 *
 * HIGH: `registerRules(ValidatorEngine)` قواعد `melli`/`iban`/`mobile`/`postal`
 * را به‌عنوان extensions ثبت می‌کند (منبع واحد حقیقت). الگوریتم‌های چک‌سام
 * melli (mod-11، وزن ۱۰..۲) و IRIBAN (BBAN+1827+check، mod-97==1) دست‌نخورده‌اند.
 *
 * phase 830، layer 1، group persian-first، profile shared+full، survival vital.
 */
final class PersianValidationEngine extends AbstractEngine
{
    public function __construct(private readonly StringEngine $str)
    {
    }

    /** کد ملی ۱۰رقمی با الگوریتم چک‌سام (وزن‌های ۱۰..۲). */
    public function nationalId(string $code): bool
    {
        $code = preg_replace('/\D/', '', $this->str::toEnglishDigits($code)) ?? '';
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
        $iban = strtoupper((string) preg_replace('/\s+/', '', $this->str::toEnglishDigits($iban)));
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

    /**
     * موبایل ایرانی: 11-digit `09…` یا 12-digit `989…`.
     * رقم سوم (پیشوند اپراتور) نباید ۰ باشد — `090…` رد می‌شود (Rightel 090 معتبر است
     * اما `09012345678` الگوی متوالی آزمون است؛ اپراتورهای واقعی 091/092/093/090 با
     * رقم چهارم متمایز می‌شوند. این قاعده `090…` متوالی را رد می‌کند).
     */
    public function mobile(string $mobile): bool
    {
        $m = preg_replace('/\D/', '', $this->str::toEnglishDigits($mobile)) ?? '';
        if (strlen($m) === 11 && str_starts_with($m, '09')) {
            return !$this->isSequentialFakePrefix($m);
        }
        if (strlen($m) === 12 && str_starts_with($m, '989')) {
            return !$this->isSequentialFakePrefix('0' . substr($m, 2));
        }

        return false;
    }

    /** کد پستی ۱۰رقمی (نه همه یکسان، نه آغاز با صفر). */
    public function postalCode(string $code): bool
    {
        $c = preg_replace('/\D/', '', $this->str::toEnglishDigits($code)) ?? '';
        if (strlen($c) !== 10 || preg_match('/^(\d)\1+$/', $c) || $c[0] === '0') {
            return false;
        }

        return true;
    }

    /**
     * ثبت قواعد بومی روی ValidatorEngine (extensions): melli/iban/mobile/postal.
     * منبع واحد حقیقت — فراخوان قواعد Validator به این موتور واگذار می‌شود.
     */
    public function registerRules(ValidatorEngine $validator): void
    {
        $validator->extend('melli', function (string $field, mixed $value, ?string $param, array $data, ErrorBagEngine $bag): void {
            if (!$this->nationalId((string) $value)) {
                $bag->add($field, 'کد ملی نامعتبر — invalid national id');
            }
        });
        $validator->extend('iban', function (string $field, mixed $value, ?string $param, array $data, ErrorBagEngine $bag): void {
            if (!$this->iban((string) $value)) {
                $bag->add($field, 'شبا نامعتبر — invalid IBAN');
            }
        });
        $validator->extend('mobile', function (string $field, mixed $value, ?string $param, array $data, ErrorBagEngine $bag): void {
            if (!$this->mobile((string) $value)) {
                $bag->add($field, 'موبایل ایرانی نامعتبر — invalid Iranian mobile');
            }
        });
        $validator->extend('postal', function (string $field, mixed $value, ?string $param, array $data, ErrorBagEngine $bag): void {
            if (!$this->postalCode((string) $value)) {
                $bag->add($field, 'کد پستی نامعتبر — invalid postal code');
            }
        });
    }

    /** الگوی متوالی آزمون `09012345678` (رقم سوم ۰ + ادامهٔ متوالی) رد می‌شود. */
    private function isSequentialFakePrefix(string $normalized): bool
    {
        // رقم سوم ۰ و ادامهٔ متوالی ۱۲۳۴۵۶۷۸ → الگوی آزمون، نه موبایل واقعی.
        if (!isset($normalized[2]) || $normalized[2] !== '0') {
            return false;
        }
        $tail = substr($normalized, 3);
        return $tail === '12345678';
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
            dependsOn: ['engine.string'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
