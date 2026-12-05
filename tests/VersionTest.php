<?php

declare(strict_types=1);

use Tavaan\Tests\TestRunner;

/**
 * تست version.json — DoD گام ۱، معیار ۴:
 * «version.json و استراتژی نسخه‌گذاری ثبت شده».
 */

return static function (TestRunner $t): void {
    $path = dirname(__DIR__) . '/version.json';

    // ۱) فایل وجود دارد و JSON معتبر است
    $t->run('version.json موجود و JSON معتبر است', function () use ($t, $path): void {
        $t->assertTrue(is_file($path), 'فایل version.json یافت نشد');
        $raw = file_get_contents($path);
        $t->assertTrue($raw !== false && trim($raw) !== '', 'version.json خالی است');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $t->assertTrue(is_array($data), 'version.json باید شیء JSON باشد');
    });

    // ۲) نسخه با SemVer سازگار است
    $t->run('نسخه با قاعدهٔ SemVer سازگار است', function () use ($t, $path): void {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $t->assertSame('semver', $data['strategy'] ?? '', 'استراتژی باید semver باشد');
        $t->assertTrue(
            preg_match('/^\d+\.\d+\.\d+$/', (string) ($data['version'] ?? '')) === 1,
            'نسخه باید در قالب major.minor.patch باشد',
        );
    });

    // ۳) وضعیت نقشهٔ راه: گام‌های ۱ تا ۱۲ تکمیل، گام جاری ۱۲ (Ecosystem — کامل)
    $t->run('وضعیت نقشهٔ راه در version.json ثبت شده است', function () use ($t, $path): void {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $t->assertSame(12, $data['roadmap']['total_steps'] ?? 0, 'نقشهٔ راه باید ۱۲ گام باشد');
        $t->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], $data['roadmap']['completed_steps'] ?? [], 'گام‌های ۱ تا ۱۲ باید تکمیل‌شده ثبت شده باشند');
        $t->assertSame(12, $data['roadmap']['current_step'] ?? 0, 'گام جاری باید ۱۲ (Ecosystem — کامل) باشد');
        $t->assertSame(166, $data['roadmap']['total_atomic_steps'] ?? 0, 'مجموع قدم‌های اتمیک باید ۱۶۶ باشد');
    });

    // ۴) ارجاع ADR-001 و ADR-002 (DoD معیار ۵)
    $t->run('ارجاع ADR-001 و ADR-002 در version.json ثبت شده است', function () use ($t, $path): void {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $t->assertTrue(in_array('ADR-001', $data['adrs'] ?? [], true), 'ADR-001 ثبت نشده');
        $t->assertTrue(in_array('ADR-002', $data['adrs'] ?? [], true), 'ADR-002 ثبت نشده');
    });

    // ۵) سازگاری PHP 8.4 (ADR-023)
    $t->run('الگوریتم PHP 8.4 در version.json ثبت شده است', function () use ($t, $path): void {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $t->assertTrue(str_contains((string) ($data['php'] ?? ''), '8.4'), 'الگوریتم PHP باید 8.4 باشد');
    });
};
