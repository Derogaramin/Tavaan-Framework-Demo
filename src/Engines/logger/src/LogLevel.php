<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * سطح‌های ثبت PSR-3 — شیء مقدار تغییرناپذیر (موتور ۳۳).
 *
 * هشت سطح RFC 5424 با وزن عددی (پایین‌تر = شدیدتر): emergency(0) → debug(7).
 * پیام در سطح L ثبت می‌شود iff weight(L) ≤ weight(minLevel).
 */
final readonly class LogLevel
{
    public const EMERGENCY = 'emergency';
    public const ALERT = 'alert';
    public const CRITICAL = 'critical';
    public const ERROR = 'error';
    public const WARNING = 'warning';
    public const NOTICE = 'notice';
    public const INFO = 'info';
    public const DEBUG = 'debug';

    /** @var array<string, int> سطح → وزن (پایین‌تر = شدیدتر) */
    public const WEIGHTS = [
        self::EMERGENCY => 0,
        self::ALERT => 1,
        self::CRITICAL => 2,
        self::ERROR => 3,
        self::WARNING => 4,
        self::NOTICE => 5,
        self::INFO => 6,
        self::DEBUG => 7,
    ];

    public static function isValid(string $level): bool
    {
        return isset(self::WEIGHTS[$level]);
    }

    /** وزن سطح؛ سطح نامعتبر → استثنا (بدون silent failure). */
    public static function weight(string $level): int
    {
        if (!isset(self::WEIGHTS[$level])) {
            Exceptions\LoggerEngineException::raise(
                'سطح ثبت نامعتبر — invalid log level: ' . $level,
                ['level' => $level],
            );
        }

        return self::WEIGHTS[$level];
    }
}
