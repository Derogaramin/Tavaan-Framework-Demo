<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * چرخهٔ عمر رسمی مشترک همهٔ اجزای Tavaan (موتور، ماژول، پلاگین، سرویس، تم، کیت).
 *
 * ترتیب قطعی: register → boot → عملیات → shutdown.
 * مرجع: tavaan/01-اجزای-ششگانه (هر قالب، فایل 07-contracts.md)
 */
interface LifecycleContract
{
    public const STATE_NEW        = 'new';
    public const STATE_REGISTERED = 'registered';
    public const STATE_BOOTED     = 'booted';
    public const STATE_SHUTDOWN   = 'shutdown';

    /** انتقال به Registered؛ ایدیومپتنت؛ فقط یک‌بار اثرگذار. */
    public function register(): void;

    /** انتقال از Registered به Booted؛ منابع دائمی آماده می‌شوند. */
    public function boot(): void;

    /** انتقال از Booted به Shutdown؛ منابع آزاد می‌شوند. */
    public function shutdown(): void;

    /** وضعیت فعلی چرخهٔ عمر را برمی‌گرداند. */
    public function state(): string;
}
