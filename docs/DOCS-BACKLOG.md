# Backlog مغایرت‌های مستندات — DOCS-BACKLOG

> مغایرت‌های کد/مستندات + موارد ناقص/قدیمی/مفقود Tavaan-Docs. به‌روزرسانی کامل مستندات اجباری نیست؛ ثبت در این فایل کافی است.

---

## مغایرت‌های سراسری (فاز ۰)

### DOC-STATE-001 — وضعیت مخزن واقعی vs توصیف درخواست
- نوع: [x] مغایر
- یافتهٔ کد (رفتار واقعی، origin/main f69abbf): ۴۵۳/۴۵۳ سبز، ۱۱۷ okUnit، موتورها چندفایلی (۱۱۲ unit dir). مهاجرت ۱۰۴ موتور در نشست قبلی (commit 8234995) انجام + ۴۴ قرمز/۴ نقص رفع شد.
- توصیف درخواست: ۲۴۵/۲۴۵ → ۱۰۴ مهاجرت → ۴۴ قرمز/۴ نقص، migrate_engine.php+lint.sh موجود.
- تصمیم: وضعیت واقعی مبنا. «اولویت فوری ۴۴ قرمز» از قبل رفع شده بود. توصیف درخواست از وضعیت پیش از رفع نشست قبلی است.
- وضعیت: [x] بروزرسانی شد (در REWRITE-LOG)

### DOC-STATE-002 — local stale در شروع مکالمهٔ ۱
- نوع: [x] مغایر
- یافته: local در شروع روی 4357336 (stale، ۱۸۸ سبز، ۷ okUnit، تک‌فایلی) بود؛ origin روی f69abbf (۴۵۳ سبز، ۱۱۷ okUnit، چندفایلی). نخستین بازنویسی گروه ۱ روی stale اعمال شد سپس به f69abbf منتقل گردید (commit 499697c).
- توضیح برای مستندسازی: در شروع هر مکالمه `git fetch + git reset --hard origin/main` برای هم‌سازی local با واقعیت ضروری است.
- وضعیت: [x] بروزرسانی شد

### DOC-MANIFEST-002 — ۱۲۴ مانیفست vs ۱۱۴ فایل موتور
- نوع: [x] ناقص
- یافته: ۱۲۴ مانیفست در manifests/ اما ~۱۱۴ فایل *Engine.php. ~۱۰ مانیفست بدون فایل موتور (هماهنگ‌کننده/سرویس).
- وضعیت: [ ] در انتظار بررسی دقیق

### DOC-DOCS-ACCESS-003 — دسترسی به Tavaan-Docs
- نوع: [x] ناقص
- یافته: API GitHub برای repos/Derogaramin/Tavaan-Docs پاسخ خالی 반환 کرد. مسیر واقعی DOC-ENG-*ها هنوز تأیید نشده.
- تصمیم: کد منبع حقیقت رفتار است؛ مستندات مرجع قصد. در مکالمه‌های بعدی با clone/web ثبت شود.
- وضعیت: [ ] در انتظار

---

## گروه ۱ — Core Utility (مکالمهٔ ۱ — انجام شده، امتیاز ۹.۰/۱۰)

### DOC-ENG-052 — StringEngine (src/Engines/str/)
- نوع: [x] مغایر جزئی
- یافتهٔ کد: extends AbstractEngine؛ digit maps consts؛ truncate guard `\ValueError`؛ empty-needle → PHP-native.
- توضیح: سند باید семанتیک empty-needle را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-053 — ArrayEngine (src/Engines/arr/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ shared traverse helper؛ first/last via reset/end.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-054 — NumberEngine (src/Engines/number/)
- نوع: [x] مغایر جزئی
- یافته: extends AbstractEngine؛ clamp کانونیک؛ between inclusive.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-055 — DateEngine (src/Engines/date/)
- نوع: [x] مغایر
- یافته: extends AbstractEngine؛ diffDays اعتبارسنجی ISO (createFromFormat + getLastErrors با محافظ is_array) + استثنای typed.
- توضیح: مستندات باید الگوی خطای diffDays را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-059 — MathEngine (src/Engines/math/)
- نوع: [x] مغایر
- یافته: extends AbstractEngine؛ clamp delegate به Number؛ sum/average رد غیرعددی.
- توضیح: مستندات باید رفتار sum/average را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-060 — JsonEngine (src/Engines/json/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ JSON_THROW_ON_ERROR یکپارچه؛ decodeObject $flags.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-061 — XmlEngine (src/Engines/xml/)
- نوع: [x] مغایر
- یافته: LIBXML_NONET روی هر دو parse؛ depth cap 256؛ libxml_clear_errors؛ saveXML failure → استثنا؛ snippet ۲۰۰-char در context.
- توضیح: مستندات باید پرچم‌های libxml + depth cap را ذکر کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-119 — ClockEngine (src/Engines/clock/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ constructor `?\DateTimeZone`؛ doShutdown unfreeze + reset TZ؛ useTimezone اعتبارسنجی.
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-001 — XmlEngine decode snippet (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `XmlEngine::decode` در exception context از `['length'=>…, 'snippet'=>substr($xml,0,200)]` استفاده می‌کند؛ ۲۰۰ کاراکتر payload خام ممکن است در ورودی غیرمطمئن secret داشته باشد.
- اولویت: MEDIUM (بهبود نسبت به payload کامل قبلی؛ فقط reachable از context() نه getMessage).
- راه‌حل پیشنهادی: redact یا حذف snippet وقتی decode در خط لولهٔ ورودی غیرمطمئن به‌کار می‌رود.
- وضعیت: [ ] در انتظار (پیگیری در گروه‌های بعدی هنگام اتصال XmlEngine به ورودی کاربر)
