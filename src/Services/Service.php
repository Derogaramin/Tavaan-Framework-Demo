<?php

declare(strict_types=1);

namespace Tavaan\Services;

use Tavaan\Manifest\DocId;

/**
 * قرارداد سرویس اکوسیستم Tavaan (قالب‌نوع Service — Type0104).
 *
 * سرویس‌ها اجزای سطح کاربرد هستند (مدیریت محتوا، تجارت الکترونیک، کتابخانهٔ رسانه)
 * و برخلاف موتورها، منطق تجاری دامنه را در سطح بالا پیاده می‌کنند.
 * هر سرویس شناسهٔ DOC-SVC-NN مستندات دارد.
 */
interface Service
{
    public function id(): string;

    public function name(): string;

    public function version(): string;

    public function boot(): void;

    public function isBooted(): bool;

    public function docId(): string;
}
