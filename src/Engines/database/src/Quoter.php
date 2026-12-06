<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;

/**
 * متمرکزکنندهٔ نقل‌قول شناسه‌ها — ریشهٔ رفع SQLi شناسه/اپراتور (گروه ۴).
 *
 * تنها نقطهٔ اعتبارسنجی و نقل‌قول شناسه‌ها در کل گروه ماندگاری:
 * هر شناسه (نام جدول/ستون) پیش از درج در SQL از اینجا عبور می‌کند.
 * الگوی مجاز: ^[a-zA-Z_][a-zA-Z0-9_]*$ — هر انحراف → DatabaseEngineException
 * با nameHash (sha256) به‌جای نام خام (نشت‌ناپذیر).
 *
 * SQLite: شناسه با "..." محاصره و " داخل آن دوبرابر می‌شود.
 * این کلاس حالت ندارد و اتصال/live PDO لازم ندارد (سازندهٔ خالص SQL-string).
 */
final class Quoter
{
    private const IDENTIFIER_PATTERN = '/^[a-zA-Z_][a-zA-Z0-9_]*$/';

    /**
     * اعتبارسنجی و نقل‌قول یک شناسهٔ امن.
     *
     * @throws DatabaseEngineException اگر نام با الگو نخواند
     */
    public static function quote(string $name): string
    {
        if ($name === '' || preg_match(self::IDENTIFIER_PATTERN, $name) !== 1) {
            DatabaseEngineException::raise(
                'شناسه نامعتبر است — invalid identifier',
                ['nameHash' => hash('sha256', $name)],
            );
        }

        return '"' . str_replace('"', '""', $name) . '"';
    }

    /** آیا نام یک شناسهٔ معتبر است؟ (بدون پرتاب) */
    public static function isValid(string $name): bool
    {
        return $name !== '' && preg_match(self::IDENTIFIER_PATTERN, $name) === 1;
    }
}
