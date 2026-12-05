<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۸ — Persian Number: تبدیل ارقام فارسی↔انگلیسی و قالب货币.
 * phase 810، layer 0، group persian-first، profile shared+full، survival vital.
 */
final class PersianNumberEngine extends AbstractEngine
{
    private const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const EN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public function toPersian(string $text): string
    {
        return str_replace(self::EN, self::FA, $text);
    }

    public function toEnglish(string $text): string
    {
        return str_replace(self::FA, self::EN, $text);
    }

    /** قالب‌بندی مبلغ با جداکنندهٔ هزارگان و یکا (پیش‌فرض تومان). */
    public function currency(int $amount, string $unit = 'تومان'): string
    {
        return $this->toPersian(number_format($amount, 0, '.', ',')) . ' ' . $unit;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-number',
            version: '0.1.0',
            name: 'Persian Number',
            persianName: 'اعداد فارسی',
            contract: 'EngineContract',
            layer: 0,
            phase: 810,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
