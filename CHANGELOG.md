# CHANGELOG

قالب SemVer. تاریخ‌ها خورشیدی (جلالی) / میلادی.

## [1.0.0] — ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵) — انتشار اکوسیستم

نقشهٔ راه اتمیک ۱۲‌گامی کامل و سبز بسته شد. **۱۰۵ موتور + ۷ هماهنگ‌کننده**، **۱۲۳ مانیفست رسمی**، **۱۵۳ تست بومی (۹۵۷ سنجش)**، بدون هیچ وابستگی خارجی.

### گام ۱۲ — اکوسیستم
- میزبان CLI بومی (`bin/tavaan.php`: version/engines/gate/help) و میزبان سرور توسعه (`bin/server.php`).
- Tavaan-Store (`src/Ecosystem/Store.php`) با ماژول‌های نمونهٔ Blog و Shop.
- تم رسمی نمونه (`OfficialTheme`).
- دروازهٔ CI بومی روی `src/`: StaticAnalyzer=۰، Deprecation=۰.
- مستندات: `docs/INSTALL.md`، `docs/USAGE.md`، `docs/REPORT.md`، `composer.json`.

### گام ۱۱ — Testing و Code Quality
- ۱۳ موتور: Test Runner ۸۵، Assertion ۸۶، Mock ۸۷، Fixture ۸۸، Static Analyzer ۸۹، Code Style ۹۰، Deprecation Guard ۹۱، Debug ۹۲، Profiler ۹۳، Event Emitter ۹۴، Domain Event ۹۷، Value Object ۹۸، Deployment ۱۲۴.

### گام ۱۰ — Orchestration
- هماهنگ‌کننده‌های ۴۵ معماری/۴۸ سرویس/۴۹ مانیفست/۵۰ منابع/۵۱ Runtime + Server Port ۷۴ + Preload ۷۵ + CLI ۷۶ + Webhook ۱۲۳.
- اصلاح بنیادین `Boot::boot`: تعویض `coordinate()` هماهنگ‌کننده‌ها به پس از بوت کامل موتورها.

### گام ۹ — Persian-First
- ۸ موتور: Persian Date ۷۷ (جلالی jdf + کبیسه)، Number ۷۸، String ۷۹، Validation ۸۰ (کدملی/شبا/موبایل/کدپستی)، Payment ۸۱، SMS ۸۲، Post ۸۳، Address ۸۴.
- درایورهای ایرانی: زرین‌پال/سامان، کاوه‌نگار/فراپیامک، پست ایران.

### گام‌های ۱–۸
- Foundation، Kernel، IO، Persistence/ORM، Security، Observability، Presentation، Cache/Queue/Event — همگی سبز.

### تغییرات بنیادین
- `Boot::boot`: تعویض اجرای هماهنگ‌کننده‌ها به پس از بوت کامل (گام ۱۰).
- هماهنگ‌کنندهٔ معماری: قاعدهٔ لایه با تحمل ±۱ (گام ۱۰).
- StaticAnalyzer: حذف تشخیص backtick (خود-تحریک) (گام ۱۲).
- CodeStyle: نادیده‌گیری خطوط کامنت، مشورتی در دروازه (گام ۱۲).

## [0.1.0] — ۱۴۰۴/۰۱/۰۱ — پایهٔ نقشهٔ راه

پیاده‌سازی مرجع گام ۱ (Foundation): استثناهای نوع‌دار، قراردادهای پایه، شمای مانیفست، version.json، بارگذار خودکار بومی.
