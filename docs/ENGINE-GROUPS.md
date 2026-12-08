# گروه‌بندی موتورها — بازنویسی Production Senior (روبریک ۸/۱۰)

> مبنای گروه‌بندی: ۱۲۴ مانیفست موتور + ۱۸ گروه PascalCase (کد واقعی). وضعیت واقعی مخزن (origin/main f69abbf → 499697c → a5c911e → 4e52613): ۵۰۸/۵۰۸ سبز، ۱۱۷ okUnit، ۰ نقص، موتورها چندفایلی.
> **مغایرت با درخواست:** درخواست «۲۴۵/۲۴۵ → ۱۰۴ مهاجرت → ۴۴ قرمز/۴ نقص» با واقعیت هم‌خوان نیست — مهاجرت ۱۰۴ موتور در نشست قبلی (commit 8234995) انجام + ۴۴ قرمز/۴ نقص رفع شد → ۴۵۳ سبز. وضعیت واقعی سبز است.

## گروه‌بندی ۱۰گانه (۱۱۲ موتور تک‌فایلیِ اصلی + ۲ مهاجرت‌شدهٔ پیشین، اکنون همگی چندفایلی)

| # | نام گروه | موتورها | تعداد | وضعیت |
|---|---|---|---|---|
| ۱ | Core Utility | String, Array, Json, Number, Date, Math, Clock, Xml | ۸ | ✅ انجام (مکالمهٔ ۱) |
| ۲ | IO & Filesystem | Upload, HttpClient, Ulid, File, Slug, Archive, Process, Cookie, Url, Image, Stream | ۱۱ | ✅ انجام (مکالمهٔ ۲) |
| ۳ | Cache & Queue & Event | FileCacheDriver, MemoryCacheDriver, RedisCacheDriver, ApcuCacheDriver, Scheduler, Queue, Outbox, Worker, EventStore, EventBus, EventDispatcher | ۱۱ | ✅ انجام (مکالمهٔ ۳) |
| ۴ | Persistence | SchemaBuilder, Migration, Transaction, ConnectionPool, Database, QueryBuilder, Seeder, Repository | ۸ | ✅ انجام (مکالمهٔ ۴) |
| ۵ | ORM & Domain | Hydrator, Dto, RelationshipManager, Pagination, SoftDelete, EntityFactory, IdentityMap, LazyProxy, UnitOfWork, Timestampable, Collection, OrmCore, ValueObject, DomainEvent | ۱۴ | ✅ کامل (مکالمهٔ ۵) |
| ۶ | Security | Captcha, Secret, Hashing, Password, Rbac, SecurityMonitor, Audit, Encryption, Honeypot, RateLimit, Csrf, FileSessionDriver, Session, Auth | ۱۴ | ✅ ۶a · ✅ ۶b (مکالمهٔ ۶) — کامل |
| ۷ | Presentation & Web | Localization, Validator, Middleware, FlashMessages, Asset, UrlGenerator, Request, Response, ViewComposer, Translation, TemplateHelper, Router, Theme, ErrorBag, View, FormBuilder, TemplateCompiler | ۱۷ | ✅ ۷a · ✅ ۷b (مکالمهٔ ۷) — کامل |
| ۸ | Persian-first | PersianNumber, PersianString, PersianSms, PersianValidation, PersianPost, PersianPayment, PersianDate, PersianAddress | ۸ | ✅ (مکالمهٔ ۸، دور ۲) — کامل |
| ۹ | Observability & Debug & Quality & Devops | Metrics, AuditTrail, Tracer, Logger, Debug, Profiler, EventEmitter, StaticAnalyzer, DeprecationGuard, CodeStyle, Deployment | ۱۱ | ✅ (مکالمهٔ ۹) — کامل |
| ۱۰ | Testing & Server & Integration | Fixture, TestRunner, Assertion, Mock, Cli, Preload, ServerPort, IntegrationWebhook | ۸ | ✅ (مکالمهٔ ۱۰) — کامل (گروه نهایی) |

