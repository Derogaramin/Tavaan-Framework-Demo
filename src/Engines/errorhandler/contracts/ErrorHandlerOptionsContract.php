<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler;

/**
 * قرارداد گزینهٔ‌های موتور ErrorHandler (قرارداد اختصاصی درون جزء).
 * مرجع: ساختار جدید.md، بخش ۷.۲ (contracts/<Unit>OptionsContract.php).
 */
interface ErrorHandlerOptionsContract
{
    public function convertErrors(): bool;
}
