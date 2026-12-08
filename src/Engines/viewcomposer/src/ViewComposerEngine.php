<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Theme\Render;

/**
 * موتور ۱۰۲ — View Composer: تزریق دادهٔ مشترک (phase 545، presentation).
 *
 * کامپوزر هر نما: callable(داده) → دادهٔ غنی‌شده. کلیدهای اصلی داده حفظ می‌شوند
 * (composers دادهٔ افزوده را ادغام می‌کنند، نه جایگزین).
 *
 * HIGH (گروه ۷b): وابستگی phantom `engine.view` حذف شد — ViewComposer هرگز View
 * را فرا نمی‌خواند؛ رجستر داده‌محور خالص است. بازگشت غیرآرایه‌ای از کامپوزر
 * اکنون Render پرتاب می‌کند (به‌جای رد خاموش). کامپوزر `*` (wildcard) در compose
 * برای همهٔ نماها اجرا می‌شود.
 *
 * وابستگی: [] (هم‌سنگ standalone).
 */
final class ViewComposerEngine extends AbstractEngine
{
    /** @var array<string, list<callable>> نام نما (یا *) → لیست کامپوزرها */
    private array $composers = [];

    public function composer(string $view, callable $composer): void
    {
        $this->composers[$view][] = $composer;
    }

    /**
     * اعمال کامپوزرها روی دادهٔ نما: ابتدا wildcard `*`، سپس کامپوزرهای اختصاصی.
     * بازگشت غیرآرایه‌ای از کامپوزر → Render (رفع رد خاموش). کلیدهای اصلی حفظ می‌شوند.
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function compose(string $view, array $data): array
    {
        foreach ($this->composers['*'] ?? [] as $composer) {
            $data = $this->merge($composer, $data, $view);
        }
        foreach ($this->composers[$view] ?? [] as $composer) {
            $data = $this->merge($composer, $data, $view);
        }

        return $data;
    }

    public function count(string $view): int
    {
        return count($this->composers[$view] ?? []);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.view-composer',
            version: '0.1.0',
            name: 'View Composer',
            persianName: 'آهنگساز نما',
            layer: 2,
            phase: 545,
            group: 'presentation',
            dependsOn: [],
        );
    }

    // --- کمکی (private) ---

    /** اجرای یک کامپوزر + ادغام خروجی آرایه‌ای با داده؛ غیرآرایه‌ای → Render. @param array<string, mixed> $data */
    private function merge(callable $composer, array $data, string $view): array
    {
        $extra = $composer($data);
        if (!is_array($extra)) {
            Render::raise('کامپوزر آرایه برنگرداند — composer must return array: ' . $view, ['view' => $view]);
        }

        return [...$data, ...$extra];
    }
}
