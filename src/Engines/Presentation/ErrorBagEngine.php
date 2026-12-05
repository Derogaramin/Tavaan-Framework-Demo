<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۱۸ — Error Bag: کیسهٔ خطا (phase 400، validation).
 *
 * جمع‌آوری خطاها به تفکیک فیلد؛ خالی = اعتبار.
 */
final class ErrorBagEngine extends AbstractEngine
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

    /** @return array<string, list<string>> */
    public function all(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function count(): int
    {
        return array_sum(array_map('count', $this->errors));
    }

    public function clear(): void
    {
        $this->errors = [];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.error-bag', version: '0.1.0', name: 'Error Bag', persianName: 'کیسهٔ خطا', layer: 1, phase: 400, group: 'validation', dependsOn: []);
    }
}
