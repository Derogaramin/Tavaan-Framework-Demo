<?php
declare(strict_types=1);
namespace Tavaan\Plugins\RouterAttributeScanner;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}
\spl_autoload_register(static function (string $class) use (): void {
    $prefix = 'Tavaan\Plugins\RouterAttributeScanner\\';
    if (!\str_starts_with($class, $prefix)) { return; }
    $rest = \str_replace('\\', '/', \substr($class, \strlen($prefix)));
    foreach (['src', 'contracts', 'exceptions'] as $sub) {
        $p = __DIR__ . '/' . $sub . '/' . $rest . '.php';
        if (\is_file($p)) { require $p; return; }
    }
});
$options = require __DIR__ . '/config/defaults.php';