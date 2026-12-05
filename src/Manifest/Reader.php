<?php

declare(strict_types=1);

namespace Tavaan\Manifest;

use Tavaan\Exception\Manifest\NotFound as ManifestNotFound;
use Tavaan\Exception\Manifest\Schema as ManifestSchema;

/**
 * خوانندهٔ مرکزی مانیفست — تک نقطهٔ خواندن مانیفست‌ها با کش.
 *
 * قاعدهٔ سند: «ابزارهای بومی Tavaan باید مانیفست را فقط از طریق خوانندهٔ مرکزی
 * بخوانند تا کش‌شدگی و اعتبارسنجی یکتا بماند.»
 * مرجع: 001-errorhandler/17-machine-readable.md (نمونهٔ مصرف در ابزار بومی)
 */
final class Reader
{
    /** @var array<string, array<string, mixed>> کش مانیفست‌های بارگذاری‌شده */
    private static array $cache = [];

    /** @var array<string, array<string, mixed>> مانیفست‌های ثبت‌شدهٔ درون‌حافظه‌ای */
    private static array $registered = [];

    /** @var list<string> شناسه‌های دیده‌شده برای سنجش یکتایی id */
    private static array $knownIds = [];

    /**
     * بارگذاری مانیفست با کش؛ اعتبارسنجی اجباری پیش از بازگشت.
     *
     * @return array<string, mixed>
     * @throws ManifestNotFound وقتی شناسه ثبت/موجود نیست
     * @throws ManifestSchema وقتی مانیفست نقض شما است
     */
    public static function load(string $id): array
    {
        if (isset(self::$cache[$id])) {
            return self::$cache[$id];
        }

        $manifest = self::$registered[$id] ?? null;
        if ($manifest === null) {
            ManifestNotFound::raise(
                'مانیفست یافت نشد — manifest not found: ' . $id,
                ['id' => $id],
            );
        }

        $errors = Check::validate($manifest);
        if ($errors !== []) {
            ManifestSchema::raise(
                'شمای مانیفست نقض شد — manifest schema violation: ' . implode(', ', $errors),
                ['id' => $id, 'errors' => $errors],
            );
        }

        if (in_array($id, self::$knownIds, true) && !isset(self::$cache[$id])) {
            // id باید یکتا باشد (MANIFEST_ID_INVALID — تکرار شناسه)
            ManifestSchema::raise(
                'شناسهٔ مانیفست تکراری است — duplicate manifest id: ' . $id,
                ['id' => $id],
            );
        }
        self::$knownIds[] = $id;

        self::$cache[$id] = $manifest;

        return $manifest;
    }

    /**
     * ثبت مانیفست درون‌حافظه‌ای (منبع: JSON مانیفست اجزا).
     *
     * @param array<string, mixed> $manifest
     */
    public static function register(array $manifest): void
    {
        $id = (string) ($manifest['id'] ?? '');
        self::$registered[$id] = $manifest;
    }

    /** تخلیهٔ کامل کش و ثبت‌ها (برای تست و بوت تازه). */
    public static function reset(): void
    {
        self::$cache = [];
        self::$registered = [];
        self::$knownIds = [];
    }

    /** @return list<string> شناسه‌های بارگذاری‌شده تاکنون */
    public static function loadedIds(): array
    {
        return array_keys(self::$cache);
    }
}