**جمع:** ۱۱۲ + errorhandler + uuid = ۱۱۴ فایل موتور (۱۲۴ مانیفست؛ ~۱۰ مانیفست بدون فایل = هماهنگ‌کننده/سرویس — در DOCS-BACKLOG DOC-MANIFEST-002).

---

## گروه ۱ — Core Utility ✅
وضعیت: [x] انجام شده (مکالمهٔ ۱)
موتورها: StringEngine(52, src/Engines/str/), ArrayEngine(53, arr/), JsonEngine(60, json/), NumberEngine(54, number/), DateEngine(55, date/), MathEngine(59, math/), ClockEngine(119, clock/), XmlEngine(61, xml/)
وضعیت مستندات: [ ] دسترسی Tavaan-Docs در حال بررسی (DOCS-BACKLOG DOC-DOCS-ACCESS-003)
امتیاز روبریک: امنیت ۹.۴/۱۰ | معماری ۸.۹/۱۰ | صحت ۸.۶/۱۰ | نگهداری ۹.۰/۱۰ | Production ۹.۳/۱۰ | **میانگین ۹.۰/۱۰**
- [x] تحلیل و طرح Architect (Explore، read-only)
- [x] پیاده‌سازی (شاخه rewrite/group-1-v2، commit 499697c — اعمال مجدد روی پایهٔ چندفایلی f69abbf)
- [x] تست‌ها سبز (۴۵۳→۴۷۰/۴۷۰)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی Quality Gate (APPROVE — منطق روی مرجع 55d46d2 بازبینی شد؛ ۴ LOW)
- [x] بازبینی Security Auditor (APPROVE — CRITICAL=0, HIGH=0, ۱ MEDIUM مستند)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۹.۰/۱۰ + تأیید مستقل re-application)
- [x] مستندسازی و کامیت/پوش

---

## گروه ۲ — IO & Filesystem ✅
وضعیت: [x] انجام شده (مکالمهٔ ۲)
موتورها: FileEngine(6, src/Engines/file/), StreamEngine(7, stream/), ProcessEngine(9, process/), ArchiveEngine(10, archive/), ImageEngine(11, image/), UploadEngine(12, upload/), CookieEngine(13, cookie/), SlugEngine(57, slug/), UrlEngine(58, url/), HttpClientEngine(8, httpclient/), UlidEngine(120, ulid/)
وضعیت مستندات: [ ] دسترسی Tavaan-Docs در حال بررسی (DOCS-BACKLOG DOC-DOCS-ACCESS-003)
امتیاز روبریک: امنیت ۹.۴/۱۰ | معماری ۸.۸/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۸.۶/۱۰ | Production ۸.۸/۱۰ | **میانگین ۹.۰/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۳ CRITICAL + ۴ HIGH شناسایی)
- [x] پیاده‌سازی دور ۱ (شاخه rewrite/group-2-io، commit b44a97b — رفع ۳ CRITICAL + ۴ HIGH)
- [x] پیاده‌سازی دور ۲ (commit a5c911e — رفع ۵ بلاک‌کنندهٔ بازبینی)
- [x] تست‌ها سبز (۴۷۰→۴۹۱/۴۹۱، +۲۱ آزمون امنیتی در IoSecurityEdgeCasesTest)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی Quality Gate (دور ۱ REJECT → دور ۲ APPROVE)
- [x] بازبینی Security Auditor (دور ۱ REJECT → دور ۲ APPROVE — تأیید تجربی filter_var/curl/cookie)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۹.۰/۱۰، حداقل محور ۷ در آستانه)
- [x] مستندسازی و کامیت/پوش

---

