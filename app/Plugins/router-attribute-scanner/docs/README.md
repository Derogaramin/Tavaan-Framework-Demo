# plugin.router-attribute-scanner — افزونهٔ پویش attribute مسیر

این افزونه (Kind=plugin) کلاس‌های PHP را برای ویژگی `#[Route]` پویش می‌کند و
جدول مسیریابی را برای موتور `RouterEngine` می‌سازد. هدف، اعلام مسیرها به‌صورت
اعلانی (declarative) کنار کنترلر به‌جای ثبت دستی است.

## رفتار

- پویش دایرکتوری‌های `scan_dirs` (پیش‌فرض: `app/Modules`، `app/Plugins`،
  `app/Controllers`).
- استخراج متدهای HTTP (GET/POST/PUT/PATCH/DELETE) و مسیر از attribute.
- کش نتایج با کلید `router.attributes` (قابل‌غیرفعال‌سازی).
- نادیده‌گرفتن `vendor/`، `tests/`، `storage/`.

## پیکربندی

`config/defaults.php` شامل `scan_dirs`، `attribute_class`، متدها، کش و
الگوی exclude است.

## نقشهٔ توسعه

پیاده‌سازی پویش واقعی با `ReflectionAttribute` و تغذیه مستقیم
`RouterEngine::addRoute` (در CONTENT-ROADMAP.md).
