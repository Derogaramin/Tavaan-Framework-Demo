<?php

/**
 * Standalone entry point for engine.captcha (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Captcha\\';
    if (!\str_starts_with($class, $prefix)) {
        return;
    }
    $rest = \str_replace('\\', '/', \substr($class, \strlen($prefix)));
    foreach (['src', 'contracts'] as $sub) {
        $path = __DIR__ . '/' . $sub . '/' . $rest . '.php';
        if (\is_file($path)) {
            require $path;

            return;
        }
    }
});

// مسیر standalone: HashingEngine + ClockEngine محلی + کلید سرور از محیط.
$hashing = new \Tavaan\Engines\Hashing\HashingEngine();
$clock = new \Tavaan\Engines\Clock\ClockEngine();
$secret = (string) (\getenv('TAVAAN_CAPTCHA_SECRET') ?: '');
if ($secret === '') {
    \Tavaan\Exception\Security\Captcha::raise(
        'کلید سرور کپچا در TAVAAN_CAPTCHA_SECRET تنظیم نشده — captcha secret missing',
        [],
    );
}

return new CaptchaEngine($hashing, $clock, $secret);
