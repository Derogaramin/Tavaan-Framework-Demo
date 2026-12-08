<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

/**
 * نقض قاعدهٔ تحلیل ایستا — شیء مقدار تغییرناپذیر (موتور ۸۹).
 *
 * یک نقض: rule (شناسهٔ قاعده)، severity (critical/high/medium/low)، line،
 * message (دوزبانه). برای گزارش ساختاریافته به‌جای رشتهٔ خام.
 */
final readonly class Violation
{
    public const CRITICAL = 'critical';
    public const HIGH = 'high';
    public const MEDIUM = 'medium';
    public const LOW = 'low';

    public function __construct(
        public string $rule,
        public string $severity,
        public int $line,
        public string $message,
    ) {}
}
