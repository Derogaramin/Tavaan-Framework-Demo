# راهنمای استفادهٔ Tavaan

Tavaan بر اساس **موتورها** (Engines) ساخته شده است: هر قابلیت یک موتور مستقل با مانیفست، چرخهٔ حیات (register→boot→shutdown) و قرارداد است. پشتهٔ کامل با `Boot` به‌صورت توپولوژیک (بر اساس `depends_on`) بالا می‌آید.

## ۱) اجرای دروازهٔ تست

```bash
php bin/test.php
```

۱۵۳ تست بومی (بدون PHPUnit) در ۱۵ گروه اجرا می‌شود. خروج ۰ = سبز. سنجش‌ها ~۹۵۷ است.

## ۲) میزبان CLI

```bash
php bin/tavaan.php version   # نسخهٔ چارچوب
php bin/tavaan.php engines   # شمارش موتورهای فعال در پشتهٔ کامل
php bin/tavaan.php gate      # دروازهٔ CI بومی (تحلیل ایستا + منسوخی روی src/)
php bin/tavaan.php help
```

## ۳) میزبان سرور توسعه

```bash
php bin/server.php 8080 public/
# خروجی: دستور php -S 127.0.0.1:8080 -t ...
```

## ۴) بوت برنامه

```php
<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/tests/StackFactory.php'; // یا ساخت پشتهٔ دلخواه

use Tavaan\Kernel\Boot;

$stack = tavaanTestStack(); // پشتهٔ کامل مرجع (~۱۱۲ مؤلفه)
$boot = new Boot($stack);
$boot->boot();

if ($boot->isHealthy()) {
    // دسترسی به موتورها
    $cache = $stack['engine.cache.memory'] ?? null;
    $date  = $stack['engine.persian-date'] ?? null;
    // ...
}

$boot->shutdown();
```

`Boot` به‌صورت خودکار: اعتبارسنجی مانیفست → تشخیص چرخه → مرتب‌سازی توپولوژیک → register→boot برای هر موتور → اجرای هماهنگ‌کننده‌ها پس از بوت کامل → خاموشی معکوس با بازگشت مهارشده.

## ۵) موتورهای فارسی‌محور

```php
use Tavaan\Engines\Persian\PersianDateEngine;
use Tavaan\Engines\Persian\PersianValidationEngine;
use Tavaan\Engines\Persian\PersianPaymentEngine;

$d = new PersianDateEngine();
[$jy, $jm, $jd] = $d->gregorianToJalali(2025, 3, 21); // [1404, 1, 1]
$d->isLeap(1403); // true

$v = new PersianValidationEngine();
$v->nationalId('1234567890'); // کدملی با چک‌سام
$v->iban('IR...');            // شبا با mod 97
$v->mobile('09123456789');

$p = new PersianPaymentEngine();
$res = $p->request(100000, 'https://app/cb', 'zarinpal'); // درایور زرین‌پال/سامان
$p->verify($res['transaction_id'], 'zarinpal');
```

## ۶) ماژول‌های اکوسیستم (Tavaan-Store)

```php
use Tavaan\Ecosystem\Store;
use Tavaan\Ecosystem\Modules\BlogModule;
use Tavaan\Ecosystem\Modules\ShopModule;

$store = new Store();
$store->register(new BlogModule());
$store->register(new ShopModule());
$store->bootAll();
$store->get('blog')->postPublished(1, 'سلام دنیا');
```

## ۷) دروازهٔ کیفیت بومی (CI)

```php
use Tavaan\Engines\Quality\StaticAnalyzerEngine;
use Tavaan\Engines\Quality\CodeStyleEngine;
use Tavaan\Engines\Quality\DeprecationGuardEngine;

$sa = new StaticAnalyzerEngine();
$sa->analyze('<?php eval($x);'); // ['eval forbidden']
$dg = new DeprecationGuardEngine();
$dg->scan('<?php mysql_connect(...);'); // ['mysql_connect (deprecated: use PDO)']
```

## پروفایل‌ها و حالت‌ها

- **shared** و **full**: پروفایل‌های استقرار. موتورهای `full`-only (مثل دیباگ/پروفایلر) فقط در full فعال‌اند.
- **حالت بقا (Survival)**: هماهنگ‌کنندهٔ Runtime فقط موتورهای `vital` را فعال می‌کند (`$rt->vitalEngines()`).
- **حالت توسعه**: متغیر محیطی `TAVAAN_DEV=1` و موتورهای گروه `debug`.

## قراردادها

هر موتور `EngineContract` (register/boot/shutdown/state/isHealthy/manifest) را پیاده می‌کند و مانیفست آن (id/layer/phase/group/profile/survival/dependsOn) در `manifests/` و با `Check::validate` اعتبارسنجی می‌شود. هماهنگ‌کننده‌ها `CoordinatorContract` (manifest/coordinate) را پیاده می‌کنند و در پایان بوت اجرا می‌شوند.

## مستندات بیشتر

- [نصب](INSTALL.md)
- [گزارش پیاده‌سازی و خطاها](REPORT.md)
- [کاتالوگ موتورها](../version.json) و `manifests/`
- مستندات اصلی: [Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs)
