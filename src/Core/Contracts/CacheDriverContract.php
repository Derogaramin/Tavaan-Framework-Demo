<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * قرارداد درایور کش — Backend قابل‌تعویض برای موتور Cache (۶۱).
 *
 * هر درایور ذخیره/بازیابی/حذف/شستشو را با TTL پیاده می‌کند.
 * موتور Cache زنجیرهٔ درایورها را می‌چیند و هنگام شکست درایور اول
 * به درایور بعدی fallback می‌کند (DoD گام ۸: چنددرایوره + fallback).
 *
 * مرجع: tavaan/02-موتورها (درایورهای کش ۶۳–۶۶) + 04-لایه‌ها.
 */
interface CacheDriverContract
{
    /** ذخیرهٔ مقدار با کلید و TTL ثانیه. */
    public function set(string $key, mixed $value, int $ttlSeconds = 300): void;

    /** بازیابی مقدار؛ هنگام غیبت null برمی‌گرداند (هم‌زمان با has بررسی شود). */
    public function get(string $key): mixed;

    /** آیا کلید موجود و منقضی‌نشده است؟ */
    public function has(string $key): bool;

    /** حذف کلید. */
    public function delete(string $key): void;

    /** خالی کردن کامل درایور. */
    public function flush(): void;
}
