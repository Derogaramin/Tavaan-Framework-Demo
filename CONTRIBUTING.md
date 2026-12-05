# مشارکت در Tavaan

این سند بازتاب بخش `19-حاکمیت-و-مشارکت` مستندات Tavaan در مخزن کد است. فرایند کامل CLA و PR در مخزن [Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs) زندگی می‌کند.

## مدل حاکمیت

Tavaan از مدل **حاکمیت معمار-محور** پیروی می‌کند:

- **بنیان‌گذار/معمار ارشد** (Amin Derogar — Derogaramin): نگهبان قراردادها، ADRها و نقشهٔ راه. تأیید نهایی تغییرات بنیادین.
- **پیاده‌سازها:** پیاده‌سازی اتمیک موتورها بر اساس قرارداد و مانیفست رسمی.
- **testerها:** تست یکپارچه و گزارش سبز.
- **منتقد:** بازبینی شواهد سبز پیش از بستن هر گام.

## اصول غیرقابل مذاکره

1. **هر تغییر اتمیک ≤ ۲۰۰ خط** با یک هدف و یک تست سبز.
2. **بدون وابستگی خارجی** — هیچ پکیجی از Composer/Packagist به `require` اضافه نمی‌شود (فقط `php` و `ext-*` هسته).
3. **فارسی‌محور** — پیام خطا دوزبانه (فارسی اول)، اعتبارسنجی بومی پیش‌فرض.
4. **بدون `eval`/`exit`/`var_dump`/`unserialize`** در کتابخانه (دروازهٔ Static Analyzer).
5. **هر موتور با مانیفست رسمی** و شناسهٔ DOC (`DOC-ENG-NNN`).

## فرایند PR

۱. شاخهٔ جدید از `main`: `feat(<step>-<x>): <توضیح>` یا `fix(<scope>): <توضیح>`.
۲. پیاده‌سازی اتمیک + تست سبز (`php bin/test.php` باید خروج ۰ بدهد).
۳. دروازهٔ CI بومی سبز: `php bin/tavaan.php gate` (StaticAnalyzer=۰، Deprecation=۰).
۴. مانیفست جدید اعتبارسنجی‌شده (`Check::validate`).
۵. ADR در صورت تغییر قرارداد/رفتار بنیادین.
۶. PR با توضیح هدف، شواهد سبز و پیوند به گام نقشهٔ راه.

## کنوانسیون کد

- `declare(strict_types=1)` و `final class XEngine extends AbstractEngine`.
- استثناها فقط از `TavaanException::raise(message, context, previous)`.
- تست بومی با `TestRunner::run/assertSame/assertTrue/expectException`.
- ثبت موتور در `tests/StackFactory.php` و تست در `bin/test.php`.

## CLA

مشارکت‌کنندگان موافقت می‌کنند که مشارکت‌شان تحت مجوز MIT (کد) منتشر شود (مستندات جدا تحت CC BY-SA 4.0). جزئیات CLA در مخزن مستندات.
