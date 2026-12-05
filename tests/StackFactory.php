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
        $engines['engine.string'] = new Tavaan\Engines\Utility\StringEngine();
        $engines['engine.array'] = new Tavaan\Engines\Utility\ArrayEngine();
        $engines['engine.number'] = new Tavaan\Engines\Utility\NumberEngine();
        $engines['engine.json'] = new Tavaan\Engines\Utility\JsonEngine();
        $engines['engine.xml'] = new Tavaan\Engines\Utility\XmlEngine();
        $engines['engine.math'] = new Tavaan\Engines\Utility\MathEngine();
        $clock = new Tavaan\Engines\Utility\ClockEngine();
        $engines['engine.clock'] = $clock;
        $engines['engine.date'] = new Tavaan\Engines\Utility\DateEngine();
    }

    // IO (گام ۳) + درخواست/پاسخ (وابستگی کوکی)
    if (class_exists(Tavaan\Engines\Io\FileEngine::class)) {
        $file = new Tavaan\Engines\Io\FileEngine();
        $engines['engine.file'] = $file;
        $engines['engine.stream'] = new Tavaan\Engines\Io\StreamEngine($file);
        $engines['engine.http-client'] = new Tavaan\Engines\Io\HttpClientEngine();
        $engines['engine.process'] = new Tavaan\Engines\Io\ProcessEngine();
        $engines['engine.archive'] = new Tavaan\Engines\Io\ArchiveEngine($file);
        $engines['engine.image'] = new Tavaan\Engines\Io\ImageEngine();
        $engines['engine.upload'] = new Tavaan\Engines\Io\UploadEngine($file);
        $engines['engine.slug'] = new Tavaan\Engines\Io\SlugEngine();
        $engines['engine.url'] = new Tavaan\Engines\Io\UrlEngine();
        $engines['engine.uuid'] = new Tavaan\Engines\Uuid\UuidEngine();
        $engines['engine.ulid'] = new Tavaan\Engines\Io\UlidEngine();
        $engines['engine.request'] = new Tavaan\Engines\Presentation\RequestEngine();
        $engines['engine.response'] = new Tavaan\Engines\Presentation\ResponseEngine();
        $engines['engine.cookie'] = new Tavaan\Engines\Io\CookieEngine();
    }

    // حافظهٔ نهان + درایورها (گام ۸) — زنجیرهٔ Memory→File با fallback در StackFactory
    if (class_exists(Tavaan\Engines\CacheEngine::class)) {
        $cacheDrivers = [];
        if (class_exists(Tavaan\Engines\Cache\MemoryCacheDriverEngine::class)) {
            $mem = new Tavaan\Engines\Cache\MemoryCacheDriverEngine();
            $engines['engine.cache.memory'] = $mem;
            $cacheDrivers[] = $mem;
        }
        if (class_exists(Tavaan\Engines\Cache\FileCacheDriverEngine::class)) {
            $fc = new Tavaan\Engines\Cache\FileCacheDriverEngine($engines['engine.file'] ?? null);
            $engines['engine.cache.file'] = $fc;
            $cacheDrivers[] = $fc;
        }
        if (class_exists(Tavaan\Engines\Cache\ApcuCacheDriverEngine::class)) {
            $engines['engine.cache.apcu'] = new Tavaan\Engines\Cache\ApcuCacheDriverEngine();
        }
        if (class_exists(Tavaan\Engines\Cache\RedisCacheDriverEngine::class)) {
            $engines['engine.cache.redis'] = new Tavaan\Engines\Cache\RedisCacheDriverEngine();
        }
        $engines['engine.cache'] = new Tavaan\Engines\CacheEngine(...$cacheDrivers);
    }

    // صف و کارگر (گام ۸)
    if (class_exists(Tavaan\Engines\Queue\QueueEngine::class)) {
        $engines['engine.queue'] = new Tavaan\Engines\Queue\QueueEngine();
    }
    if (class_exists(Tavaan\Engines\Queue\WorkerEngine::class)) {
        $engines['engine.worker'] = new Tavaan\Engines\Queue\WorkerEngine();
    }
    if (class_exists(Tavaan\Engines\Queue\SchedulerEngine::class)) {
        $engines['engine.scheduler'] = new Tavaan\Engines\Queue\SchedulerEngine();
    }
    if (class_exists(Tavaan\Engines\Queue\OutboxEngine::class)) {
        $engines['engine.outbox'] = new Tavaan\Engines\Queue\OutboxEngine();
    }

    // موتورهای رویداد (گام ۸)
    if (class_exists(Tavaan\Engines\Event\EventStoreEngine::class)) {
        $engines['engine.event-store'] = new Tavaan\Engines\Event\EventStoreEngine();
    }
    if (class_exists(Tavaan\Engines\Event\EventBusEngine::class)) {
        $engines['engine.event-bus'] = new Tavaan\Engines\Event\EventBusEngine();
    }
    if (class_exists(Tavaan\Engines\Event\EventDispatcherEngine::class)) {
        $engines['engine.event-dispatcher'] = new Tavaan\Engines\Event\EventDispatcherEngine(
            $engines['engine.event-bus'] ?? new Tavaan\Engines\Event\EventBusEngine(),
            $engines['engine.event-store'] ?? new Tavaan\Engines\Event\EventStoreEngine(),
        );
    }

    // موتورهای فارسی‌محور (گام ۹)
    if (class_exists(Tavaan\Engines\Persian\PersianNumberEngine::class)) {
        $engines['engine.persian-number'] = new Tavaan\Engines\Persian\PersianNumberEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianStringEngine::class)) {
        $engines['engine.persian-string'] = new Tavaan\Engines\Persian\PersianStringEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianDateEngine::class)) {
        $engines['engine.persian-date'] = new Tavaan\Engines\Persian\PersianDateEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianValidationEngine::class)) {
        $engines['engine.persian-validation'] = new Tavaan\Engines\Persian\PersianValidationEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianPaymentEngine::class)) {
        $engines['engine.persian-payment'] = new Tavaan\Engines\Persian\PersianPaymentEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianSmsEngine::class)) {
        $engines['engine.persian-sms'] = new Tavaan\Engines\Persian\PersianSmsEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianPostEngine::class)) {
        $engines['engine.persian-post'] = new Tavaan\Engines\Persian\PersianPostEngine();
    }
    if (class_exists(Tavaan\Engines\Persian\PersianAddressEngine::class)) {
        $engines['engine.persian-address'] = new Tavaan\Engines\Persian\PersianAddressEngine(
            $engines['engine.persian-validation'] ?? null,
        );
    }

    // سرور و یکپارچه‌سازی (گام ۱۰)
    if (class_exists(Tavaan\Engines\Integration\IntegrationWebhookEngine::class)) {
        $engines['engine.webhook'] = new Tavaan\Engines\Integration\IntegrationWebhookEngine();
    }
    if (class_exists(Tavaan\Engines\Server\ServerPortEngine::class)) {
        $engines['engine.server-port'] = new Tavaan\Engines\Server\ServerPortEngine();
    }
    if (class_exists(Tavaan\Engines\Server\PreloadEngine::class)) {
        $engines['engine.preload'] = new Tavaan\Engines\Server\PreloadEngine();
    }
    if (class_exists(Tavaan\Engines\Server\CliEngine::class)) {
        $engines['engine.cli'] = new Tavaan\Engines\Server\CliEngine();
    }

    // تست، کیفیت، دیباگ، دامنه، استقرار (گام ۱۱)
    if (class_exists(Tavaan\Engines\Testing\TestRunnerEngine::class)) {
        $engines['engine.test-runner'] = new Tavaan\Engines\Testing\TestRunnerEngine();
    }
    if (class_exists(Tavaan\Engines\Testing\AssertionEngine::class)) {
        $engines['engine.assertion'] = new Tavaan\Engines\Testing\AssertionEngine();
    }
    if (class_exists(Tavaan\Engines\Testing\MockEngine::class)) {
        $engines['engine.mock'] = new Tavaan\Engines\Testing\MockEngine();
    }
    if (class_exists(Tavaan\Engines\Testing\FixtureEngine::class)) {
        $engines['engine.fixture'] = new Tavaan\Engines\Testing\FixtureEngine();
    }
    if (class_exists(Tavaan\Engines\Quality\StaticAnalyzerEngine::class)) {
        $engines['engine.static-analyzer'] = new Tavaan\Engines\Quality\StaticAnalyzerEngine();
    }
    if (class_exists(Tavaan\Engines\Quality\CodeStyleEngine::class)) {
        $engines['engine.code-style'] = new Tavaan\Engines\Quality\CodeStyleEngine();
    }
    if (class_exists(Tavaan\Engines\Quality\DeprecationGuardEngine::class)) {
        $engines['engine.deprecation-guard'] = new Tavaan\Engines\Quality\DeprecationGuardEngine();
    }
    if (class_exists(Tavaan\Engines\Debug\DebugEngine::class)) {
        $engines['engine.debug'] = new Tavaan\Engines\Debug\DebugEngine();
    }
    if (class_exists(Tavaan\Engines\Debug\ProfilerEngine::class)) {
        $engines['engine.profiler'] = new Tavaan\Engines\Debug\ProfilerEngine();
    }
    if (class_exists(Tavaan\Engines\Debug\EventEmitterEngine::class)) {
        $engines['engine.event-emitter'] = new Tavaan\Engines\Debug\EventEmitterEngine();
    }
    if (class_exists(Tavaan\Engines\Domain\DomainEventEngine::class)) {
        $engines['engine.domain-event'] = new Tavaan\Engines\Domain\DomainEventEngine();
    }
    if (class_exists(Tavaan\Engines\Domain\ValueObjectEngine::class)) {
        $engines['engine.value-object'] = new Tavaan\Engines\Domain\ValueObjectEngine();
    }
    if (class_exists(Tavaan\Engines\Devops\DeploymentEngine::class)) {
        $engines['engine.deployment'] = new Tavaan\Engines\Devops\DeploymentEngine();
    }

    // امنیت (گام ۵)
    if (class_exists(Tavaan\Engines\Security\EncryptionEngine::class)) {
        $engines['engine.encryption'] = new Tavaan\Engines\Security\EncryptionEngine();
        $engines['engine.hashing'] = new Tavaan\Engines\Security\HashingEngine();
        $engines['engine.password'] = new Tavaan\Engines\Security\PasswordEngine();
        $engines['engine.secret'] = new Tavaan\Engines\Security\SecretEngine();
        $session = new Tavaan\Engines\Security\SessionEngine();
        $engines['engine.session'] = $session;
        $engines['engine.session.file-driver'] = new Tavaan\Engines\Security\FileSessionDriverEngine(
            $session,
            $engines['engine.file'] ?? null,
        );
        $engines['engine.csrf'] = new Tavaan\Engines\Security\CsrfEngine($session);
        $auth = new Tavaan\Engines\Security\AuthEngine(
            $engines['engine.password'],
            $session,
        );
        $engines['engine.auth'] = $auth;
        $engines['engine.rbac'] = new Tavaan\Engines\Security\RbacEngine($auth);
        $engines['engine.rate-limit'] = new Tavaan\Engines\Security\RateLimitEngine($engines['engine.cache']);
        $engines['engine.captcha'] = new Tavaan\Engines\Security\CaptchaEngine($engines['engine.hashing']);
        $engines['engine.honeypot'] = new Tavaan\Engines\Security\HoneypotEngine();
        $engines['engine.audit'] = new Tavaan\Engines\Security\AuditEngine(null);
        $engines['engine.security-monitor'] = new Tavaan\Engines\Security\SecurityMonitorEngine();
    }
    if (class_exists(Tavaan\Coordination\RoleLevelCoordinator::class)) {
        $engines['coordinator.role-level'] = new Tavaan\Coordination\RoleLevelCoordinator(
            $engines['engine.rbac'],
        );
    }
    if (class_exists(Tavaan\Coordination\EventCoordinator::class)) {
        $engines['coordinator.event'] = new Tavaan\Coordination\EventCoordinator(
            $engines['engine.event-bus'] ?? new Tavaan\Engines\Event\EventBusEngine(),
            $engines['engine.event-dispatcher'] ?? new Tavaan\Engines\Event\EventDispatcherEngine(
                new Tavaan\Engines\Event\EventBusEngine(),
                new Tavaan\Engines\Event\EventStoreEngine(),
            ),
        );
    }

    // رصدپذیری (گام ۶)
    if (class_exists(Tavaan\Engines\Observability\LoggerEngine::class)) {
        $logger = new Tavaan\Engines\Observability\LoggerEngine($engines['engine.file'] ?? null);
        $engines['engine.logger'] = $logger;
        $engines['engine.metrics'] = new Tavaan\Engines\Observability\MetricsEngine();
        $engines['engine.tracer'] = new Tavaan\Engines\Observability\TracerEngine();
        $engines['engine.audit-trail'] = new Tavaan\Engines\Observability\AuditTrailEngine();
    }

    // نمایش و اعتبارسنجی (گام ۷)
    if (class_exists(Tavaan\Engines\Presentation\ValidatorEngine::class)) {
        $engines['engine.error-bag'] = new Tavaan\Engines\Presentation\ErrorBagEngine();
        $engines['engine.validator'] = new Tavaan\Engines\Presentation\ValidatorEngine();
        $engines['engine.router'] = new Tavaan\Engines\Presentation\RouterEngine();
        $engines['engine.url-generator'] = new Tavaan\Engines\Presentation\UrlGeneratorEngine($engines['engine.router']);
        $engines['engine.template-compiler'] = new Tavaan\Engines\Presentation\TemplateCompilerEngine();
        $engines['engine.view'] = new Tavaan\Engines\Presentation\ViewEngine($engines['engine.template-compiler']);
        $engines['engine.theme'] = new Tavaan\Engines\Presentation\ThemeEngine();
        $engines['engine.asset'] = new Tavaan\Engines\Presentation\AssetEngine($engines['engine.file'] ?? null);
        $engines['engine.view-composer'] = new Tavaan\Engines\Presentation\ViewComposerEngine();
        $engines['engine.form-builder'] = new Tavaan\Engines\Presentation\FormBuilderEngine();
        $engines['engine.flash-messages'] = new Tavaan\Engines\Presentation\FlashMessagesEngine();
        $engines['engine.template-helper'] = new Tavaan\Engines\Presentation\TemplateHelperEngine();
        $engines['engine.localization'] = new Tavaan\Engines\Presentation\LocalizationEngine();
        $engines['engine.translation'] = new Tavaan\Engines\Presentation\TranslationEngine();
        $engines['engine.middleware'] = new Tavaan\Engines\Presentation\MiddlewareEngine();
    }

    // ماندگاری و ORM (گام ۴)
    if (class_exists(Tavaan\Engines\Persistence\DatabaseEngine::class)) {
        $database = new Tavaan\Engines\Persistence\DatabaseEngine();
        $engines['engine.database'] = $database;
        $engines['engine.query-builder'] = new Tavaan\Engines\Persistence\QueryBuilderEngine();
        $engines['engine.schema-builder'] = new Tavaan\Engines\Persistence\SchemaBuilderEngine($database);
        $engines['engine.transaction'] = new Tavaan\Engines\Persistence\TransactionEngine($database);
        $engines['engine.migration'] = new Tavaan\Engines\Persistence\MigrationEngine($database);
        $engines['engine.connection-pool'] = new Tavaan\Engines\Persistence\ConnectionPoolEngine();
        $engines['engine.seeder'] = new Tavaan\Engines\Persistence\SeederEngine($database);
        $engines['engine.orm-core'] = new Tavaan\Engines\Orm\OrmCoreEngine($database);
        $engines['engine.hydrator'] = new Tavaan\Engines\Orm\HydratorEngine();
        $engines['engine.identity-map'] = new Tavaan\Engines\Orm\IdentityMapEngine();
        $engines['engine.unit-of-work'] = new Tavaan\Engines\Orm\UnitOfWorkEngine(
            $engines['engine.transaction'],
            $engines['engine.identity-map'],
        );
        $engines['engine.relationship-manager'] = new Tavaan\Engines\Orm\RelationshipManagerEngine($engines['engine.orm-core']);
        $engines['engine.lazy-proxy'] = new Tavaan\Engines\Orm\LazyProxyEngine();
        $engines['engine.soft-delete'] = new Tavaan\Engines\Orm\SoftDeleteEngine();
        $engines['engine.timestampable'] = new Tavaan\Engines\Orm\TimestampableEngine();
        $engines['engine.collection'] = new Tavaan\Engines\Orm\CollectionEngine();
        $engines['engine.pagination'] = new Tavaan\Engines\Orm\PaginationEngine();
        $engines['engine.dto'] = new Tavaan\Engines\Orm\DtoEngine();
        $engines['engine.entity-factory'] = new Tavaan\Engines\Orm\EntityFactoryEngine();
        $engines['engine.repository'] = new Tavaan\Engines\Persistence\RepositoryEngine($engines['engine.orm-core']);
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
