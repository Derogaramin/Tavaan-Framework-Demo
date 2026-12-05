<?php

declare(strict_types=1);

/**
 * نقطهٔ ورود وب — ریشهٔ عمومی (ساختار جدید.md، بخش ۸/۱۰.۸/۱۵.۱).
 *
 * jریان: public/index.php → bootstrap.php → Kernel/Boot → Router::dispatch()
 * این نسخهٔ دمو یک نقطهٔ پایهٔ سلامت ارائه می‌دهد (بدون اپلیکیشن HTTP کامل).
 */

require __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$v = json_decode((string) file_get_contents(__DIR__ . '/../version.json'), true);

echo json_encode([
    'name' => 'Tavaan Framework',
    'version' => $v['version'] ?? '0.0.0',
    'kernel_active' => \TAVAAN_KERNEL_ACTIVE,
    'status' => 'ok',
    'time' => date('c'),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