## گروه ۳ — Cache & Queue & Event ✅
وضعیت: [x] انجام شده (مکالمهٔ ۳)
موتورها: FileCacheDriverEngine(63, src/Engines/filecachedriver/), ApcuCacheDriverEngine(64, apcucachedriver/), RedisCacheDriverEngine(65, rediscachedriver/), MemoryCacheDriverEngine(66, memorycachedriver/), QueueEngine(67, queue/), WorkerEngine(68, worker/), SchedulerEngine(69, scheduler/), OutboxEngine(70, outbox/), EventBusEngine(71, eventbus/), EventDispatcherEngine(72, eventdispatcher/), EventStoreEngine(73, eventstore/)
وضعیت مستندات: [ ] دسترسی Tavaan-Docs در حال بررسی (DOCS-BACKLOG DOC-DOCS-ACCESS-003)
امتیاز روبریک: امنیت ۸.۸/۱۰ | معماری ۸.۶/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۹.۰/۱۰ | Production ۸.۲/۱۰ | **میانگین ۸.۸/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۰ CRITICAL امنیتی، ۱۱ HIGH correctness/production)
- [x] پیاده‌سازی (شاخه rewrite/group-3-cache-queue-event، commit 4e52613 — رفع ۱۱ HIGH + ۶ MEDIUM + isHealthy probes + ۱۷ آزمون عملکردی)
- [x] تست‌ها سبز (۴۹۱→۵۰۸/۵۰۸، +۱۷ آزمون در CacheQueueEventTest)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی Quality Gate (دور ۱ APPROVE — هر ۱۱ HIGH رفع شد)
- [x] بازبینی Security Auditor (دور ۱ APPROVE — CRITICAL=0، HIGH=0، هیچ مسئلهٔ جدیدی معرفی نشد)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۸.۸/۱۰، حداقل محور ۷ در آستانه — RedisCache.Arch ۷-پارامتر ctor)
- [x] مستندسازی و کامیت/پوش

---

## گروه ۴ — Persistence ✅
وضعیت: [x] انجام شده (مکالمهٔ ۴)
موتورها: DatabaseEngine(14, src/Engines/database/), QueryBuilderEngine(15, querybuilder/), MigrationEngine(16, migration/), TransactionEngine(17, transaction/), RepositoryEngine(18, repository/), ConnectionPoolEngine(19, connectionpool/), SeederEngine(20, seeder/), SchemaBuilderEngine(122, schemabuilder/)
وضعیت مستندات: [ ] دسترسی Tavaan-Docs در حال بررسی (DOCS-BACKLOG DOC-DOCS-ACCESS-003)
امتیاز روبریک: امنیت ۹.۰/۱۰ | معماری ۸.۹/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۸.۶/۱۰ | Production ۸.۷/۱۰ | **میانگین ۸.۹/۱۰**
- [x] تحلیل و طرح Architect (Explore — PDO واقعی، مقادیر ایمن، شناسه‌ها ناایمن؛ ۰ CRITICAL، ۸ HIGH)
- [x] پیاده‌سازی دور ۱ (شاخه rewrite/group-4-persistence، commit fa8c938 — رفع ۸ HIGH + quoteIdentifier مرکزی + ۲۹ آزمون SQLi)
- [x] پیاده‌سازی دور ۲ (commit 1634b34 — رفع ۲ بلاک‌کنندهٔ Sec: OrmCore SQLi + Seeder fail-open)
- [x] تست‌ها سبز (۵۰۸→۵۴۲/۵۴۲، +۳۴ آزمون در PersistenceSqlSafetyTest)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی Quality Gate (دور ۱ APPROVE)
- [x] بازبینی Security Auditor (دور ۱ REJECT — ۲ HIGH → دور ۲ APPROVE — هر دو رفع شد)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۸.۹/۱۰، حداقل محور ۸.۶)
- [x] مستندسازی و کامیت/پوش

---

