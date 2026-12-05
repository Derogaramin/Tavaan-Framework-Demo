<?php

declare(strict_types=1);

namespace Tavaan\Manifest;

/**
 * رجیستر شناسهٔ DOC — نگاشت یکتای DOC-XXX-NNN برای هر جزء.
 *
 * مستندات Tavaan شناسهٔ DOC-XXX-XXX را برای هر نمونه (موتور/سرویس/قالب‌نوع) الزامی کرده است.
 * این رجیستر عدد مانیفست را از فایل‌های `manifests/engine-*.json` می‌خواند و شناسهٔ DOC
 * با قالب‌های DOC-ENG-NNN (موتور)، DOC-SVC-NN (سرویس) و DOC-MOD/THM/PLG/KIT-NN می‌سازد.
 * این پلِ ردیابی، گسست میان id رسمی موتور (مثل engine.errorhandler) و شناسهٔ مستندات (DOC-ENG-001) را می‌بندد.
 */
final class DocId
{
    /** @var array<string,int>|null */
    private static ?array $engineMap = null;

    /** @return array<string,int> */
    private static function engineMap(): array
    {
        if (self::$engineMap === null) {
            self::$engineMap = [];
            $dir = dirname(__DIR__, 2) . '/manifests';
            foreach ((array) glob($dir . '/engine-*.json') as $file) {
                $data = json_decode((string) file_get_contents($file), true);
                if (is_array($data) && isset($data['id'], $data['number'])) {
                    self::$engineMap[(string) $data['id']] = (int) $data['number'];
                }
            }
        }

        return self::$engineMap;
    }

    public static function forEngineId(string $engineId): string
    {
        $n = self::engineMap()[$engineId] ?? 0;

        return self::forEngine($n);
    }

    public static function forEngine(int $number): string
    {
        return 'DOC-ENG-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }

    public static function forService(int $number): string
    {
        return 'DOC-SVC-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function forModule(int $number): string
    {
        return 'DOC-MOD-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function forTheme(int $number): string
    {
        return 'DOC-THM-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function forPlugin(int $number): string
    {
        return 'DOC-PLG-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function forKit(int $number): string
    {
        return 'DOC-KIT-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }
}
