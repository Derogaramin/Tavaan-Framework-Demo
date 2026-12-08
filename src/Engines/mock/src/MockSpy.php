<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * جاسوس ماک — فراخوانی‌ها را ثبت می‌کند.
 *
 * بازطراحی شده: بافر ثبت درون‌سازنده‌ای private است (نه فیلد public جهش‌پذیر
 * — رفع بردار تزریق لاگ). __call فراخوانی‌ها را به‌صورت MockInvocation ثبت
 * می‌کند (BC با QualityEnginesTest). record() یک نمونهٔ جدید با فراخوانیِ
 * افزوده برمی‌گرداند (سبک تغییرناپذیر برای استفادهٔ صریح).
 */
final class MockSpy
{
    /** @var list<MockInvocation> */
    private array $calls = [];

    public function __call(string $method, array $args): void
    {
        $this->calls[] = new MockInvocation($method, $args, null, count($this->calls));
    }

    /** @return list<MockInvocation> */
    public function calls(): array
    {
        return $this->calls;
    }

    /** ثبت صریح (سبک تغییرناپذیر) — نمونهٔ جدید با فراخوانیِ افزوده. */
    public function record(string $method, array $args): self
    {
        $copy = new self();
        $copy->calls = array_merge($this->calls, [new MockInvocation($method, $args, null, count($this->calls))]);

        return $copy;
    }
}
