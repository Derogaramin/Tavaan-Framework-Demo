<?php

declare(strict_types=1);

namespace Tavaan\Contracts;

/**
 * قرارداد راه‌انداز نشست — Backend قابل‌تعویض برای موتور Session (۳۱).
 *
 * Cache پیش‌فرض است (موتور Session خود از CacheEngine استفاده می‌کند)؛
 * FileSessionDriver (۳۲) یک جایگزینِ فایلی است که همین قرارداد را پیاده می‌کند
 * تا caller بتواند backend را بدون تغییر رابط عوض کند.
 *
 * مرجع: tavaan/02-موتورها (Session ۳۱ + FileSessionDriver ۳۲) + 04-لایه‌ها.
 */
interface SessionDriverContract
{
    /** ذخیرهٔ بار نشست (write-through). @param array<string, mixed> $payload */
    public function save(array $payload): void;

    /** بارگذاری بار نشست با شناسه؛ غیبت = آرایهٔ خالی. @return array<string, mixed> */
    public function load(string $sessionId): array;

    /** فراموش‌کردن (حذف) بار نشست با شناسه. */
    public function forget(string $sessionId): void;

    /** آیا نشست با این شناسه موجود است؟ */
    public function exists(string $sessionId): bool;
}
