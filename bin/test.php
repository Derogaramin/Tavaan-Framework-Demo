<?php

declare(strict_types=1);

/**
 * دروازهٔ تست بومی Tavaan — اجرای همهٔ تست‌های گام ۱ (Foundation).
 * مصرف: php bin/test.php  →  کد خروج ۰ = سبز، ۱ = قرمز.
 */

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/TestRunner.php';

use Tavaan\Tests\TestRunner;

$runner = new TestRunner();

// ترتیب قدم‌های اتمیک گام ۱: استثناها → قراردادها → مانیفست → نسخه
$suites = [
    'TavaanExceptionTest'  => __DIR__ . '/../tests/TavaanExceptionTest.php',
    'ContractsTest'        => __DIR__ . '/../tests/ContractsTest.php',
    'ManifestCheckTest'    => __DIR__ . '/../tests/ManifestCheckTest.php',
    'VersionTest'          => __DIR__ . '/../tests/VersionTest.php',
];

foreach ($suites as $suiteFile) {
    $suite = require $suiteFile;
    if ($suite instanceof Closure) {
        $suite($runner);
    }
}

exit($runner->report());
