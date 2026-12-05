# پیشرفت نشست — گسترش اجزای ششگانه، مسیریابی و ویوها

> سند یکپارچه‌سازی مستندات و کدها (فاز ۴ نقشه‌راه نشست).
> مالک مخزن: Derogaramin. تاریخ: ۱۴۰۴/۰۹/۱۴.

---

## ۱. خلاصهٔ اجرایی

این نشست، شش نوع جزء Tavaan (Module، Plugin، Service، Theme، Kit، Engine) را مهاجرت،
بسط و به‌هم متصل کرد و یک لایهٔ مسیریابی + ویوی قابل‌اجرا روی آن ساخت. دروازهٔ تست از
۲۲۷/۲۲۷ به **۲۴۵/۲۴۵ سبز (۱۲۶۶ سنجش)** و واحدهای مهاجرت‌شده از ۹ به **۱۳** رسید.

| فاز | عنوان | وضعیت |
| --- | --- | --- |
| ۱ | مهاجرت و بسط اجزای ششگانه | ✓ |
| ۲ | سیستم مسیریابی + مسیرهای اولیه | ✓ |
| ۳ | ویوها و رابط گرافیکی اجزای ششگانه | ✓ |
| ۴ | یکپارچه‌سازی مستندات و کدها | ✓ |
| ۵ | اجرا، تست و خطایابی با ابزار PHP_DEV_ENV_SETUP.md | ✓ |
| ۶ | بازنویسی کامیت‌ها با هویت Derogaramin | ✓ |

---

## ۲. فاز ۱ — مهاجرت و بسط

### مهاجرت موتورها (الگوی مکانیکی با اسکریپت)

`scripts/migrate_engine.php` الگوی تک‌فایلی → چندفایلی را خودکار می‌کند:
انتقال کلاس با تغییر namespace به `Tavaan\Engines\<Unit>`، ساخت
`src/{Engine,Factory,Profile}` + `contracts/exceptions/config/tests/docs/init/engine.json`،
find-replace خودکار FQCN، و گزارش ارجاعات bare.

موتورهای مهاجرت‌شده در این نشست: `JsonEngine`، `NumberEngine`، `DateEngine`، `XmlEngine`
(پیش‌تر: `clock`، `math`). هرکامل: `okUnits` ۹→۱۳.

### بسط ماژول وبلاگ

`BlogUseCase::delete` + `updateTitle`، و در سطح ماژول `Blog::deletePost`/`updatePostTitle`
+ قرارداد + آزمون.

---

## ۳. فاز ۲ — سیستم مسیریابی

`RouteRegistrar` (در افزونهٔ `router-attribute-scanner`) پل میان `RouterEngine` موجود
و کشف اعلانی است:

```php
$reg = $plugin->registrar();
$reg->registerDefaults();   // GET /, /posts, /posts/{slug}, /about, /admin
$reg->registerFromAttributes([Controller::class]);  // از #[Route]
$match = $reg->router()->match('GET', '/posts/hello');
// => ['name' => 'posts.show', 'params' => ['slug' => 'hello']]
```

---

## ۴. فاز ۳ — ویوها و رابط گرافیکی

`ViewRenderer` قالب‌های `.phtml` را در چیدمان تم official می‌بافد (`renderPage` سند HTML
کامل RTL/واکنش‌گرا). پنج قالب: `home`، `posts`، `post`، `about`، `admin`.

کنترلر فرانت `public/app.php` مسیرها را به ویوها نگاشت می‌کند (CLI + وب):

```
php public/app.php /        → صفحهٔ خانه
php public/app.php /posts   → فهرست نوشته‌ها
php public/app.php /admin   → پنل اجزای ششگانه (وضعیت ۶ نوع جزء)
```

پنل admin، رابط گرافیکی اجزای ششگانه است: جدولی از هر نوع جزء با وضعیت/توانمندی آن
(تعداد نوشته‌ها، تعداد مسیرها، درایورهای پرداخت، نواحی تم، ورودی‌های cms، موتورهای مهاجرت‌شده).

---

## ۵. اجرا و تست

```bash
php bin/test.php          # ۲۴۵/۲۴۵ سبز
php bin/gate.php          # ۱۳ واحد مهاجرت‌شده، ۰ نقص
php public/app.php /admin # خروجی HTML پنل اجزا
```

---

## ۶. وضعیت نهایی

- **فاز ۵ ✓:** اجرای ابزارهای `PHP_DEV_ENV_SETUP.md` (PHP 8.4، سرور HTTP توسعه، lint)
  و رفع ۶ خطای نحوی latent (۱ خطای `*/` در docblock + ۵ خطای `use ()` خالی در init.php).
  اسکریپت `scripts/lint.sh` برای اجرای مجدد lint. سرور `php -S` روی `/app.php/admin` → HTTP 200.
- **فاز ۶ ✓:** بازنویسی تمام ۶۵ کامیت با هویت `Derogaramin <198945388+Derogaramin@users.noreply.github.com>`
  (filter-branch) و فورس‌پوش. محتوای کامیت‌ها دست‌نخورده؛ تست ۲۴۵/۲۴۵ سبز.
- مهاجرت ۱۱۶ موتور باقی‌مانده با اسکریپت `scripts/migrate_engine.php` (مکانیکی، قابل‌تکرار).
