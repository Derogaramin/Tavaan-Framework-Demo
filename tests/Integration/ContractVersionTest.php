<?php

declare(strict_types=1);

use Tavaan\Core\Exception\ContractMismatchException;
use Tavaan\Core\Kernel\ContractResolver;
use Tavaan\Tests\TestRunner;

/**
 * تست یکپارچگی گام ۰ — بنیان Core:
 * ۱) contracts.lock.json معتبر و شامل قراردادهای پایه.
 * ۲) ContractResolver نسخه‌ها را می‌خواند و تطبیق می‌دهد (سازگار/ناسازگار).
 * ۳) Shim BC: قراردادهای legacy با Core یکسان حل می‌شوند.
 * ۴) ثابت TAVAAN_KERNEL_ACTIVE برای بی‌اثری init.php تعریف شده.
 */

return static function (TestRunner $t): void {
    $lockPath = dirname(__DIR__, 2) . '/contracts.lock.json';

    // ۱) قفل قراردادها معتبر و کامل
    $t->run('contracts.lock.json معتبر و شامل قراردادهای پایهٔ شش‌گانه است', function () use ($t, $lockPath): void {
        $t->assertTrue(is_file($lockPath));
        $json = json_decode((string) file_get_contents($lockPath), true);
        $t->assertTrue(is_array($json));
        $contracts = $json['contracts'] ?? [];
        foreach (['EngineContract', 'ModuleContract', 'PluginContract', 'ServiceContract', 'ThemeContract', 'KitContract'] as $base) {
            $fqcn = 'Tavaan\\Core\\Contracts\\' . $base;
            $t->assertTrue(isset($contracts[$fqcn]), "قرارداد {$fqcn} باید در قفل باشد");
        }
    });

    // ۲) ContractResolver
    $t->run('ContractResolver نسخهٔ قفل را می‌خواند و تطبیق می‌دهد', function () use ($t, $lockPath): void {
        $r = new ContractResolver($lockPath);
        $t->assertSame('2.0.0', $r->lockedVersion('Tavaan\\Core\\Contracts\\EngineContract'));
        $t->assertNull($r->lockedVersion('Tavaan\\Core\\Contracts\\Nonexistent'));

        // سازگار: ^2.0 با 2.0.0
        $r->assert('Tavaan\\Core\\Contracts\\EngineContract', '^2.0');

        // ناسازگار: ^1.0 با 2.0.0 → ContractMismatchException
        $t->expectException(ContractMismatchException::class, static function () use ($r): void {
            $r->assert('Tavaan\\Core\\Contracts\\EngineContract', '^1.0');
        });
    });

    // ۳) Shim BC — legacy و Core یک موجودیت‌اند
    $t->run('Shim BC: قرارداد legacy با Core یکسان حل می‌شود', function () use ($t): void {
        require_once dirname(__DIR__, 2) . '/bootstrap.php';
        $legacy = new ReflectionClass('Tavaan\\Contracts\\EngineContract');
        $core = new ReflectionClass('Tavaan\\Core\\Contracts\\EngineContract');
        $t->assertSame($core->getName(), $legacy->getName());
        // Manifest یک final readonly class است (نه interface) → class_exists
        $t->assertTrue(class_exists('Tavaan\\Contracts\\Manifest', true));
        $t->assertTrue(class_exists('Tavaan\\Core\\Contracts\\Manifest', true));
        // Type0101 یک interface است
        $t->assertTrue(interface_exists('Tavaan\\Contracts\\Type0101LifecycleContract', true));
        $t->assertTrue(interface_exists('Tavaan\\Core\\Contracts\\Type0101LifecycleContract', true));
    });

    // ۴) ثابت زمینهٔ فریمورک
    $t->run('TAVAAN_KERNEL_ACTIVE برای بی‌اثری init.php تعریف و true است', function () use ($t): void {
        $t->assertTrue(\defined('TAVAAN_KERNEL_ACTIVE'));
        $t->assertTrue(\TAVAAN_KERNEL_ACTIVE === true);
    });
};
