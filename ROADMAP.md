# نقشهٔ راه گام‌های باقی‌مانده — Tavaan-Framework-Demo

> سند مرجع: [Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs) · بخش `15-نقشه-راه-اتمیک` (۱۲ گام، ۱۶۶ قدم اتمیک).
> بنیان‌گذار: Amin Derogar (Derogaramin) · مقصد رسمی: [TavaanOfficial](https://github.com/TavaanOfficial).

## وضعیت فعلی (تصویر برداشت‌شده از `version.json` و `git log`)

| بند | مقدار |
|---|---|
| گام‌های تکمیل‌شده | ۱ تا ۷ (بنیان، هسته، IO، ماندگاری/ORM، امنیت، رصدپذیری، نمایش/اعتبارسنجی) |
| دروازهٔ تست | ۹۰/۹۰ سبز (۷۷۱ سنجش) — `php bin/test.php` |
| موتورهای پیاده‌شده | ~۶۷ موتور + ۸۱ مانیفست رسمی اعتبارسنجی‌شده |
| گام جاری | **۸ — Cache، Queue، Event** |
| PHP | ۸.۴ (باینری استاتیک در `bin/php`)، بدون Composer، اکستنشن‌های pdo_sqlite/apcu/redis/sockets/pcntl/posix موجود |

## اصل اتمیک (ADR-022)

هر تغییر ≤ ۲۰۰ خط diff یا ≤ یک روز کاری؛ هر قدم با تست سبز و کامیت مستقل بسته می‌شود. هیچ گامی‌بدون شواهد سبز و تأیید منتقد نبسته نمی‌شود.

---

## گام ۸ — Cache، Queue، Event (جاری)

**DoD:** (۱) موتورهای cache/queue/event سبز؛ (۲) کش چنددرایوره با fallback؛ (۳) صف و کارگر با retries؛ (۴) Event Bus با ترتیب و idempotency.

| قدم اتمیک | موتور | شماره | فاز | لایه | پروفایل | بقا | وابستگی |
|---|---|---|---|---|---|---|---|
| ۸a | CacheDriverContract + Memory Cache Driver + نمایهٔ Cache با fallback | ۶۱ (نمایه) / ۶۶ | ۲۴۰ / ۶۴۰ | ۱ | shared+full | حیاتی | engine.cache |
| ۸b | File Cache Driver | ۶۳ | ۶۱۰ | ۱ | shared+full | حیاتی | engine.cache, engine.file |
| ۸c | APCu Cache Driver | ۶۴ | ۶۲۰ | ۱ | shared+full | غیرحیاتی | engine.cache |
| ۸d | Redis Cache Driver | ۶۵ | ۶۳۰ | ۲ | فقط full | غیرحیاتی | engine.cache |
| ۸e | Queue + Worker (با retry/backoff) | ۶۷ / ۶۸ | ۶۵۰ / ۶۶۰ | ۲ / ۳ | shared+full / فقط full | حیاتی / غیرحیاتی | engine.database, engine.cache |
| ۸f | Scheduler + Outbox | ۶۹ / ۷۰ | ۶۷۰ / ۶۸۰ | ۲ | shared+full | غیرحیاتی | engine.queue |
| ۸g | Event Store + Event Bus (ترتیب + idempotency) + Dispatcher | ۷۳ / ۷۱ / ۷۲ | ۷۲۰ / ۷۰۰ / ۷۱۰ | ۲ | shared+full | حیاتی/حیاتی/حیاتی | engine.database, engine.queue |
| ۸h | Event Coordinator + بوت یکپارچه + بستن گام | ۴۷ | ۹۲۰ | ۳ | shared+full | حیاتی | engine.event-bus, engine.event-dispatcher |

**ریسک‌های گام:** از دست رفتن پیام در Event Bus (کنترل: Outbox + Event Store پایدار)؛ نشتی کش (TTL + سقف اندازه)؛ کارگر زامبی (مهلت اجرا + watchdog).

---

## گام ۹ — Persian-First (۱۰ قدم اتمیک)

موتورها: Persian Date(77)، Persian Number(78)، Persian String(79)، Persian Validation(80: کدملی/شبا/کارت/کدپستی)، Persian Payment(81: Zarinpal/Saman)، Persian SMS(82: Kavenegar/Farapayamak)، Persian Post(83)، Persian Address(84)، RTL در Theme، XML(61).
**DoD:** تقویم جلالی با کبیسه و تبدیل دقیق؛ اعتبارسنجی بومی؛ درایورهای ایرانی انتزاع‌پذیر (≥۲ پیاده‌سازی).

## گام ۱۰ — Orchestration (۱۴ قدم اتمیک)

موتورها: Architecture Coordinator(45)، Role-Level(46 ✓)، Event Coordinator(47 ✓ در گام ۸)، Service Coordinator(48)، Manifest Coordinator(49)، Resource Coordinator(50)، Runtime Coordinator(51)، Server Port(74)، Preload(75)، CLI(76)، Worker(68 ✓ در گام ۸)، Survival Mode، Dev Mode، Integration & Webhook(123).
**DoD:** هماهنگ‌کننده‌ها بدون منطق تجاری؛ Manifest Coordinator اعتبارسنجی کامل؛ Runtime Coordinator چرخهٔ boot.

## گام ۱۱ — Testing + Code Quality (۱۵ قدم اتمیک — بزرگ‌ترین گام)

موتورها: Assertion(86)، Mock(87)، Fixture(88)، Test Runner(85)، Static Analyzer(89)، Code Style(90)، Deprecation Guard(91)، Debug(92)، Profiler(93)، Event Emitter(94)، Domain Event(97)، Value Object(98)، دروازهٔ CI کامل، Deployment & CI/CD(124).
**DoD:** ابزارهای بومی جایگزین PHPUnit/PHPStan/PHP-CS-Fixer؛ Test Runner بدون وابستگی؛ Static Analyzer و Code Style در CI.
**هشدار سند:** «۱۵ قدم × ۲۰۰ خط» برای ۱۳ ابزار بومی واقعی >۳۰۰۰ خط است؛ این گام بزرگ‌ترین تلاش پیاده‌سازی است.

## گام ۱۲ — Ecosystem (۱۵ قدم اتمیک)

انتشار Tavaan-Contracts/Runtime/SDK/Docs/Distribution؛ Tavaan-Store؛ ماژول‌های Blog/Shop؛ سرویس‌های CMS/E-Commerce/Media Library؛ کیت‌ها؛ تم‌های رسمی؛ انتشار توزیع.
**DoD:** Server+CLI در پروفایل‌ها فعال؛ Localization/Translation بومی؛ Integration/Webhook + Deployment مستقر.

---

## کنوانسیون‌های پیاده‌سازی (الزام)

- هر موتور: `final class XEngine extends AbstractEngine` با `declare(strict_types=1)` و Persian docblock.
- `manifest()` مقدار `Manifest` برمی‌گرداند با فیلدهای هم‌خوان با فایل `manifests/engine-<N>-<slug>.json`.
- استثناها فقط از `TavaanException` با کارخانهٔ `::raise(message, context, previous)`؛ بدون silent failure.
- تست بومی در `tests/CacheQueueEventTest.php` (و مشابه) با `TestRunner::run/assertSame/assertTrue/expectException`.
- افزودن موتور به `tests/StackFactory.php` با گارد `class_exists` و تزریق وابستگی.
- ثبت تست در `bin/test.php`.
- کامیت اتمیک به‌ازای هر موتور؛ پیام: `feat(step8-<x>): <توضیح>`.
