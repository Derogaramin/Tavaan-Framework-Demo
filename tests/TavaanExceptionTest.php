<?php

declare(strict_types=1);

use Tavaan\Exception\AccessException;
use Tavaan\Exception\AutoloaderException;
use Tavaan\Exception\BootstrapException;
use Tavaan\Exception\CliException;
use Tavaan\Exception\CompatibilityException;
use Tavaan\Exception\ConfigurationException;
use Tavaan\Exception\ContainerException;
use Tavaan\Exception\ContentManagementException;
use Tavaan\Exception\CoordinatorException;
use Tavaan\Exception\DeploymentException;
use Tavaan\Exception\DeprecationException;
use Tavaan\Exception\DomainException;
use Tavaan\Exception\ECommerceException;
use Tavaan\Exception\EngineException;
use Tavaan\Exception\EventException;
use Tavaan\Exception\InfrastructureException;
use Tavaan\Exception\InstallationException;
use Tavaan\Exception\IntegrationException;
use Tavaan\Exception\KitException;
use Tavaan\Exception\LayerException;
use Tavaan\Exception\ManifestException;
use Tavaan\Exception\MediaLibraryException;
use Tavaan\Exception\ModuleException;
use Tavaan\Exception\PhaseException;
use Tavaan\Exception\PluginException;
use Tavaan\Exception\PersianFirstException;
use Tavaan\Exception\ResourceException;
use Tavaan\Exception\RollbackException;
use Tavaan\Exception\ServiceException;
use Tavaan\Exception\SecurityException;
use Tavaan\Exception\TestException as TavaanTestException;
use Tavaan\Exception\ThemeException;
use Tavaan\Exception\TavaanException;
use Tavaan\Exception\UpgradeException;
use Tavaan\Exception\ValidationException;
use Tavaan\Exception\ValidationRuleException;
use Tavaan\Exception\VersionException;
use Tavaan\Exception\WorkerException;
use Tavaan\Exception\Manifest\Conflict;
use Tavaan\Exception\Manifest\Invalid;
use Tavaan\Exception\Manifest\NotFound;
use Tavaan\Exception\Manifest\Schema;
use Tavaan\Exception\Manifest\Version as ManifestVersion;
use Tavaan\Tests\TestRunner;

/**
 * تست سلسله‌مراتب استثنا — DoD گام ۱، معیار ۱:
 * «ریشهٔ TavaanException و سلسله‌مراتب استثنا تعریف و تست شده».
 */

