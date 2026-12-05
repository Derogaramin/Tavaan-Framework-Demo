# module.blog — ماژول وبلاگ Tavaan

ماژول blog، یک واحد اپلیکیشنی (Kind=module) است که موجودیت و مورداستفادهٔ
نوشته‌های وبلاگی را ارائه می‌دهد. در نسخهٔ کنونی، موجودیت `Domain\BlogEntity`
و مورداستفادهٔ `Application\BlogUseCase` برای ایجاد نوشته وجود دارد؛ در نسخهٔ
کامل، این ماژول به مخزن محتوای کیت CMS متصل می‌شود و چرخهٔ انتشار، صفحه‌بندی
و نظرات را از آن می‌گیرد.

## ساختار

| لایه | نقش | کلاس |
| --- | --- | --- |
| Domain | موجودیت نوشته (id، name) | `Domain\BlogEntity` |
| Application | مورداستفادهٔ ایجاد نوشته | `Application\BlogUseCase` |
| Enum | نوع‌های نوشته | `Enums\BlogType` |

## پیکربندی

`config/defaults.php` شامل وضعیت نوشته‌ها (`draft`/`published`/`archived`)،
طول خلاصه، صفحه‌بندی (۱۰ در هر برگه)، نظرات (با مدیریت و honeypot) و
تاکسونومی (category/tag) است.

## مصرف

```php
use Tavaan\Modules\Blog\Application\BlogUseCase;

$uc = new BlogUseCase();
$post = $uc->create(1, 'نوشتهٔ نخست');
```

## نقشهٔ توسعه

اتصال به `ContentRepository` کیت CMS، افزودن نظرات و صفحه‌بندی واقعی
(در CONTENT-ROADMAP.md).
