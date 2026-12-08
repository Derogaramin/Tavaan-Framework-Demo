<?php

declare(strict_types=1);

/**
 * کارخانهٔ پشتهٔ موتورها برای تست‌های یکپارچهٔ گام‌ها.
 *
 * با class_exists محافظت شده است تا هم‌زمان با رشد پیاده‌سازی گام‌ها،
 * پشتهٔ کامل به‌طور خودکار شکل بگیرد (بدون ویرایش مکرر).
 */

function tavaanTestStack(): array
{
    $engines = [];

    // هسته (گام ۲)
    if (class_exists(Tavaan\Engines\ErrorHandler\ErrorHandler::class)) {
        $engines['engine.errorhandler'] = new Tavaan\Engines\ErrorHandler\ErrorHandler();
        $engines['engine.autoloader'] = new Tavaan\Engines\Autoloader();
        $engines['engine.environment'] = new Tavaan\Engines\Environment();
        $engines['engine.config'] = new Tavaan\Engines\Config();
        $engines['engine.container'] = new Tavaan\Engines\Container();
        $engines['engine.string'] = new Tavaan\Engines\Str\StringEngine();
        $engines['engine.array'] = new Tavaan\Engines\Arr\ArrayEngine();
        $engines['engine.number'] = new Tavaan\Engines\Number\NumberEngine();
        $engines['engine.json'] = new Tavaan\Engines\Json\JsonEngine();
        $engines['engine.xml'] = new Tavaan\Engines\Xml\XmlEngine();
        $engines['engine.math'] = new Tavaan\Engines\Math\MathEngine();
        $clock = new Tavaan\Engines\Clock\ClockEngine();
        $engines['engine.clock'] = $clock;
        $engines['engine.date'] = new Tavaan\Engines\Date\DateEngine();
    }

    // IO (گام ۳) + درخواست/پاسخ (وابستگی کوکی)
    if (class_exists(Tavaan\Engines\File\FileEngine::class)) {
        $file = new Tavaan\Engines\File\FileEngine();
        $engines['engine.file'] = $file;
        $engines['engine.stream'] = new Tavaan\Engines\Stream\StreamEngine($file);
        $engines['engine.http-client'] = new Tavaan\Engines\HttpClient\HttpClientEngine();
        $engines['engine.process'] = new Tavaan\Engines\Process\ProcessEngine();
        $engines['engine.archive'] = new Tavaan\Engines\Archive\ArchiveEngine($file);
        $engines['engine.image'] = new Tavaan\Engines\Image\ImageEngine();
        $engines['engine.upload'] = new Tavaan\Engines\Upload\UploadEngine($file);
        $engines['engine.slug'] = new Tavaan\Engines\Slug\SlugEngine($engines['engine.string'] ?? null);
        $engines['engine.url'] = new Tavaan\Engines\Url\UrlEngine();
        $engines['engine.uuid'] = new Tavaan\Engines\Uuid\UuidEngine();
        $engines['engine.ulid'] = new Tavaan\Engines\Ulid\UlidEngine();
        $engines['engine.request'] = new Tavaan\Engines\Request\RequestEngine();
        $engines['engine.response'] = new Tavaan\Engines\Response\ResponseEngine();
        $engines['engine.cookie'] = new Tavaan\Engines\Cookie\CookieEngine();
    }

    // حافظهٔ نهان + درایورها (گام ۸) — زنجیرهٔ Memory→File با fallback در StackFactory
    if (class_exists(Tavaan\Engines\CacheEngine::class)) {
        $cacheDrivers = [];
        if (class_exists(Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine::class)) {
            $mem = new Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine();
            $engines['engine.cache.memory'] = $mem;
            $cacheDrivers[] = $mem;
        }
        if (class_exists(Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine::class)) {
            $fc = new Tavaan\Engines\FileCacheDriver\FileCacheDriverEngine($engines['engine.file'] ?? null);
            $engines['engine.cache.file'] = $fc;
            $cacheDrivers[] = $fc;
        }
        if (class_exists(Tavaan\Engines\ApcuCacheDriver\ApcuCacheDriverEngine::class)) {
            // APCu در پشتهٔ بوت ثبت نمی‌شود: درایور non-vital و وابستهٔ backend است.
            // وقتی apcu_enabled() نادرست باشد (CLI بدون enable_cli)، isHealthy نادرست
            // می‌شود و سلامت کل پشته را به‌اشتباه قرمز می‌کند. این درایور مستقیماً
            // در آزمونِ عملکردیِ خود با مدیریتِ نبودِ backend آزمایش می‌شود.
        }
        if (class_exists(Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine::class)) {
            // Redis تنبل است (اتصال در اولین عملیات)؛ تا پیش از اتصال isHealthy=true.
            $engines['engine.cache.redis'] = new Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine();
        }
        $engines['engine.cache'] = new Tavaan\Engines\CacheEngine(...$cacheDrivers);
    }

    // صف و کارگر (گام ۸)
    if (class_exists(Tavaan\Engines\Queue\QueueEngine::class)) {
        $engines['engine.queue'] = new Tavaan\Engines\Queue\QueueEngine();
    }
    if (class_exists(Tavaan\Engines\Worker\WorkerEngine::class)) {
        $engines['engine.worker'] = new Tavaan\Engines\Worker\WorkerEngine();
    }
    if (class_exists(Tavaan\Engines\Scheduler\SchedulerEngine::class)) {
        $engines['engine.scheduler'] = new Tavaan\Engines\Scheduler\SchedulerEngine();
    }
    if (class_exists(Tavaan\Engines\Outbox\OutboxEngine::class)) {
        $engines['engine.outbox'] = new Tavaan\Engines\Outbox\OutboxEngine();
    }

    // موتورهای رویداد (گام ۸)
    if (class_exists(Tavaan\Engines\EventStore\EventStoreEngine::class)) {
        $engines['engine.event-store'] = new Tavaan\Engines\EventStore\EventStoreEngine();
    }
    if (class_exists(Tavaan\Engines\EventBus\EventBusEngine::class)) {
        $engines['engine.event-bus'] = new Tavaan\Engines\EventBus\EventBusEngine();
    }
    if (class_exists(Tavaan\Engines\EventDispatcher\EventDispatcherEngine::class)) {
        $engines['engine.event-dispatcher'] = new Tavaan\Engines\EventDispatcher\EventDispatcherEngine(
            $engines['engine.event-bus'] ?? new Tavaan\Engines\EventBus\EventBusEngine(),
            $engines['engine.event-store'] ?? new Tavaan\Engines\EventStore\EventStoreEngine(),
            $engines['engine.outbox'] ?? null,
        );
    }

    // موتورهای فارسی‌محور (گام ۹)
    if (class_exists(Tavaan\Engines\PersianString\PersianStringEngine::class)) {
        $engines['engine.persian-string'] = new Tavaan\Engines\PersianString\PersianStringEngine();
    }
    if (class_exists(Tavaan\Engines\PersianNumber\PersianNumberEngine::class)) {
        $engines['engine.persian-number'] = new Tavaan\Engines\PersianNumber\PersianNumberEngine(
            $engines['engine.string'] ?? new Tavaan\Engines\Str\StringEngine(),
        );
    }
    if (class_exists(Tavaan\Engines\PersianDate\PersianDateEngine::class)) {
        $engines['engine.persian-date'] = new Tavaan\Engines\PersianDate\PersianDateEngine(
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
        );
    }
    if (class_exists(Tavaan\Engines\PersianValidation\PersianValidationEngine::class)) {
        $persianValidation = new Tavaan\Engines\PersianValidation\PersianValidationEngine(
            $engines['engine.string'] ?? new Tavaan\Engines\Str\StringEngine(),
        );
        $engines['engine.persian-validation'] = $persianValidation;
    } else {
        $persianValidation = null;
    }
    if (class_exists(Tavaan\Engines\PersianPayment\PersianPaymentEngine::class)) {
        $engines['engine.persian-payment'] = new Tavaan\Engines\PersianPayment\PersianPaymentEngine(
            $engines['engine.http-client'] ?? new Tavaan\Engines\HttpClient\HttpClientEngine(),
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
            $engines['engine.hashing'] ?? new Tavaan\Engines\Hashing\HashingEngine(),
            [
                'zarinpal' => ['name' => 'zarinpal', 'merchant_id' => 'test-merchant', 'secret' => 'test-secret', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
                'saman' => ['name' => 'saman', 'merchant_id' => 'test-merchant', 'secret' => 'test-secret', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
            ],
        );
    }
    if (class_exists(Tavaan\Engines\PersianSms\PersianSmsEngine::class)) {
        $engines['engine.persian-sms'] = new Tavaan\Engines\PersianSms\PersianSmsEngine(
            $engines['engine.http-client'] ?? new Tavaan\Engines\HttpClient\HttpClientEngine(),
            $engines['engine.rate-limit'] ?? new Tavaan\Engines\RateLimit\RateLimitEngine($engines['engine.cache'] ?? new Tavaan\Engines\CacheEngine()),
            $persianValidation ?? new Tavaan\Engines\PersianValidation\PersianValidationEngine(new Tavaan\Engines\Str\StringEngine()),
            [
                'kavenegar' => ['name' => 'kavenegar', 'api_key' => 'test-key', 'line_number' => '3000', 'sender' => '3000'],
                'farapayamak' => ['name' => 'farapayamak', 'api_key' => 'test-key', 'line_number' => '3000', 'sender' => '3000', 'password' => 'test-pass'],
            ],
        );
    }
    if (class_exists(Tavaan\Engines\PersianPost\PersianPostEngine::class)) {
        $engines['engine.persian-post'] = new Tavaan\Engines\PersianPost\PersianPostEngine(
            $engines['engine.http-client'] ?? new Tavaan\Engines\HttpClient\HttpClientEngine(),
            ['iran-post' => ['name' => 'iran-post', 'base_url' => 'https://api.post.ir/v1', 'token' => '']],
        );
    }
    if (class_exists(Tavaan\Engines\PersianAddress\PersianAddressEngine::class)) {
        $engines['engine.persian-address'] = new Tavaan\Engines\PersianAddress\PersianAddressEngine(
            $persianValidation ?? new Tavaan\Engines\PersianValidation\PersianValidationEngine(new Tavaan\Engines\Str\StringEngine()),
        );
    }

    // سرور و یکپارچه‌سازی (گام ۱۰)
    if (class_exists(Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine::class)) {
        // کلید امضای وب‌هوک روی یک SecretEngine اختصاصی ست می‌شود تا isHealthy
        // (secret.has) برقرار باشد؛ Hashing/Clock/Http/Cache از پشته (با fallback).
        $webhookSecret = new Tavaan\Engines\Secret\SecretEngine();
        $webhookSecret->set('webhook.signing_key', 'tavaan-stack-webhook-' . bin2hex(random_bytes(8)));
        $engines['engine.webhook'] = new Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine(
            $engines['engine.http-client'] ?? new Tavaan\Engines\HttpClient\HttpClientEngine(),
            $engines['engine.hashing'] ?? new Tavaan\Engines\Hashing\HashingEngine(),
            $webhookSecret,
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
            $engines['engine.cache'] ?? null,
        );
    }
    if (class_exists(Tavaan\Engines\ServerPort\ServerPortEngine::class)) {
        $engines['engine.server-port'] = new Tavaan\Engines\ServerPort\ServerPortEngine();
    }
    if (class_exists(Tavaan\Engines\Preload\PreloadEngine::class)) {
        $engines['engine.preload'] = new Tavaan\Engines\Preload\PreloadEngine(
            $engines['engine.config'] ?? new Tavaan\Engines\Config(),
            $engines['engine.file'] ?? new Tavaan\Engines\File\FileEngine(),
        );
    }
    if (class_exists(Tavaan\Engines\Cli\CliEngine::class)) {
        $engines['engine.cli'] = new Tavaan\Engines\Cli\CliEngine($engines['engine.process'] ?? null);
    }

    // تست، کیفیت، دیباگ، دامنه، استقرار (گام ۱۱)
    if (class_exists(Tavaan\Engines\TestRunner\TestRunnerEngine::class)) {
        $engines['engine.test-runner'] = new Tavaan\Engines\TestRunner\TestRunnerEngine(
            $engines['engine.process'] ?? null,
            $engines['engine.assertion'] ?? null,
        );
    }
    if (class_exists(Tavaan\Engines\Assertion\AssertionEngine::class)) {
        $engines['engine.assertion'] = new Tavaan\Engines\Assertion\AssertionEngine();
    }
    if (class_exists(Tavaan\Engines\Mock\MockEngine::class)) {
        $engines['engine.mock'] = new Tavaan\Engines\Mock\MockEngine($engines['engine.config'] ?? null);
    }
    if (class_exists(Tavaan\Engines\Fixture\FixtureEngine::class)) {
        $engines['engine.fixture'] = new Tavaan\Engines\Fixture\FixtureEngine(
            $engines['engine.file'] ?? new Tavaan\Engines\File\FileEngine(),
            $engines['engine.database'] ?? null,
            $engines['engine.transaction'] ?? null,
        );
    }
    if (class_exists(Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine::class)) {
        // گروه ۹: FileEngine PathGuard برای analyzeFile تزریق می‌شود.
        $engines['engine.static-analyzer'] = new Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine($engines['engine.file'] ?? null);
    }
    if (class_exists(Tavaan\Engines\CodeStyle\CodeStyleEngine::class)) {
        $engines['engine.code-style'] = new Tavaan\Engines\CodeStyle\CodeStyleEngine($engines['engine.file'] ?? null);
    }
    if (class_exists(Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine::class)) {
        $engines['engine.deprecation-guard'] = new Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine($engines['engine.file'] ?? null, $engines['engine.config'] ?? null);
    }
    if (class_exists(Tavaan\Engines\Debug\DebugEngine::class)) {
        // گروه ۹: Config دروازهٔ production (debug.enabled پیش‌فرض false).
        $engines['engine.debug'] = new Tavaan\Engines\Debug\DebugEngine($engines['engine.config'] ?? null);
    }
    if (class_exists(Tavaan\Engines\Profiler\ProfilerEngine::class)) {
        $engines['engine.profiler'] = new Tavaan\Engines\Profiler\ProfilerEngine($engines['engine.config'] ?? null);
    }
    if (class_exists(Tavaan\Engines\EventEmitter\EventEmitterEngine::class)) {
        // گروه ۹: on/off به EventBus واگذار می‌شود (اگر تزریق‌شده باشد).
        $engines['engine.event-emitter'] = new Tavaan\Engines\EventEmitter\EventEmitterEngine($engines['engine.event-bus'] ?? null);
    }
    if (class_exists(Tavaan\Engines\DomainEvent\DomainEventEngine::class)) {
        // گروه ۵b (DOC-FOLLOWUP-010 resolved): DomainEvent به EventStoreSink (آداپتور
        // روی EventStoreEngine) + SensitiveFieldRedactor تزریق می‌شود تا رخدادها
        // پس از redaction به EventStore سپرده شوند و payload حساس نشت نکند.
        $sink = ($engines['engine.event-store'] ?? null) instanceof Tavaan\Engines\EventStore\EventStoreEngine
            ? new Tavaan\Domain\EventStoreSink($engines['engine.event-store'])
            : null;
        $engines['engine.domain-event'] = new Tavaan\Engines\DomainEvent\DomainEventEngine(
            $sink,
            new Tavaan\Domain\SensitiveFieldRedactor(),
        );
    }
    if (class_exists(Tavaan\Engines\ValueObject\ValueObjectEngine::class)) {
        $engines['engine.value-object'] = new Tavaan\Engines\ValueObject\ValueObjectEngine();
    }
    if (class_exists(Tavaan\Engines\Deployment\DeploymentEngine::class)) {
        $engines['engine.deployment'] = new Tavaan\Engines\Deployment\DeploymentEngine();
    }

    // امنیت (گام ۵) — Hashing اول (Encryption از HKDF آن استفاده می‌کند).
    if (class_exists(Tavaan\Engines\Encryption\EncryptionEngine::class)) {
        $hashing = new Tavaan\Engines\Hashing\HashingEngine();
        $engines['engine.hashing'] = $hashing;
        $secret = new Tavaan\Engines\Secret\SecretEngine();
        // کلید سرور کپچا: ظرف از Secret تزریق می‌کند (نه وابستگی موتوری).
        $secret->set('captcha.secret', 'tavaan-stack-captcha-secret-' . bin2hex(random_bytes(8)));
        $engines['engine.secret'] = $secret;
        $engines['engine.encryption'] = new Tavaan\Engines\Encryption\EncryptionEngine($hashing);
        // کلید رمزنگاری را تنظیم می‌کنیم تا isHealthyCheck (key !== '') برقرار باشد؛
        // ظرف واقعی این کلید را از Config/Secret در بوت می‌گیرد.
        $engines['engine.encryption']->useKeyHex(str_repeat('ab', 32));
        $engines['engine.password'] = new Tavaan\Engines\Password\PasswordEngine();
        // گروه ۶b: Session اکنون Cache-backed با SessionConfig است.
        $cache = $engines['engine.cache'] ?? new Tavaan\Engines\CacheEngine();
        $session = new Tavaan\Engines\Session\SessionEngine(
            $cache,
            new Tavaan\Engines\Session\SessionConfig(),
        );
        $engines['engine.session'] = $session;
        // FileSessionDriver: File الزامی + Encryption اختیاری (رمزنگاری درجا با AAD=sessionId).
        $engines['engine.session.file-driver'] = new Tavaan\Engines\FileSessionDriver\FileSessionDriverEngine(
            $session,
            $engines['engine.file'] ?? new Tavaan\Engines\File\FileEngine(),
            $engines['engine.encryption'],
        );
        // Csrf: Session + Clock (تأیید TTL).
        $engines['engine.csrf'] = new Tavaan\Engines\Csrf\CsrfEngine(
            $session,
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
        );
        // RateLimit: Cache (clear() برای Auth پس از ورود موفق).
        $rateLimit = new Tavaan\Engines\RateLimit\RateLimitEngine($cache);
        $engines['engine.rate-limit'] = $rateLimit;
        // Auth: Password + Session + RateLimit + LockoutPolicy (قفل‌حساب + برابرسازی زمان).
        $auth = new Tavaan\Engines\Auth\AuthEngine(
            $engines['engine.password'],
            $session,
            $rateLimit,
            new Tavaan\Engines\Auth\LockoutPolicy(),
        );
        $engines['engine.auth'] = $auth;
        // RBAC: standalone (dep معکوس حذف شد — Auth از RBAC استفاده می‌کند، نه برعکس).
        $engines['engine.rbac'] = new Tavaan\Engines\Rbac\RbacEngine();
        $engines['engine.captcha'] = new Tavaan\Engines\Captcha\CaptchaEngine(
            $hashing,
            $engines['engine.clock'],
            $secret->required('captcha.secret'),
        );
        $engines['engine.honeypot'] = new Tavaan\Engines\Honeypot\HoneypotEngine();
        $engines['engine.audit'] = new Tavaan\Engines\Audit\AuditEngine(null);
        // SecurityMonitor: Config + Cache + Logger (آستانه/پنجره از پیکربندی).
        $engines['engine.security-monitor'] = new Tavaan\Engines\SecurityMonitor\SecurityMonitorEngine(
            $engines['engine.config'] ?? new Tavaan\Engines\Config(),
            $cache,
            null,
        );
    }
    if (class_exists(Tavaan\Coordination\RoleLevelCoordinator::class)) {
        $engines['coordinator.role-level'] = new Tavaan\Coordination\RoleLevelCoordinator(
            $engines['engine.rbac'],
        );
    }
    if (class_exists(Tavaan\Coordination\EventCoordinator::class)) {
        $engines['coordinator.event'] = new Tavaan\Coordination\EventCoordinator(
            $engines['engine.event-bus'] ?? new Tavaan\Engines\EventBus\EventBusEngine(),
            $engines['engine.event-dispatcher'] ?? new Tavaan\Engines\EventDispatcher\EventDispatcherEngine(
                new Tavaan\Engines\EventBus\EventBusEngine(),
                new Tavaan\Engines\EventStore\EventStoreEngine(),
            ),
        );
    }

    // رصدپذیری (گام ۶)
    if (class_exists(Tavaan\Engines\Logger\LoggerEngine::class)) {
        // گروه ۹: Logger اکنون Clock (قطعی) + File (PathGuard) + Redactor (رداکت)
        // تزریق می‌کند. Redactor هم‌نمونهٔ AuditTrail برای پنهان‌کردن بار حساس.
        $logger = new Tavaan\Engines\Logger\LoggerEngine(
            $engines['engine.clock'] ?? null,
            $engines['engine.file'] ?? null,
            new Tavaan\Engines\AuditTrail\Redactor(),
        );
        $engines['engine.logger'] = $logger;
        // گروه ۹: Metrics اکنون CacheEngine واقعی تزریق می‌کند (شمارندهٔ توزیع‌شده).
        $engines['engine.metrics'] = new Tavaan\Engines\Metrics\MetricsEngine(
            $engines['engine.cache'] ?? null,
            $engines['engine.clock'] ?? null,
        );
        $engines['engine.tracer'] = new Tavaan\Engines\Tracer\TracerEngine(
            $logger,
            $engines['engine.clock'] ?? null,
            $engines['engine.ulid'] ?? null,
        );
        // گروه ۶b: AuditTrail با Hashing + Clock + Logger + Audit + File + Redactor تزریق می‌شود.
        $engines['engine.audit-trail'] = new Tavaan\Engines\AuditTrail\AuditTrailEngine(
            $engines['engine.hashing'] ?? new Tavaan\Engines\Hashing\HashingEngine(),
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
            $logger,
            $engines['engine.audit'] ?? null,
            $engines['engine.file'] ?? null,
            new Tavaan\Engines\AuditTrail\Redactor(),
        );
    }

    // نمایش و اعتبارسنجی (گام ۷)
    if (class_exists(Tavaan\Engines\Validator\ValidatorEngine::class)) {
        $engines['engine.error-bag'] = new Tavaan\Engines\ErrorBag\ErrorBagEngine();
        $engines['engine.validator'] = new Tavaan\Engines\Validator\ValidatorEngine();
        $engines['engine.router'] = new Tavaan\Engines\Router\RouterEngine();
        $engines['engine.url-generator'] = new Tavaan\Engines\UrlGenerator\UrlGeneratorEngine($engines['engine.router']);
        // گروه ۷b: TemplateCompiler از FileEngine واقعی تزریق می‌کند (load با PathGuard).
        $stackFile = $engines['engine.file'] ?? new Tavaan\Engines\File\FileEngine();
        $engines['engine.template-compiler'] = new Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine($stackFile);
        $engines['engine.view'] = new Tavaan\Engines\View\ViewEngine($engines['engine.template-compiler'], $stackFile);
        $engines['engine.theme'] = new Tavaan\Engines\Theme\ThemeEngine($stackFile, $engines['engine.view']);
        // گروه ۷a: Asset از FileEngine واقعی تزریق می‌کند (نه nullable).
        $engines['engine.asset'] = new Tavaan\Engines\Asset\AssetEngine($stackFile);
        $engines['engine.view-composer'] = new Tavaan\Engines\ViewComposer\ViewComposerEngine();
        // گروه ۷b: FormBuilder از CsrfEngine واقعی تزریق می‌کند (auto-CSRF + نام _csrf_token).
        $stackCsrf = $engines['engine.csrf'] ?? new Tavaan\Engines\Csrf\CsrfEngine(
            $engines['engine.session'] ?? new Tavaan\Engines\Session\SessionEngine(
                new Tavaan\Engines\CacheEngine(),
                new Tavaan\Engines\Session\SessionConfig(),
            ),
            $engines['engine.clock'] ?? new Tavaan\Engines\Clock\ClockEngine(),
        );
        $engines['engine.form-builder'] = new Tavaan\Engines\FormBuilder\FormBuilderEngine($stackCsrf);
        // گروه ۷a: FlashMessages اکنون session-backed است (Session واقعی تزریق می‌شود).
        $flashSession = $engines['engine.session'] ?? new Tavaan\Engines\Session\SessionEngine(
            new Tavaan\Engines\CacheEngine(),
            new Tavaan\Engines\Session\SessionConfig(),
        );
        $engines['engine.flash-messages'] = new Tavaan\Engines\FlashMessages\FlashMessagesEngine($flashSession);
        // گروه ۷b: Translation از FileEngine تزریق می‌کند (loadFromFile + XSS escape).
        $engines['engine.translation'] = new Tavaan\Engines\Translation\TranslationEngine($stackFile);
        // گروه ۷b: TemplateHelper از Csrf (الزامی) + Url/Asset/Translation (helper facade) تزریق می‌کند.
        $engines['engine.template-helper'] = new Tavaan\Engines\TemplateHelper\TemplateHelperEngine(
            $stackCsrf,
            $engines['engine.url-generator'],
            $engines['engine.asset'],
            $engines['engine.translation'],
        );
        $engines['engine.localization'] = new Tavaan\Engines\Localization\LocalizationEngine();
        $engines['engine.middleware'] = new Tavaan\Engines\Middleware\MiddlewareEngine();
    }

    // ماندگاری و ORM (گام ۴)
    if (class_exists(Tavaan\Engines\Database\DatabaseEngine::class)) {
        $database = new Tavaan\Engines\Database\DatabaseEngine();
        $engines['engine.database'] = $database;
        $engines['engine.query-builder'] = new Tavaan\Engines\QueryBuilder\QueryBuilderEngine();
        $engines['engine.schema-builder'] = new Tavaan\Engines\SchemaBuilder\SchemaBuilderEngine($database);
        $engines['engine.transaction'] = new Tavaan\Engines\Transaction\TransactionEngine($database);
        $engines['engine.migration'] = new Tavaan\Engines\Migration\MigrationEngine($database, $engines['engine.transaction']);
        $engines['engine.connection-pool'] = new Tavaan\Engines\ConnectionPool\ConnectionPoolEngine($database);
        $engines['engine.seeder'] = new Tavaan\Engines\Seeder\SeederEngine($database);
        // S-1 (هم‌نمونه‌سازی نقشهٔ هویت): hydrator + identity-map پیش از OrmCore ثبت
        // می‌شوند تا OrmCore در سازندهٔ خود نمونه‌های اشتراکی واقعی را دریافت کند
        // (نه null → fallback تنبل). این تضم می‌کند که GenericRepositoryِ OrmCore
        // همان IdentityMapEngine ای را ببیند که UnitOfWorkEngine دریافت می‌کند،
        // تا applyEvictions پس از commit، کش OrmCore را نیز تخلیه کند (رفع stale read).
        $engines['engine.hydrator'] = new Tavaan\Engines\Hydrator\HydratorEngine();
        $engines['engine.identity-map'] = new Tavaan\Engines\IdentityMap\IdentityMapEngine();
        $engines['engine.orm-core'] = new Tavaan\Engines\OrmCore\OrmCoreEngine(
            $database,
            $engines['engine.hydrator'],
            $engines['engine.identity-map'],
        );
        $engines['engine.unit-of-work'] = new Tavaan\Engines\UnitOfWork\UnitOfWorkEngine(
            $engines['engine.transaction'],
            $engines['engine.identity-map'],
            $database,
            $engines['engine.query-builder'],
        );
        $engines['engine.relationship-manager'] = new Tavaan\Engines\RelationshipManager\RelationshipManagerEngine($engines['engine.orm-core']);
        $engines['engine.lazy-proxy'] = new Tavaan\Engines\LazyProxy\LazyProxyEngine();
        // گروه ۵b (DOC-FOLLOWUP-013): SoftDelete/Timestampable از ClockEngine، DomainEvent
        // از EventStoreSink + SensitiveFieldRedactor تزریق می‌شوند (سازنده‌ها nullable‌اند
        // → standalone-safe؛ اینجا اتصال واقعی stack برقرار می‌شود).
        $engines['engine.soft-delete'] = new Tavaan\Engines\SoftDelete\SoftDeleteEngine($engines['engine.clock'] ?? null);
        $engines['engine.timestampable'] = new Tavaan\Engines\Timestampable\TimestampableEngine($engines['engine.clock'] ?? null);
        $engines['engine.collection'] = new Tavaan\Engines\Collection\CollectionEngine();
        $engines['engine.pagination'] = new Tavaan\Engines\Pagination\PaginationEngine();
        $engines['engine.dto'] = new Tavaan\Engines\Dto\DtoEngine();
        $engines['engine.entity-factory'] = new Tavaan\Engines\EntityFactory\EntityFactoryEngine($engines['engine.hydrator']);
        $engines['engine.repository'] = new Tavaan\Engines\Repository\RepositoryEngine($engines['engine.orm-core']);
    }

    // هماهنگ‌کننده‌های گام ۱۰ — نیازمند نقشهٔ کامل موتورها (در پایان ساخت)
    if (class_exists(Tavaan\Coordination\ArchitectureCoordinator::class)) {
        $engines['coordinator.architecture'] = new Tavaan\Coordination\ArchitectureCoordinator($engines);
    }
    if (class_exists(Tavaan\Coordination\ServiceCoordinator::class)) {
        $engines['coordinator.service'] = new Tavaan\Coordination\ServiceCoordinator();
    }
    if (class_exists(Tavaan\Coordination\ManifestCoordinator::class)) {
        $engines['coordinator.manifest'] = new Tavaan\Coordination\ManifestCoordinator($engines);
    }
    if (class_exists(Tavaan\Coordination\ResourceCoordinator::class)) {
        $engines['coordinator.resource'] = new Tavaan\Coordination\ResourceCoordinator();
    }
    if (class_exists(Tavaan\Coordination\RuntimeCoordinator::class)) {
        $engines['coordinator.runtime'] = new Tavaan\Coordination\RuntimeCoordinator($engines);
    }

    return $engines;
}
