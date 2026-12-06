<?php

declare(strict_types=1);

return [
    'enabled' => true,
    // اتصال Redis (تنبل). پیش‌فرض سرور محلی؛ در نبود سرور → استثنای Cache.
    'host' => '127.0.0.1',
    'port' => 6379,
    'timeout' => 1.0,
    // رمز (string) یا user:pass برای ACL؛ null = بدون auth.
    'auth' => null,
    // گزینه‌های SSL/TLS (مثلاً ['stream' => ['verify_peer' => true]]); null = بدون TLS.
    'tls' => null,
    // شمارهٔ پایگاه‌دادهٔ Redis.
    'db' => 0,
    // اتصال پایدار (pconnect).
    'persistent' => false,
];
