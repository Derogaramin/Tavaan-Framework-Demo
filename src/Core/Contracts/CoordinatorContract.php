<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * قرارداد هماهنگ‌کننده (Coordinator) — هماهنگی اجزا در یک حوزهٔ مشخص.
 *
 * مرجع: tavaan/05-هماهنگ‌کننده‌ها (۷ هماهنگ‌کننده) + بخش 14-نقش‌ها.
 */
interface CoordinatorContract
{
    /** مانیفست ماشین‌خوان هماهنگ‌کننده. */
    public function manifest(): Manifest;

    /** اجرای چرخهٔ هماهنگی؛ بدون silent failure (هر خطا = TavaanException). */
    public function coordinate(): void;
}
