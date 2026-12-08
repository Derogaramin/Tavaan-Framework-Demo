<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * استقرار — شیء مقدار تغییرناپذیر (موتور ۱۲۴).
 *
 * یک نسخهٔ قابل‌استقرار: version، environment (هدف)، commitSha، createdAt،
 * status، plan (فهرست فرمان‌های آرایه‌ای قابل‌اجرا پیش از جابجایی سیم‌لینک).
 *
 * @param list<list<string>> $plan فرمان‌ها به‌فرم آرایه (بدون shell)
 */
final readonly class Release
{
    /**
     * @param list<list<string>> $plan
     */
    public function __construct(
        public string $version,
        public Environment $environment,
        public string $commitSha,
        public ?string $createdAt = null,
        public ?string $status = null,
        public array $plan = [],
    ) {}

    /** مسیر امن نسخه (version نرمال‌شده برای استفاده در مسیر). */
    public function dirName(): string
    {
        return 'releases/' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $this->version);
    }
}
