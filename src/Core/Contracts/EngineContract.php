<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * قرارداد موتور (Engine) — جزء اجرایی مستقل، تک‌وظیفه و قابل‌ممیزی.
 *
 * هر موتور مانیفست خود را ارائه می‌دهد و چرخهٔ عمر قطعی دارد.
 * مرجع: README بخش «نمونه قرارداد و کد» + Type0101LifecycleContract.
 */
interface EngineContract extends Type0101LifecycleContract
{
    /** مانیفست ماشین‌خوان موتور. */
    public function manifest(): Manifest;
}
