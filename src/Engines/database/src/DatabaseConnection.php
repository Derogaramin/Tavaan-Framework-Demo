<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

/**
 * قرارداد اتصال پایگاه‌داده — حداقل چیزی موتورهای ماندگاری به آن وابسته‌اند.
 *
 * `pdo()` اتصال اشتراکیِ برقرارشده را برمی‌گرداند (برای Transaction/Migration/...).
 * `createPdo()` یک اتصال تازه می‌سازد (برای ConnectionPool — چند اتصال به یک مسیر).
 * این جداسازی امکان تزریق DatabaseEngine یا یک منبع جعلی (تست) را فراهم می‌کند
 * بدون وابستگی به پیاده‌سازی конкрет.
 */
interface DatabaseConnection
{
    /** اتصال اشتراکیِ برقرارشده را برمی‌گرداند. */
    public function pdo(): \PDO;

    /** یک اتصال تازه با همان پیکربندی می‌سازد (برای استخر اتصال). */
    public function createPdo(): \PDO;
}
