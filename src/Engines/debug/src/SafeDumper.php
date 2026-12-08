<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

use Tavaan\Engines\AuditTrail\Redactor;

/**
 * دامپ امن — شیء دامپ بازگشتی با عمق محدود و تشخیص چرخه (موتور ۹۲).
 *
 * جایگزین var_export (که روی ارجاعات دورو می‌شکند): عمق ≤۵، visited-set با
 * SplObjectStorage برای تشخیص چرخه، Redactor برای پنهان‌کردن کلیدهای حساس.
 * خروجی رشتهٔ خوانا (نه قابل ارزیابی مجدد) — امن برای لاگ.
 */
final class SafeDumper
{
    private const MAX_DEPTH = 5;

    public function __construct(
        private readonly ?Redactor $redactor = null,
    ) {}

    public function dump(mixed $value): string
    {
        return $this->render($value, 0, new \SplObjectStorage());
    }

    /** @param \SplObjectStorage<object, true> $visited */
    private function render(mixed $value, int $depth, \SplObjectStorage $visited): string
    {
        if ($depth > self::MAX_DEPTH) {
            return '...';
        }
        if (is_array($value)) {
            return $this->renderArray($value, $depth, $visited);
        }
        if (is_object($value)) {
            return $this->renderObject($value, $depth, $visited);
        }
        if (is_string($value)) {
            return "'" . addslashes(substr($value, 0, 200)) . (strlen($value) > 200 ? '…' : '') . "'";
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }

        return (string) $value;
    }

    /** @param array<string, mixed> $value @param \SplObjectStorage<object, true> $visited */
    private function renderArray(array $value, int $depth, \SplObjectStorage $visited): string
    {
        if ($value === []) {
            return '[]';
        }
        $redacted = $this->redactor?->redact($value) ?? $value;
        $parts = [];
        foreach ($redacted as $k => $v) {
            $parts[] = $k . ' => ' . $this->render($v, $depth + 1, $visited);
        }

        return '[' . implode(', ', $parts) . ']';
    }

    /** @param \SplObjectStorage<object, true> $visited */
    private function renderObject(object $value, int $depth, \SplObjectStorage $visited): string
    {
        if ($visited->contains($value)) {
            return '*RECURSION*';
        }
        $visited->attach($value, true);
        $props = [];
        try {
            $reflection = new \ReflectionObject($value);
            foreach ($reflection->getProperties() as $prop) {
                if ($prop->isPublic()) {
                    $props[$prop->name] = $this->render($prop->getValue($value), $depth + 1, $visited);
                }
            }
        } catch (\Throwable) {
            // خواص غیرقابل‌دسترس — فقط کلاس گزارش می‌شود.
        }
        $visited->detach($value);

        return get_class($value) . '{' . implode(', ', array_map(
            static fn (string $k, string $v): string => $k . '=' . $v,
            array_keys($props),
            $props,
        )) . '}';
    }
}
