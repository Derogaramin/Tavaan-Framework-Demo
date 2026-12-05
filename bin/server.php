#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * میزبان سرور توسعهٔ بومی Tavaan — موتور ۷۴ (Server Port).
 *
 * مصرف: php bin/server.php [port] [docroot]
 * پیش‌فرض: 127.0.0.1:8000، ریشهٔ پروژه.
 */
require __DIR__ . '/../bootstrap.php';

use Tavaan\Engines\ServerPort\ServerPortEngine;

$port = (int) ($argv[1] ?? 8000);
$docroot = $argv[2] ?? dirname(__DIR__);

$sp = new ServerPortEngine('127.0.0.1', $port);
fwrite(STDOUT, "Tavaan dev server — دستور راه‌اندازی:\n");
fwrite(STDOUT, "  " . $sp->listen($docroot) . "\n");
