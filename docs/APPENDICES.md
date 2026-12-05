# پیوست‌ها — بازتاب بخش ۲۰

این سند بازتاب بخش `20-پیوست‌ها` مستندات Tavaan است: چک‌لیست‌ها، اصول غیرقابل مذاکره، و نگاشت نقشهٔ راه. مرجع کامل در [Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs).

## ۱. اصول غیرقابل مذاکره

| # | اصل | تحقق در دمو |
|---|---|---|
| ۱ | فارسی‌محوری (PersianFirst) | پیام دوزبانه، اعتبارسنجی بومی، RTL |
| ۲ | بدون وابستگی خارجی | بارگذار بومی، `composer.json` بدون پکیج |
| ۳ | موتورمحوری | هر قابلیت یک موتور با مانیفست |
| ۴ | تصمیم‌صفر | پیاده‌سازی طبق مستندات + ADR |
| ۵ | ممیزی‌پذیری | مانیفست رسمی + شناسهٔ DOC + تست |
| ۶ | اتمیک بودن | تغییر ≤۲۰۰ خط + یک تست سبز |

## ۲. چک‌لیست بستن گام

- [ ] همهٔ معیارهای DoD سبز.
- [ ] تست‌ها سبز (`php bin/test.php` خروج ۰).
- [ ] دروازهٔ CI پاک (`php bin/tavaan.php gate`: static=۰, deprecation=۰).
- [ ] مانیفست هر موتور اعتبارسنجی‌شده.
- [ ] ADRهای مربوطه ثبت.
- [ ] کاتالوگ و نقشهٔ راه به‌روز.
- [ ] گزارش گام با شواهد سبز.

## ۳. چک‌لیست موتور جدید

- [ ] `final class XEngine extends AbstractEngine` با `declare(strict_types=1)`.
- [ ] `manifest()` مقدار `Manifest` برمی‌گرداند.
- [ ] فایل مانیفست `manifests/engine-N-slug.json` با `number` و `id`.
- [ ] شناسهٔ DOC (`DOC-ENG-NNN`) از طریق `docId()`.
- [ ] تست بومی در `tests/`.
- [ ] ثبت در `StackFactory.php` (با گارد `class_exists`).
- [ ] ثبت تست در `bin/test.php`.
- [ ] دروازهٔ StaticAnalyzer/Deprecation پاک برای فایل جدید.

## ۴. نگاشت نقشهٔ راه

| گام | موتورها | وضعیت |
|---|---|---|
| ۱ بنیان | ErrorHandler، Autoloader، Container، Manifest، Version | ✅ |
| ۲ هسته | ۵ هسته + ۷ utility | ✅ |
| ۳ IO | ۱۲ IO + Request/Response | ✅ |
| ۴ ماندگاری/ORM | ۸ + ۱۲ | ✅ |
| ۵ امنیت | ۱۴ + RoleLevel | ✅ |
| ۶ رصدپذیری | Logger/Metrics/Tracer/AuditTrail | ✅ |
| ۷ نمایش | ۱۵ | ✅ |
| ۸ کش/صف/رویداد | ۱۳ | ✅ |
| ۹ فارسی‌محور | ۸ (۷۷–۸۴) | ✅ |
| ۱۰ هماهنگی | ۵ Coordinator + Server/CLI/Webhook | ✅ |
| ۱۱ تست/کیفیت | ۱۳ | ✅ |
| ۱۲ اکوسیستم | میزبان CLI/سرور، Store، Blog/Shop، تم، دروازهٔ CI | ✅ |

**کاتالوگ نهایی: ۱۲۴ موتور (DOC-ENG-001..124) + ۷ هماهنگ‌کننده + ۳ سرویس + ۶ قالب‌نوع.**
