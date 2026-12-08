<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * نتیجهٔ استقرار — شیء مقدار تغییرناپذیر (موتور ۱۲۴).
 *
 * success، release، steps (فهرست قدم‌های اجراشده)، exceptionClass + exceptionCode
 * (بدون message — رداکت: پیام استثنا هرگز نشت نمی‌کند)، at، symlinkTarget (برای
 * بازرسی جابجایی اتمیک). کلید استقرار هرگز در این VO نیست.
 *
 * @param list<string> $steps
 */
final readonly class ReleaseResult
{
    public function __construct(
        public bool $success,
        public Release $release,
        public array $steps,
        public ?string $exceptionClass,
        public ?int $exceptionCode,
        public string $at,
        public ?string $symlinkTarget = null,
    ) {}

    public function failed(): bool
    {
        return !$this->success;
    }
}
