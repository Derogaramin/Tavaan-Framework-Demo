# ماتریس کاربردها — بازتاب بخش ۱۷

این سند بازتاب بخش `17-ماتریس-کاربردها` مستندات Tavaan است: نگاشت موتورها به کاربردهای دامنه. مرجع کامل در [Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs).

## چارچوب

هر کاربرد دامنه به مجموعه‌ای از موتورها نگاشت می‌شود. اولویت: P0 (هسته)، P1 (مهم)، P2 (تکمیلی).

## ماتریس کاربرد ← موتورها

| کاربرد دامنه | اولویت | موتورهای کلیدی | شناسهٔ DOC |
|---|---|---|---|
| وب‌اپ فارسی (وبلاگ/سایت) | P0 | Router ۴۱، View ۴۲، Theme ۴۳، Localization ۹۵، Translation ۹۶، PersianDate ۷۷ | DOC-ENG-041/042/043/095/096/077 |
| فروشگاه اینترنتی | P0 | EcommerceService، PersianPayment ۸۱، PersianValidation ۸۰، Cache ۶۲، Queue ۶۷ | DOC-SVC-02، DOC-ENG-081/080/062/067 |
| مدیریت محتوا (CMS) | P0 | CmsService، Router ۴۱، View ۴۲، MediaLibraryService، Upload ۱۲ | DOC-SVC-01/03، DOC-ENG-041/042/012 |
| سرویس پیامک ایرانی | P1 | PersianSms ۸۲ (کاوه‌نگار/فراپیامک)، Queue ۶۷ | DOC-ENG-082/067 |
| داشبورد مدیریت | P1 | Auth ۲۴، RBAC ۲۵، Audit ۳۰، Metrics ۳۴، Tracer ۳۵ | DOC-ENG-024/025/030/034/035 |
| API REST | P0 | Request ۳۸، Response ۳۹، Router ۴۱، Validator ۱۱۷، Webhook ۱۲۳ | DOC-ENG-038/039/041/117/123 |
| ماندگاری داده | P0 | Database ۱۴، QueryBuilder ۱۵، Migration ۱۶، Transaction ۱۷، ORM ۱۰۵–۱۱۶ | DOC-ENG-014/015/016/017/105… |
| صف کار و رویداد | P1 | Queue ۶۷، Worker ۶۸، EventBus ۷۱، EventStore ۷۳، Outbox ۷۰ | DOC-ENG-067/068/071/073/070 |
| استقرار و CI | P1 | Deployment ۱۲۴، StaticAnalyzer ۸۹، CodeStyle ۹۰، DeprecationGuard ۹۱ | DOC-ENG-124/089/090/091 |

## دسته‌بندی کاربردها

- **پایه (P0):** وب‌اپ، API، فروشگاه، CMS، ماندگاری — بنیان هر محصول دیجیتال فارسی.
- **تکمیلی (P1):** پیامک، داشبورد، صف/رویداد، استقرار — پشتیبانی عملیات و مشاهده‌پذیری.
- **افزونه (P2):** دیباگ ۹۲، Profiler ۹۳، EventEmitter ۹۴ — توسعه و رفع‌خطا.

## کاربرد این ماتریس

برای ساخت یک محصول، موتورهای P0 آن کاربرد را در `StackFactory` فعال کنید؛ موتورهای P1 بر اساس نیاز. هر موتور با شناسهٔ DOC به مستندات ۱۹فایلی در Tavaan-Docs پیوند می‌خورد.