## گروه ۵a — ORM Core ✅ (نیمهٔ اول گروه ۵)
وضعیت: [x] انجام شده (مکالمهٔ ۵) — نیمهٔ اول گروه ۵ (۸ هسته)
موتورهای ۵a (۸): OrmCoreEngine(105, src/Engines/ormcore/), HydratorEngine(106, hydrator/), IdentityMapEngine(107, identitymap/), UnitOfWorkEngine(108, unitofwork/), RelationshipManagerEngine(109, relationshipmanager/), LazyProxyEngine(110, lazyproxy/), EntityFactoryEngine(116, entityfactory/), ValueObjectEngine(98, valueobject/)
موتورهای ۵b (۶، انجام‌شده — زیربخش پایین): DtoEngine(115), CollectionEngine(113), PaginationEngine(114), SoftDeleteEngine(111), TimestampableEngine(112), DomainEventEngine(97)
وضعیت مستندات: [ ] دسترسی Tavaan-Docs در حال بررسی (DOCS-BACKLOG DOC-DOCS-ACCESS-003)
امتیاز روبریک ۵a: امنیت ۹.۵/۱۰ | معماری ۸.۴/۱۰ | صحت ۸.۷/۱۰ | نگهداری ۸.۴/۱۰ | Production ۸.۵/۱۰ | **میانگین ۸.۷/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۲ CRITICAL: UnitOfWork SQLi regression + mass-assignment ۴ موتور؛ ۸ HIGH؛ توصیهٔ split 5a/5b)
- [x] پیاده‌سازی دور ۱ (شاخه rewrite/group-5a-orm-core، commit 1edbc7e — رفع ۲ CRITICAL + ۸ HIGH + EntityMetadata VO + GenericRepository + OrmCore full rewrite DOC-FOLLOWUP-012 resolved + ۳۴ آزمون رفتاری/امنیتی)
- [x] پیاده‌سازی دور ۲ (commit 4ef4ee8 — رفع ۲ HIGH correctness + ۱ MEDIUM: S-1 StackFactory هم‌نمونه‌سازی، R-1 belongsTo semantics، U-1 empty-set UPDATE)
- [x] تست‌ها سبز (۵۴۲→۵۷۶/۵۷۶)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی Quality Gate (دور ۱ APPROVE + ۲ HIGH correctness → دور ۲ میکرو رفع)
- [x] بازبینی Security Auditor (دور ۱ APPROVE — CRITICAL=0، HIGH=0، ۰ SQLi/mass-assignment جدید، ۴ LOW defense-in-depth)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۸.۷/۱۰، حداقل محور ۸.۴)
- [x] مستندسازی و کامیت/پوش

### گروه ۵b — Leaf engines ✅ (۶ موتور)
وضعیت: [x] انجام شده (مکالمهٔ ۵، دور ۲)
موتورها: DtoEngine(115), CollectionEngine(113), PaginationEngine(114), SoftDeleteEngine(111), TimestampableEngine(112), DomainEventEngine(97)
امتیاز روبریک ۵b: امنیت ۹.۵/۱۰ | معماری ۸.۴/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۹.۰/۱۰ | Production ۹.۰/۱۰ | **میانگین ۹.۱/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۲ CRITICAL: SoftDelete opt-in scope leak + Dto toArray/DomainEvent payload exposure؛ ۶ HIGH؛ یکپارچه‌سازی‌ها حل: ScopeInterface hook OrmCore، DomainEventSinkInterface در src/Domain/)
- [x] پیاده‌سازی دور ۱ (commit c7ab310 — رفع ۲ CRITICAL + ۶ HIGH + ۷ فایل جدید + ۲ additive touch + ۴۱ آزمون)
- [x] پیاده‌سازی دور ۲ (commit 3c75fad — رفع ۲ MEDIUM امنیتی + ۱ LOW: M-1 manyToMany scope consult → JOIN leak بسته، M-2 nested redactor recursion → nested payload leak بسته، L-1 findIgnoringScopes @internal)
- [x] تست‌ها سبز (۵۷۶→۶۲۰/۶۲۰)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی QG (APPROVE) + Sec (APPROVE — ۲ MEDIUM امنیتی دور ۲ رفع شد)
- [x] DOC-FOLLOWUP-010 resolved (DomainEventSinkInterface + EventStoreSink adapter) + DOC-FOLLOWUP-013 resolved
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۹.۱/۱۰، حداقل محور ۸.۴)
- [x] مستندسازی و کامیت/پوش