return static function (TestRunner $t): void {
    $categories = [
        DomainException::class, InfrastructureException::class, ValidationException::class,
        AccessException::class, ConfigurationException::class, ManifestException::class,
        LayerException::class, PhaseException::class, EngineException::class,
        ModuleException::class, PluginException::class, ServiceException::class,
        ThemeException::class, KitException::class, CoordinatorException::class,
        ContainerException::class, AutoloaderException::class, EventException::class,
        SecurityException::class, PersianFirstException::class, CliException::class,
        WorkerException::class, BootstrapException::class, TavaanTestException::class,
        DeprecationException::class, CompatibilityException::class, ResourceException::class,
        InstallationException::class, RollbackException::class, UpgradeException::class,
        VersionException::class, ValidationRuleException::class, IntegrationException::class,
        DeploymentException::class, ContentManagementException::class, ECommerceException::class,
        MediaLibraryException::class,
    ];

    // ۱) همهٔ دسته‌ها از ریشهٔ TavaanException ارث می‌برند
    $t->run('همهٔ ۳۷ دسته از TavaanException ارث می‌برند', function () use ($t, $categories): void {
        foreach ($categories as $cat) {
            $t->assertTrue(
                is_subclass_of($cat, TavaanException::class),
                "{$cat} باید از TavaanException ارث ببرد",
            );
        }
    });

    // ۲) کدهای عددی یکتا هستند
    $t->run('کدهای عددی همهٔ دسته‌ها یکتا هستند', function () use ($t, $categories): void {
        $codes = array_map(static fn (string $c): int => $c::code(), $categories);
        $t->assertSame(count($codes), count(array_unique($codes)), 'کد تکراری در دسته‌های استثنا');
    });

    // ۳) MESSAGE_ID یکتا و غیرخالی است
    $t->run('شناسهٔ پیام (MESSAGE_ID) همهٔ دسته‌ها یکتا و غیرخالی است', function () use ($t, $categories): void {
        $ids = [];
        foreach ($categories as $cat) {
            $id = $cat::MESSAGE_ID;
            $t->assertTrue($id !== '', "MESSAGE_ID خالی در {$cat}");
            $ids[] = $id;
        }
        $t->assertSame(count($ids), count(array_unique($ids)), 'MESSAGE_ID تکراری');
    });

    // ۴) پیام پیش‌فرض دوزبانه است (فارسی + انگلیسی)
    $t->run('پیام پیش‌فرض دوزبانه است', function () use ($t): void {
        $msg = DomainException::defaultMessage();
        $t->assertTrue($msg !== '', 'پیام پیش‌فرض خالی است');
        $t->assertTrue(
            preg_match('/[\x{0600}-\x{06FF}]/u', $msg) === 1,
            'بخش فارسی پیام پیش‌فرض یافت نشد',
        );
        $t->assertTrue(
            preg_match('/[a-zA-Z]/', $msg) === 1,
            'بخش انگلیسی پیام پیش‌فرض یافت نشد',
        );
    });

    // ۵) برگه‌های Manifest ارث‌بری و final بودن + بازهٔ کد 6000
    $t->run('برگه‌های ManifestException نهایی و در بازهٔ کد 6000 هستند', function () use ($t): void {
        $leaves = [NotFound::class, Invalid::class, Schema::class, Conflict::class, ManifestVersion::class];
        foreach ($leaves as $leaf) {
            $t->assertTrue(is_subclass_of($leaf, ManifestException::class), "{$leaf} باید از ManifestException ارث ببرد");
            $reflection = new ReflectionClass($leaf);
            $t->assertTrue($reflection->isFinal(), "برگهٔ {$leaf} باید final باشد (قاعدهٔ تاکسونومی)");
            $t->assertTrue($leaf::code() >= 6000 && $leaf::code() <= 6999, "کد {$leaf::code()} خارج از بازهٔ 6000");
        }
    });

    // ۶) raise() استثنای درست با زمینهٔ درست پرتاب می‌کند
    $t->run('کارخانهٔ raise() استثنای درست با زمینهٔ درست پرتاب می‌کند', function () use ($t): void {
        $e = $t->expectException(
            ValidationException::class,
            static fn (): never => ValidationException::raise('ورودی نامعتبر', ['field' => 'email']),
        );
        $t->assertSame('ورودی نامعتبر', $e->getMessage());
        $t->assertSame(['field' => 'email'], $e->context());
        $t->assertSame(ValidationException::code(), $e->getCode());
        $t->assertSame(ValidationException::MESSAGE_ID, $e->messageId());
    });

    // ۷) پیام خالی به پیام پیش‌فرض دوزبانه تبدیل می‌شود
    $t->run('پیام خالی به پیام پیش‌فرض دوزبانه تبدیل می‌شود', function () use ($t): void {
        $e = new NotFound();
        $t->assertSame(NotFound::defaultMessage(), $e->getMessage());
        $t->assertTrue(mb_strlen($e->getMessage()) > 10);
    });

    // ۸) زنجیرهٔ استثنا حفظ می‌شود (previous)
    $t->run('زنجیرهٔ استثنا (previous) حفظ می‌شود', function () use ($t): void {
        $root = new \RuntimeException('خطای خام درایور');
        try {
            InfrastructureException::raise('خطای ترجمه‌شده', [], $root);
            $t->assertTrue(false, 'raise() باید استثنا پرتاب کند');
        } catch (InfrastructureException $wrapped) {
            $t->assertSame($root, $wrapped->getPrevious(), 'خطای خام باید به‌عنوان previous حفظ شود');
            $t->assertSame('خطای ترجمه‌شده', $wrapped->getMessage());
        }
    });
};
