<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۱۸ — Error Bag: کیسهٔ خطا (phase 400، validation).
 *
 * جمع‌آوری خطاها به تفکیک فیلد؛ خالی = اعتبار. تغییرپذیر برای انباشت (مستند)؛
 * تصویر تغییرناپذیر از snapshot(). JsonSerializable → Response::json($bag).
 * وابستگی: [].
 */
final class ErrorBagEngine extends AbstractEngine implements \JsonSerializable
{
    /** @var array<string, list<string>> */
    private array $errors = [];

    public function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function merge(ErrorBagEngine $other): void
    {
        foreach ($other->all() as $field => $messages) {
            foreach ($messages as $message) {
                $this->add($field, $message);
            }
        }
    }

    /** @return list<string> */
    public function forField(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /** اولین پیام یک فیلد (یا null). */
    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /** @return array<string, list<string>> */
    public function all(): array
    {
        return $this->errors;
    }

    /** فقط فیلدهای خواسته‌شده. @param list<string> $fields @return array<string, list<string>> */
    public function only(array $fields): array
    {
        return array_intersect_key($this->errors, array_flip($fields));
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function isEmpty(): bool
    {
        return $this->errors === [];
    }

    /** تعداد کل پیام‌ها. */
    public function count(): int
    {
        return array_sum(array_map('count', $this->errors));
    }

    /** تعداد فیلدهای دارای خطا. */
    public function fieldCount(): int
    {
        return count($this->errors);
    }

    public function clear(): void
    {
        $this->errors = [];
    }

    /** تصویر تغییرناپذیر برای دست‌گذاری امن. */
    public function snapshot(): ErrorBagSnapshot
    {
        return new ErrorBagSnapshot($this->errors, $this->count());
    }

    /** @return array<string, list<string>> */
    public function jsonSerialize(): array
    {
        return $this->errors;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.error-bag',
            version: '0.1.0',
            name: 'Error Bag',
            persianName: 'کیسهٔ خطا',
            layer: 1,
            phase: 400,
            group: 'validation',
            dependsOn: [],
        );
    }
}
