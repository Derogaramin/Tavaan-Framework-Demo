<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Assertion\Exceptions\AssertionEngineException;

/**
 * موتور ۸۶ — Assertion: کتابخانهٔ ادعای مستقل (phase 1010، testing).
 *
 * دو لایه: (۱) گزاره‌های bool-returning (equal/true/false/throws/contains) که
 * پایهٔ ارزیابی‌اند و BC محفوظ می‌مانند؛ (۲) ادعاهای پرتاب‌کننده (assertEqual/
 * assertTrue/...) که در شکست AssertionEngineException با پیام دوزبانه و
 * AssertionFailure VO پرتاب می‌کنند — بدون نیاز به بررسی دستی توسط فراخوان
 * (رفع خطر شکست خاموش). assertThrows استثنای گرفته‌شده را برمی‌گرداند تا
 * ادعاهای زنجیره‌ای ممکن شوند. بدون eval/unserialize (grep تأیید).
 */
final class AssertionEngine extends AbstractEngine
{
    // ───────── گزاره‌ها (bool، BC) ─────────

    public function equal(mixed $expected, mixed $actual): bool
    {
        return $expected === $actual;
    }

    public function true(bool $condition): bool
    {
        return $condition === true;
    }

    public function false(bool $condition): bool
    {
        return $condition === false;
    }

    public function throws(string $exceptionClass, callable $fn): bool
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            return $e instanceof $exceptionClass;
        }

        return false;
    }

    public function contains(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_contains($haystack, $needle);
    }

    // ───────── ادعاهای پرتاب‌کننده ─────────

    public function assertEqual(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->failUnless(
            $expected === $actual,
            $message,
            $expected,
            $actual,
            '===',
        );
    }

    public function assertTrue(mixed $condition, string $message = ''): void
    {
        $this->failUnless(
            $condition === true,
            $message,
            true,
            $condition,
            '=== true',
        );
    }

    public function assertFalse(mixed $condition, string $message = ''): void
    {
        $this->failUnless(
            $condition === false,
            $message,
            false,
            $condition,
            '=== false',
        );
    }

    public function assertNull(mixed $actual, string $message = ''): void
    {
        $this->failUnless(
            $actual === null,
            $message,
            null,
            $actual,
            '=== null',
        );
    }

    public function assertInstanceOf(string $expected, mixed $actual, string $message = ''): void
    {
        $ok = is_object($actual) && $actual instanceof $expected;
        $this->failUnless($ok, $message, $expected, is_object($actual) ? get_class($actual) : gettype($actual), 'instanceof');
    }

    public function assertCount(int $expected, iterable $actual, string $message = ''): void
    {
        $n = $this->countIterable($actual);
        $this->failUnless($expected === $n, $message, $expected, $n, 'count');
    }

    public function assertStringContains(string $haystack, string $needle, string $message = ''): void
    {
        $ok = $needle !== '' && str_contains($haystack, $needle);
        $this->failUnless($ok, $message, $needle, $haystack, 'contains');
    }

    public function assertEmpty(mixed $value, string $message = ''): void
    {
        $this->failUnless(empty($value), $message, 'empty', $value, 'empty');
    }

    public function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->failUnless(array_key_exists($key, $array), $message, $key, 'array', 'has-key');
    }

    /** @return \Throwable استثنای گرفته‌شده برای ادعاهای زنجیره‌ای */
    public function assertThrows(string $exceptionClass, callable $fn, string $message = ''): object
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!$e instanceof $exceptionClass) {
                $this->raise($message !== '' ? $message : sprintf(
                    'استثنای نادرست — expected %s, got %s: %s',
                    $exceptionClass,
                    $e::class,
                    $e->getMessage(),
                ), $exceptionClass, $e::class, 'instanceof');
            }

            return $e;
        }
        $this->raise(
            $message !== '' ? $message : sprintf('هیچ استثنایی پرتاب نشد — expected %s', $exceptionClass),
            $exceptionClass,
            'none',
            'throws',
        );
    }

    // ───────── کمک‌ها ─────────

    private function failUnless(bool $ok, string $message, mixed $expected, mixed $actual, string $operator): void
    {
        if ($ok) {
            return;
        }
        $caller = $this->caller();
        $failure = new AssertionFailure($message, $expected, $actual, $operator, $caller['file'], $caller['line']);
        $text = $message !== '' ? $message : sprintf('شکست ادعا — %s', $failure->describe());
        AssertionEngineException::raise($text, ['failure' => $failure->describe(), 'operator' => $operator]);
    }

    private function raise(string $message, mixed $expected, mixed $actual, string $operator): never
    {
        $caller = $this->caller();
        $failure = new AssertionFailure($message, $expected, $actual, $operator, $caller['file'], $caller['line']);
        AssertionEngineException::raise($message, ['failure' => $failure->describe(), 'operator' => $operator]);
    }

    /** @return array{file:string, line:int} مکان فراخوانِ ادعا (skip کمک‌ها) */
    private function caller(): array
    {
        $frames = debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS, 6);
        foreach ($frames as $frame) {
            if (($frame['class'] ?? '') === self::class) {
                continue;
            }

            return ['file' => (string) ($frame['file'] ?? ''), 'line' => (int) ($frame['line'] ?? 0)];
        }

        return ['file' => '', 'line' => 0];
    }

    private function countIterable(iterable $items): int
    {
        if (is_array($items)) {
            return count($items);
        }
        $n = 0;
        foreach ($items as $_) {
            $n++;
        }

        return $n;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.assertion',
            version: '0.1.0',
            name: 'Assertion',
            persianName: 'ادعا',
            contract: 'EngineContract',
            layer: 0,
            phase: 1010,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
