<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

/**
 * پیکربندی تلهٔ بات — شیء مقدار تغییرناپذیر (موتور ۱۲۱).
 *
 * fieldName: نام فیلد مخفی تله (پیش‌فرض website_url_confirm). timeThresholdSeconds:
 * آستانهٔ زمانی ارسال سریع (زیر آن = بات). baitUserAgents: فهرست user-agentهای طعمه.
 */
final readonly class HoneypotConfig
{
    public const DEFAULT_FIELD = 'website_url_confirm';
    public const DEFAULT_TIME_THRESHOLD = 2.0;

    /**
     * @param string $fieldName             نام فیلد مخفی تله
     * @param float $timeThresholdSeconds   آستانهٔ زمان ارسال سریع (ثانیه)
     * @param list<string> $baitUserAgents  user-agentهای طعمه (مطابقت زیررشته‌ای)
     */
    public function __construct(
        public string $fieldName = self::DEFAULT_FIELD,
        public float $timeThresholdSeconds = self::DEFAULT_TIME_THRESHOLD,
        public array $baitUserAgents = [],
    ) {
        if ($this->fieldName === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'نام فیلد تله خالی است — fieldName must not be empty',
                [],
            );
        }
        if ($this->timeThresholdSeconds < 0) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'آستانهٔ زمان تله باید ≥۰ باشد — timeThresholdSeconds must be ≥0',
                ['timeThresholdSeconds' => $this->timeThresholdSeconds],
            );
        }
    }
}
