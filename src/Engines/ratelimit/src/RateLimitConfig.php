<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

/**
 * پیکربندی محدودیت نرخ — شیء مقدار تغییرناپذیر (موتور ۲۷).
 *
 * strategy: 'fixed' (پنجرهٔ ثابت، پیش‌فرض) یا 'sliding' (پنجرهٔ لغزان با
 * فهرست مهرهای زمانی). prefix: پیشوند کلید Cache (قابل‌پیکربندی).
 */
final readonly class RateLimitConfig
{
    public const STRATEGY_FIXED = 'fixed';
    public const STRATEGY_SLIDING = 'sliding';
    public const DEFAULT_PREFIX = 'rl:';

    /**
     * @param string $strategy 'fixed' یا 'sliding'
     * @param string $prefix   پیشوند کلید Cache
     */
    public function __construct(
        public string $strategy = self::STRATEGY_FIXED,
        public string $prefix = self::DEFAULT_PREFIX,
    ) {
        if (!in_array($this->strategy, [self::STRATEGY_FIXED, self::STRATEGY_SLIDING], true)) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'استراتژی محدودیت نرخ باید fixed|sliding باشد — invalid strategy: ' . $this->strategy,
                ['strategy' => $this->strategy],
            );
        }
        if ($this->prefix === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'پیشوند کلید محدودیت نرخ خالی است — prefix must not be empty',
                [],
            );
        }
    }
}
