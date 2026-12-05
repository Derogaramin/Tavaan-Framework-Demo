# kit.cms-kit — کیت مدیریت محتوای Tavaan

کیت CMS، بالاترین سطح بسته‌بندی اپلیکیشن در Tavaan است و توانمندی‌های
مدیریت محتوا (نوع‌محتوا، چرخهٔ انتشار، تاکسونومی، منو، بلوک) را در یک واحد
چندفایلی با قرارداد اختصاصی (`CmsKitContract`) ارائه می‌دهد.

## معماری سه‌لایه‌ای

کیت سه زیرسامانه را در خود جای می‌دهد که هرکدام مستقل و قابل‌جابه‌جایی‌اند:

| لایه | نقش | کلاس |
| --- | --- | --- |
| رجیستر نوع‌محتوا | تعریف و فهرست‌بندی انواع محتوای قابل‌مدیریت | `Registry\ContentTypeRegistry` |
| مخزن محتوا | ذخیره و پرس‌وجوی ورودی‌های محتوا | `Repository\ContentRepository` |
| انتشاردهنده | اعمال چرخهٔ وضعیت و زمان‌بندی انتشار | `Service\Publisher` |

در نسخهٔ تولید، پشت قرارداد مخزن، موتورهای ماندگاری (Database/Repository ORM)
قرار می‌گیرند؛ پیاده‌سازی پیش‌فرض درون‌حافظه‌ای برای demo و تست قطعی است.

## انواع محتوای پیش‌فرض

در `boot()` پنج نوع پایه ثبت می‌شوند (تعریف در `Content\ContentType`):

- **post** (نوشته): بدنه + خلاصه + تاکسونومی‌پذیر.
- **page** (برگه): بدنه، بدون تاکسونومی.
- **media** (رسانه): توضیح (خلاصه)، بدون بدنه.
- **block** (بلوک): بدنه، قابل‌استفادهٔ مجدد.
- **menu-item** (آیتم منو): گره درختی منو.

## چرخهٔ وضعیت انتشار

```
draft ──→ pending ──→ published ──→ archived
  ↑          │           │             │
  └──────────┴───────────┴─────────────┘  (بازگشت به draft)
```

انتقال‌های مجاز در `Content\ContentStatus::canTransitionTo` تعریف شده‌اند.
انتقال غیرمجاز با استثنای `CmsKitException` رد می‌شود.

## ارزش‌های محتوایی (Value Objectها)

`Content\ContentEntry` (ورودی)، `Content\TaxonomyTerm` (ترم تاکسونومی)،
`Content\MenuItem` (گره منو) و `Content\Block` (بلوک) همگی `readonly`‌اند و
تغییرات با متدهای `withX` نسخهٔ جدید برمی‌گردانند (immutability).

## مصرف

```php
use Tavaan\Kits\CmsKit\CmsKitFactory;

$kit = CmsKitFactory::create();
$kit->register();
$kit->boot();

$entry = $kit->createEntry('post', 'سلام دنیا', 'بدنهٔ نوشته...');
$published = $kit->publish($entry->id);

$drafts = $kit->repository()->findByStatus(
    \Tavaan\Kits\CmsKit\Content\ContentStatus::Draft
);
```

## نقاط توسعه

- ثبت نوع‌محتوای دلخواه: `$kit->contentTypeRegistry()->register(new ContentType(...))`.
- variantها: `CmsKitFactory::createVariant(CmsKitType::Headless)`.
- ساعت قابل‌تزریق برای تست قطعی: `new CmsKit(clock: fn () => 1000.0)`.