### گروه ۶a — Crypto/Identity primitives ✅ (۵ موتور)
وضعیت: [x] انجام شده (مکالمهٔ ۶)
موتورها: HashingEngine(22), EncryptionEngine(21), SecretEngine(29), PasswordEngine(23), CaptchaEngine(28)
امتیاز روبریک ۶a: امنیت ۹.۳/۱۰ | معماری ۸.۸/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۹.۰/۱۰ | Production ۸.۸/۱۰ | **میانگین ۸.۹/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۲ CRITICAL: Captcha factory TypeError + hardcoded static HMAC key؛ ۵ HIGH؛ یکپارچه‌سازی‌ها حل: HKDF در Hashing، Captcha stateless با nonce+expiry)
- [x] پیاده‌سازی (commit ee65872 — رفع ۲ CRITICAL + ۵ HIGH + ۱ MEDIUM + ۲ VO جدید (CaptchaChallenge، Argon2Params) + Hashing::hkdf() + حذف ۵ استثنای dead + ۳۵ آزمون)
- [x] تست‌ها سبز (۶۲۰→۶۵۰/۶۵۰)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی QG (APPROVE) + Sec (APPROVE — هر ۲ CRITICAL با تست اثبات‌شده بسته شد)
- [x] dependsOn اصلاح (۵: Encryption→[hashing]، Password→[]، Captcha→[hashing,clock])
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۸.۹/۱۰، حداقل محور ۸.۸)
- [x] مستندسازی و کامیت/پوش

### گروه ۶b — Session/Access/Monitoring ✅ (۹ موتور)
وضعیت: [x] انجام شده (مکالمهٔ ۶) — گروه ۶ کامل
موتورها: SessionEngine(31), FileSessionDriverEngine(32), CsrfEngine(26), RateLimitEngine(27), HoneypotEngine(121), RbacEngine(25), AuthEngine(24), SecurityMonitorEngine(37), AuditTrailEngine(36)
امتیاز روبریک ۶b: امنیت ۹.۴/۱۰ | معماری ۹.۰/۱۰ | صحت ۸.۸/۱۰ | نگهداری ۹.۳/۱۰ | Production ۸.۸/۱۰ | **میانگین ۹.۱/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۴ HIGH access-control + meta-defect ۹ factory no-arg + ۵ phantom/reversed dependsOn؛ یکپارچه‌سازی‌ها حل: Auth←RateLimit، Session←Cache، FileSessionDriver←Encryption، AuditTrail←Hashing+Clock، Captcha consume hook در Session)
- [x] پیاده‌سازی (commit 16ed8dc — رفع ۴ HIGH + ۹ factory + ۵ dependsOn + ۹ VO/Contract جدید + Captcha consume hook + حذف ۹ استثنای dead + ۶۶ آزمون)
- [x] تست‌ها سبز (۶۵۰→۷۱۶/۷۱۶)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی QG (APPROVE) + Sec (APPROVE — هر ۴ HIGH با تست اثبات‌شده بسته شد)
- [x] dependsOn اصلاح (۹: Auth←rate-limit، Rbac→[]، Honeypot→[]، Csrf←clock، FileSessionDriver←file+encryption، AuditTrail←hashing+clock+logger+audit، SecurityMonitor←cache+logger)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۹.۱/۱۰، حداقل محور ۸.۸)
- [x] مستندسازی و کامیت/پوش

