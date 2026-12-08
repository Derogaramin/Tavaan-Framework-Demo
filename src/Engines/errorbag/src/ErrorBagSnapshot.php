<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag;

/**
 * تصویر تغییرناپذیر کیسهٔ خطا — شیء مقدار (موتور ۱۱۸).
 *
 * تولیدشده توسط ErrorBagEngine::snapshot() برای دست‌گذاری امن بدون امکان تغییر
 * کیسهٔ مبدأ. شامل تصویر خطاها به تفکیک فیلد + شمارش.
 *
 * @param array<string, list<string>> $errors
 */
final readonly class ErrorBagSnapshot
{
    /**
     * @param array<string, list<string>> $errors
     */
    public function __construct(
        public array $errors,
        public int $count,
    ) {
    }

    /** @return list<string> */
    public function forField(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->errors === [];
    }
}
