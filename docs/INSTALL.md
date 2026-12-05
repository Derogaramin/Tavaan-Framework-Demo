# راهنمای نصب Tavaan

Tavaan یک فریمورک PHP ۸.۴ فارسی‌محور، موتورمحور و **بدون هیچ وابستگی خارجی** است (بدون Composer، بدون vendor، بدون فریمورک بیرونی). نصب آن کپی کردن فایل‌ها و اجرای بارگذار خودکار بومی است.

## پیش‌نیازها

- **PHP ≥ ۸.۴** (با نوع‌داده‌های `readonly`، anonymous classes و `readonly class`).
- افزونهٔ **PDO** با درایور `pdo_sqlite` (برای موتور پایگاه داده و تست‌های ماندگاری؛ سایر درایورها اختیاری).
- افزونهٔ **mbstring** و **json** (هستهٔ PHP؛ معمولاً موجود).
- خط فرمان (CLI) برای اجرای دروازهٔ تست و میزبان CLI.

> بدون Composer: Tavaan بارگذار خودکار PSR-4 بومی خود را دارد (`src/Engines/Autoloader.php`) و هیچ پکیجی از Packagist نمی‌کشد.

## نصب

۱. مخزن را دریافت کنید:

```bash
git clone https://github.com/Derogaramin/Tavaan-Framework-Demo.git tavaan
cd tavaan
```

۲. نسخهٔ PHP را بررسی کنید:

```bash
php -v   # باید ≥ 8.4 باشد
```

۳. دروازهٔ تست را اجرا کنید — اگر خروج ۰ بود، نصب سالم است:

```bash
php bin/test.php
```

خروجی مورد انتظار: `مجموع: ۱۵۳ · سبز: ۱۵۳ · قرمز: ۰` و پیام «همهٔ دروازه‌ها سبز هستند».

## ساختار پروژه

```
tavaan/
├── bootstrap.php        # بارگذار خودکار بومی + هندلر خطای مرکزی
├── bin/
│   ├── test.php         # دروازهٔ تست بومی (۱۵۳ تست)
│   ├── tavaan.php       # میزبان CLI (version/engines/gate/help)
│   └── server.php       # میزبان سرور توسعه
├── src/                 # پیاده‌سازی مرجع موتورها (~۱۰۵ موتور + ۷ هماهنگ‌کننده)
│   ├── Contracts/       # قراردادها (Engine/Coordinator/Lifecycle/Manifest)
│   ├── Kernel/          # Boot، توپولوژی، بازگشت مهارشده
│   ├── Engines/         # موتورها بر گروه (kernel/io/persistence/orm/security/...)
│   ├── Coordination/    # هماهنگ‌کننده‌ها (معماری/سرویس/مانیفست/منابع/Runtime/RoleLevel/Event)
│   ├── Exception/       # استثناهای نوع‌دار (کد ۴-رقمی)
│   ├── Manifest/        # اعتبارسنج‌ساز مانیفست
│   └── Ecosystem/       # Tavaan-Store، ماژول‌های Blog/Shop، تم رسمی
├── manifests/           # ۱۲۳ مانیفست رسمی JSON (هر موتور)
├── tests/               # تست‌های بومی + StackFactory
├── version.json         # نسخه و نقشهٔ راه
└── docs/                # مستندات (نصب، استفاده، گزارش)
```

## نصب اختیاری با Composer (برای توزیع)

Tavaan به Composer نیاز ندارد، اما برای نصب از Packagist/Tavaan-Store می‌توانید از `composer.json` استفاده کنید:

```bash
composer require tavaan/framework
```

سپس بارگذار بومی Tavaan یا بارگذار Composer هر دو کار می‌کنند (PSR-4 `Tavaan\\` → `src/`).

## بررسی نصب

پس از نصب، سه دستور زیر باید همگی موفق شوند:

```bash
php bin/test.php            # دروازهٔ تست → خروج ۰
php bin/tavaan.php version  # خروجی: Tavaan 1.0.0 — فریمورک توان
php bin/tavaan.php gate     # static_analyzer=0 deprecation=0
```

اگر هر یک قرمز شد، [راهنمای استفاده](USAGE.md) و [گزارش پیاده‌سازی](REPORT.md) را ببینید.
