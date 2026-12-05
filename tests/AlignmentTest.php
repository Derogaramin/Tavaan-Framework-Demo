<?php

declare(strict_types=1);

use Tavaan\Ecosystem\Modules\BlogModule;
use Tavaan\Ecosystem\SampleKit;
use Tavaan\Ecosystem\SamplePlugin;
use Tavaan\Ecosystem\Themes\OfficialTheme;
use Tavaan\Engines\Utility\XmlEngine;
use Tavaan\Manifest\DocId;
use Tavaan\Services\CmsService;
use Tavaan\Services\EcommerceService;
use Tavaan\Services\MediaLibraryService;
use Tavaan\Services\Service;
use Tavaan\Tests\TestRunner;

/**
 * تست همسوسازی دمو با مستندات Tavaan-Docs.
 * پوشش: موتور XML (۶۱)، بازشمارهٔ Cache (۶۲)، شناسه‌های DOC،
 * ۳ سرویس، ۶ قالب‌نوع نمونه، و پوشش کامل کاتالوگ ۱..۱۲۴.
 */

return static function (TestRunner $t): void {
    $manifestsDir = dirname(__DIR__) . '/manifests';

    // ۱) موتور XML (۶۱) — پیاده‌سازی شده
    $t->run('موتور XML (۶۱) رمزگذاری/رمزگشایی/اعتبارسنجی را درست انجام می‌دهد', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $xml = $x->encode(['user' => ['name' => 'امیر', 'age' => 30]], 'root');
        $t->assertTrue(str_contains($xml, '<name>امیر</name>'));
        $t->assertSame(['user' => ['name' => 'امیر', 'age' => '30']], $x->decode($xml));
        $t->assertFalse($x->validate('<bad>'));
        $t->assertTrue($x->validate('<a/>'));
        $t->assertSame('DOC-ENG-061', $x->docId());
    });

    // ۲) بازشمارهٔ Cache (۶۱→۶۲) — رفع تصادم با XML
    $t->run('Cache به شمارهٔ ۶۲ بازشماره شده و تصادم با XML (۶۱) رفع شده است', function () use ($t, $manifestsDir): void {
        $t->assertFalse(is_file($manifestsDir . '/engine-61-cache.json'), 'مانیفست قدیمی engine-61-cache نباید وجود داشته باشد');
        $t->assertTrue(is_file($manifestsDir . '/engine-62-cache.json'), 'مانیفست engine-62-cache باید وجود داشته باشد');
        $t->assertTrue(is_file($manifestsDir . '/engine-61-xml.json'), 'مانیفست engine-61-xml باید وجود داشته باشد');
        $cacheManifest = json_decode((string) file_get_contents($manifestsDir . '/engine-62-cache.json'), true);
        $t->assertSame(62, $cacheManifest['number']);
        $t->assertSame('DOC-ENG-062', DocId::forEngineId('engine.cache'));
        $t->assertSame('DOC-ENG-061', DocId::forEngineId('engine.xml'));
    });

    // ۳) شناسه‌های DOC — پلِ ردیابی
    $t->run('رجیستر DOC شناسهٔ مستندات را برای موتورها می‌سازد', function () use ($t): void {
        $t->assertSame('DOC-ENG-001', DocId::forEngineId('engine.errorhandler'));
        $t->assertSame('DOC-ENG-077', DocId::forEngineId('engine.persian-date'));
        $t->assertSame('DOC-ENG-124', DocId::forEngineId('engine.deployment'));
        $t->assertSame('DOC-ENG-000', DocId::forEngineId('engine.nonexistent'));
        $t->assertSame('DOC-SVC-01', DocId::forService(1));
        $t->assertSame('DOC-MOD-01', DocId::forModule(1));
        $t->assertSame('DOC-THM-01', DocId::forTheme(1));
        $t->assertSame('DOC-PLG-01', DocId::forPlugin(1));
        $t->assertSame('DOC-KIT-01', DocId::forKit(1));
    });

    // ۴) ۳ سرویس اکوسیستم (CMS / E-Commerce / Media Library)
    $t->run('هر ۳ سرویس مستندات پیاده و بوت می‌شوند', function () use ($t): void {
        $services = [new CmsService(), new EcommerceService(), new MediaLibraryService()];
        foreach ($services as $svc) {
            $t->assertInstanceOf(Service::class, $svc);
            $svc->boot();
            $t->assertTrue($svc->isBooted());
        }
        $t->assertSame('DOC-SVC-01', $services[0]->docId());
        $t->assertSame('DOC-SVC-02', $services[1]->docId());
        $t->assertSame('DOC-SVC-03', $services[2]->docId());
        $t->assertSame('cms.content.published', $services[0]->publishContent(1, 'پست') ['type']);
        $t->assertSame('ecommerce.order.placed', $services[1]->placeOrder(2, 100000) ['type']);
        $t->assertSame('media.asset.uploaded', $services[2]->uploadAsset(3, 'image/png') ['type']);
    });

    // ۵) ۶ قالب‌نوع همگی نمونه دارند
    $t->run('همهٔ ۶ قالب‌نوع (Engine/Module/Plugin/Service/Theme/Kit) نمونهٔ پیاده‌شده دارند', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $t->assertSame('DOC-ENG-061', $x->docId()); // Engine
        $mod = new BlogModule();
        $mod->boot();
        $t->assertTrue($mod->isBooted()); // Module
        $t->assertSame('DOC-PLG-01', (new SamplePlugin())->docId()); // Plugin
        $svc = new CmsService();
        $svc->boot();
        $t->assertTrue($svc->isBooted()); // Service
        $t->assertSame('tavaan-official', (new OfficialTheme())->name()); // Theme
        $kit = new SampleKit();
        $t->assertSame('DOC-KIT-01', $kit->docId()); // Kit
        $t->assertSame(4, count($kit->components()));
    });

    // ۶) پوشش کامل کاتالوگ ۱..۱۲۴ — هیچ موتوری مفقود یا مکرر نیست
    $t->run('کاتالوگ کامل: ۱۲۴ مانیفست دقیقاً شماره‌های ۱ تا ۱۲۴ را پوشش می‌دهند', function () use ($t, $manifestsDir): void {
        $nums = [];
        foreach (glob($manifestsDir . '/engine-*.json') as $f) {
            $d = json_decode((string) file_get_contents($f), true);
            $nums[] = (int) ($d['number'] ?? 0);
        }
        sort($nums);
        $expected = range(1, 124);
        $t->assertSame(124, count($nums), 'باید دقیقاً ۱۲۴ مانیفست باشد');
        $t->assertSame($expected, $nums, 'شماره‌ها باید دقیقاً ۱ تا ۱۲۴ بدون مکرر و بدون مفقود باشند');
    });
};
