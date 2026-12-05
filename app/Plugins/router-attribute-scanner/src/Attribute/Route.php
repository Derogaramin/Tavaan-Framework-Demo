<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner\Attribute;

use Tavaan\Plugins\RouterAttributeScanner\Exceptions\RouterAttributeScannerException;

/**
 * ویژگی #[Route] — اعلام مسیر روی متد کنترلر.
 *
 * مصرف: `#[Route('GET', '/posts/{slug}')]` بالای متد کنترلر. متد HTTP به uppercase
 * نرمال‌سازی و در برابر فهرست مجاز اعتبارسنجی می‌شود. قابل‌تکرار (IS_REPEATABLE).
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class Route
{
    public string $method;

    public function __construct(string $method, public string $path)
    {
        $normalized = strtoupper($method);
        $allowed = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];
        if (!in_array($normalized, $allowed, true)) {
            RouterAttributeScannerException::raise(
                "متد HTTP نامعتبر: {$method}",
                ['method' => $method, 'allowed' => $allowed],
            );
        }
        $this->method = $normalized;
    }
}
