<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * قرارداد هندلر ثبت — شیء مقدار تغییرناپذیر (موتور ۳۳).
 *
 * هر هندلر یک LogEntry را دریافت و به مقصد دلخواه (فایل/STDERR/STDOUT/syslog/
 * حافظه) می‌نویسد. هندلرها قابل‌تعویض‌اند و در زمان ساخت به LoggerEngine تزریق
 * می‌شوند تا چندین سینک هم‌زمان پشتیبانی شوند.
 */
interface LogHandlerContract
{
    /** نوشتن یک رکورد ثبت به سینک. */
    public function handle(LogEntry $entry): void;
}
