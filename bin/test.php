<?php

declare(strict_types=1);

/**
 * دروازهٔ تست بومی Tavaan — اجرای همهٔ تست‌های گام ۱ (Foundation).
 * مصرف: php bin/test.php  →  کد خروج ۰ = سبز، ۱ = قرمز.
 */

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/TestRunner.php';
require __DIR__ . '/../tests/StackFactory.php';
require __DIR__ . '/../tests/DemoSeeder.php';

use Tavaan\Tests\TestRunner;

$runner = new TestRunner();

// ترتیب قدم‌های اتمیک گام‌ها: گام ۱ (Foundation) سپس گام ۲ (Kernel)
$suites = [
    'TavaanExceptionTest'  => __DIR__ . '/../tests/TavaanExceptionTest.php',
    'ContractsTest'        => __DIR__ . '/../tests/ContractsTest.php',
    'ManifestCheckTest'    => __DIR__ . '/../tests/ManifestCheckTest.php',
    'VersionTest'          => __DIR__ . '/../tests/VersionTest.php',
    'IoEnginesTest'        => __DIR__ . '/../tests/IoEnginesTest.php',
    'PersistenceOrmTest'   => __DIR__ . '/../tests/PersistenceOrmTest.php',
    'SecurityEnginesTest'  => __DIR__ . '/../tests/SecurityEnginesTest.php',
    'ObservabilityEnginesTest' => __DIR__ . '/../tests/ObservabilityEnginesTest.php',
    'PresentationTest'     => __DIR__ . '/../tests/PresentationTest.php',
    'KernelEnginesTest'    => __DIR__ . '/../tests/KernelEnginesTest.php',
    'UtilityEnginesTest'   => __DIR__ . '/../tests/UtilityEnginesTest.php',
    'KernelBootTest'       => __DIR__ . '/../tests/KernelBootTest.php',
    'CacheQueueEventTest'  => __DIR__ . '/../tests/CacheQueueEventTest.php',
    'PersianEnginesTest'   => __DIR__ . '/../tests/PersianEnginesTest.php',
    'OrchestrationEnginesTest' => __DIR__ . '/../tests/OrchestrationEnginesTest.php',
    'QualityEnginesTest'   => __DIR__ . '/../tests/QualityEnginesTest.php',
    'EcosystemTest'        => __DIR__ . '/../tests/EcosystemTest.php',
    'AlignmentTest'        => __DIR__ . '/../tests/AlignmentTest.php',
    'ContractVersionTest'  => __DIR__ . '/../tests/Integration/ContractVersionTest.php',
    'StandaloneInitTest'   => __DIR__ . '/../tests/Integration/StandaloneInitTest.php',
    'ErrorHandlerUnitTest' => __DIR__ . '/../src/Engines/errorhandler/tests/ErrorHandlerTest.php',
    'ErrorHandlerInitTest' => __DIR__ . '/../src/Engines/errorhandler/tests/InitTest.php',
    'BlogUnitTest'         => __DIR__ . '/../app/Modules/blog/tests/BlogTest.php',
    'PaymentGatewayUnitTest' => __DIR__ . '/../app/Services/payment-gateway/tests/PaymentGatewayTest.php',
    'RouterAttributeScannerUnitTest' => __DIR__ . '/../app/Plugins/router-attribute-scanner/tests/RouterAttributeScannerTest.php',
    'OfficialThemeUnitTest' => __DIR__ . '/../app/Themes/official/tests/OfficialTest.php',
    'CmsKitUnitTest'       => __DIR__ . '/../app/Kits/cms-kit/tests/CmsKitTest.php',
    'UuidUnitTest'         => __DIR__ . '/../src/Engines/uuid/tests/UuidTest.php',
    'ClockUnitTest'        => __DIR__ . '/../src/Engines/clock/tests/ClockEngineTest.php',
    'ClockInitTest'        => __DIR__ . '/../src/Engines/clock/tests/InitTest.php',
    'MathUnitTest'         => __DIR__ . '/../src/Engines/math/tests/MathEngineTest.php',
    'MathInitTest'         => __DIR__ . '/../src/Engines/math/tests/InitTest.php',
    'BlogCmsBridgeTest'    => __DIR__ . '/../app/Modules/blog/tests/BlogCmsBridgeTest.php',
    'CmsBlockAdapterTest'  => __DIR__ . '/../app/Themes/official/tests/CmsBlockAdapterTest.php',
    'DemoSeedTest'         => __DIR__ . '/../tests/DemoSeedTest.php',
    'JsonUnitTest'         => __DIR__ . '/../src/Engines/json/tests/JsonEngineTest.php',
    'JsonInitTest'         => __DIR__ . '/../src/Engines/json/tests/InitTest.php',
    'NumberUnitTest'       => __DIR__ . '/../src/Engines/number/tests/NumberEngineTest.php',
    'NumberInitTest'       => __DIR__ . '/../src/Engines/number/tests/InitTest.php',
    'DateUnitTest'         => __DIR__ . '/../src/Engines/date/tests/DateEngineTest.php',
    'DateInitTest'         => __DIR__ . '/../src/Engines/date/tests/InitTest.php',
    'XmlUnitTest'          => __DIR__ . '/../src/Engines/xml/tests/XmlEngineTest.php',
    'XmlInitTest'          => __DIR__ . '/../src/Engines/xml/tests/InitTest.php',
    'RouteRegistrarTest'   => __DIR__ . '/../app/Plugins/router-attribute-scanner/tests/RouteRegistrarTest.php',
    'ViewRendererTest'     => __DIR__ . '/../app/Themes/official/tests/ViewRendererTest.php',
];

foreach ($suites as $suiteFile) {
    $suite = require $suiteFile;
    if ($suite instanceof Closure) {
        $suite($runner);
    }
}

exit($runner->report());
