<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۲۱ — Honeypot: تلهٔ بات چندسیگنالی (phase 375، security).
 *
 * تشخیص بات با ترکیب سه سیگنال: (۱) فیلد مخفی تله پر شده، (۲) ارسال سریع‌تر
 * از آستانهٔ زمان (انسان معمولاً >۲ ثانیه طول می‌کشد)، (۳) user-agent با فهرست
 * طعمه منطبق است. ورودی به‌صورت آرگومان دریافت می‌شود (نه وابستگی موتوری).
 *
 * رفتار guard: بات → استثنای PermissionDenied؛ غیربات → ['bot' => false].
 *
 * وابستگی: هیچ (input-as-arg — طراحی decoupled و قابل‌تست).
 */
final class HoneypotEngine extends AbstractEngine
{
    /** نام فیلد تلهٔ پیش‌فرض (سازگاری با API قدیمی). */
    public const FIELD = HoneypotConfig::DEFAULT_FIELD;

    public function __construct(
        private readonly HoneypotConfig $config = new HoneypotConfig(),
    ) {}

    /**
     * آیا درخواست بات است؟ ترکیب سه سیگنال.
     * @param array<string, mixed> $input
     * @param float|null $formRenderedAt مهر زمان رندر فرم (ثانیه‌های اعشاری)
     * @param string|null $userAgent    user-agent درخواست
     */
    public function isBot(array $input, ?float $formRenderedAt = null, ?string $userAgent = null): bool
    {
        if ($this->honeypotFilled($input)) {
            return true;
        }
        if ($formRenderedAt !== null && $this->submittedTooFast($formRenderedAt)) {
            return true;
        }
        if ($userAgent !== null && $this->userAgentMatchesBait($userAgent)) {
            return true;
        }

        return false;
    }

    /**
     * نگهبان: بات → PermissionDenied؛ غیربات → ['bot' => false].
     * @param array<string, mixed> $input
     * @return array{bot: bool}
     */
    public function guard(array $input, ?float $formRenderedAt = null, ?string $userAgent = null): array
    {
        if ($this->isBot($input, $formRenderedAt, $userAgent)) {
            \Tavaan\Exception\Access\PermissionDenied::raise(
                'درخواست بات تشخیص داده شد — bot detected by honeypot',
                ['fieldName' => $this->config->fieldName],
            );
        }

        return ['bot' => false];
    }

    /** فیلد مخفی تله برای فرم (خارج از دید کاربر واقعی). */
    public function field(): string
    {
        $name = $this->config->fieldName;

        return '<input type="text" name="' . $name . '" style="position:absolute;left:-9999px" aria-hidden="true" tabindex="-1" autocomplete="off">';
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.honeypot',
            version: '0.1.0',
            name: 'Honeypot',
            persianName: 'تلهٔ عسل',
            layer: 2,
            phase: 375,
            group: 'security',
            dependsOn: [],
        );
    }

    /** آیا فیلد تله پر شده؟ (بات‌ها فیلدهای مخفی را پر می‌کنند). @param array<string, mixed> $input */
    private function honeypotFilled(array $input): bool
    {
        $value = $input[$this->config->fieldName] ?? '';

        return is_string($value) && trim($value) !== '';
    }

    /** آیا ارسال سریع‌تر از آستانه بود؟ (زیر timeThreshold = بات). */
    private function submittedTooFast(float $formRenderedAt): bool
    {
        return (microtime(true) - $formRenderedAt) < $this->config->timeThresholdSeconds;
    }

    /** آیا user-agent با فهرست طعمه منطبق است؟ (مطابقت زیررشته‌ای، case-insensitive). */
    private function userAgentMatchesBait(string $userAgent): bool
    {
        $lower = strtolower($userAgent);
        foreach ($this->config->baitUserAgents as $bait) {
            if (is_string($bait) && str_contains($lower, strtolower($bait))) {
                return true;
            }
        }

        return false;
    }
}
