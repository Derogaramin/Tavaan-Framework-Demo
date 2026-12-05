# theme.official — تم رسمی Tavaan

تم official (Kind=theme) چیدمان و دارایی‌های پیش‌فرض رابط کاربری Tavaan را
ارائه می‌دهد. پشتیبانی RTL و locale فارسی به‌صورت پیش‌فرض فعال است.

## نواحی (regions)

چهار ناحیهٔ قابل‌قرارگیری بلوک: `header`، `main`، `sidebar`، `footer`.
بلوک‌های کیت CMS می‌توانند در هر ناحیه قرار گیرند (`Block::isPlacedIn`).

## دارایی‌ها

- CSS: `css/official.css`
- JS: `js/official.js`

## پیکربندی

`config/defaults.php` شامل `default_layout`، `regions`، `assets`، پرچم `rtl`
و `locale` است.

## نقشهٔ توسعه

پیاده‌سازی موتور رندر تم با `ViewEngine` و قالب‌های هر ناحیه (در CONTENT-ROADMAP.md).