### گروه ۷a — HTTP Pipeline ✅ (۹ موتور)
وضعیت: [x] انجام شده (مکالمهٔ ۷) — گروه ۷ نیمه‌کامل (۷b ⬜)
موتورها: RequestEngine(38), ResponseEngine(39), RouterEngine(41), MiddlewareEngine(40), UrlGeneratorEngine(101), ValidatorEngine(117), ErrorBagEngine(118), FlashMessagesEngine(104), AssetEngine(44)
امتیاز روبریک ۷a: امنیت ۹.۰/۱۰ | معماری ۸.۸/۱۰ | صحت ۹.۲/۱۰ | نگهداری ۹.۰/۱۰ | Production ۸.۰/۱۰ | **میانگین ۸.۸/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۲ CRITICAL: Response header injection + FlashMessages غیرعملکردی؛ ~۷ HIGH؛ meta-defect ۲ factory broken TypeError؛ ۶ phantom dependsOn؛ HTTP pipeline disconnected)
- [x] پیاده‌سازی (commit da0723d — رفع ۲ CRITICAL + ۷ HIGH + ۳ factory + ۶ phantom dependsOn + HTTP pipeline typed + ~۱۰ VO/Contract + ۸ exception leaf + ValidationRules trait + حذف ۹ استثنای dead + ۶۷ آزمون)
- [x] تست‌ها سبز (۷۱۶→۷۸۳/۷۸۳)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی QG (APPROVE) + Sec (APPROVE — هر ۲ CRITICAL با تست اثبات‌شده بسته شد)
- [x] dependsOn اصلاح (Router→[]، Middleware→[]، Validator→[] phantom+reversed-phase، FlashMessages→[session] view حذف)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۸.۸/۱۰، حداقل محور ۸.۰)
- [x] مستندسازی و کامیت/پوش

### گروه ۷b — Rendering ✅ (۸ موتور)
وضعیت: [x] انجام شده (مکالمهٔ ۷) — **گروه ۷ کامل (۷a + ۷b = ۱۷ موتور)**
موتورها: ViewEngine(42), ViewComposerEngine(102), TemplateHelperEngine(100), TemplateCompilerEngine(99), FormBuilderEngine(103), ThemeEngine(43), LocalizationEngine(95), TranslationEngine(96)
امتیاز روبریک ۷b: امنیت ۹.۴/۱۰ | معماری ۹.۰/۱۰ | صحت ۹.۰/۱۰ | نگهداری ۹.۰/۱۰ | Production ۸.۰/۱۰ | **میانگین ۹.۰/۱۰**
- [x] تحلیل و طرح Architect (Explore — ۱ CRITICAL: Translation XSS interpolation؛ باگ یکپارچگی نام فیلد CSRF `_csrf` vs `_csrf_token`؛ View factory broken TypeError؛ dead test assertion؛ ~۷ HIGH؛ ۷ phantom dependsOn؛ ۸ factory no-arg)
- [x] پیاده‌سازی (commit ede6f21 — رفع ۱ CRITICAL + ۳ باگ یکپارچگی + ۷ HIGH + ۶ factory + ۷ phantom dependsOn + ۳ VO جدید + ۸ استثنای dead حذف + ۷۷ آزمون)
- [x] تست‌ها سبز (۷۸۳→۸۶۰/۸۶۰)
- [x] gate سبز (۱۱۷ okUnit / ۰ نقص)
- [x] بازبینی QG (APPROVE) + Sec (APPROVE — CRITICAL Translation XSS با ۲ تست‌suite اثبات‌شده بسته شد؛ TemplateCompiler/FormBuilder XSS escape حفظ شد)
- [x] dependsOn اصلاح (ViewComposer→[]، TemplateHelper→[csrf,url-generator,asset,translation]، Theme→[file,view]، FormBuilder→[csrf]، TemplateCompiler→[file] real، Translation→[file] real)
- [x] امتیاز ≥ ۸ و تأیید Coordinator (۹.۰/۱۰، حداقل محور ۸.۰)
- [x] مستندسازی و کامیت/پوش
