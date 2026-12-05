<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem;

/**
 * قرارداد ماژول اکوسیستم Tavaan (Blog/Shop و ...).
 *
 * هر ماژول در Tavaan-Store ثبت می‌شود و چرخهٔ boot مستقل دارد.
 */
interface Module
{
    public function id(): string;

    public function name(): string;

    public function version(): string;

    public function boot(): void;

    public function isBooted(): bool;
}
