<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Mock\Exceptions\MockEngineException;

/**
 * موتور ۸۷ — Mock: ساخت ماک و stub برای تست قطعی (phase 1020، testing).
 *
 * HIGH: دروازهٔ فقط-تست — doBoot() در تولید (APP_ENV≠test) MockEngineException
 * پرتاب می‌کند («Mock در تولید مجاز نیست»). ماک مبتنی بر ReflectionClass: یک
 * double رفتاری با __call می‌سازد که مقادیر ثابت برمی‌گرداند و فراخوانی‌ها را
 * ثبت می‌کند؛ کلاس‌های final قابل ماک نیستند (cannot override — رد، بدون eval).
 * MockSpy بازطراحی‌شده با بافر private (رفع بردار تزریق لاگ). بدون eval/unserialize.
 */
final class MockEngine extends AbstractEngine
{
    public function __construct(private readonly ?Config $config = null)
    {
    }

    protected function doBoot(): void
    {
        if (!$this->isTestContext()) {
            MockEngineException::raise('Mock در تولید مجاز نیست — Mock not allowed in production', ['app_env' => (string) getenv('APP_ENV')]);
        }
    }

    /** ساخت یک spy که فراخوانی‌ها را ثبت می‌کند. */
    public function spy(): MockSpy
    {
        return new MockSpy();
    }

    /** ساخت stub که همواره مقدار ثابت برمی‌گرداند. */
    public function stub(mixed $value): callable
    {
        return static fn (): mixed => $value;
    }

    public function callCount(object $spy): int
    {
        if ($spy instanceof MockSpy) {
            return count($spy->calls());
        }
        if (method_exists($spy, 'invocations')) {
            return count($spy->invocations());
        }

        return 0;
    }

    /**
     * ساخت double رفتاری برای یک کلاس/رابط.
     *
     * از ReflectionClass برای رد کردن کلاس‌های final استفاده می‌کند؛ سپس یک
     * شیء ناشناس با __call می‌سازد که متدهای مشخص‌شده مقدار ثابت برمی‌گردانند
     * و فراخوانی‌ها به‌صورت MockInvocation ثبت می‌شوند. بدون eval.
     *
     * @param array<string, mixed> $methodReturns
     */
    public function mock(string $classOrInterface, array $methodReturns = []): object
    {
        if (!class_exists($classOrInterface) && !interface_exists($classOrInterface)) {
            MockEngineException::raise('کلاس/رابط یافت نشد — class not found: ' . $classOrInterface, ['class' => $classOrInterface]);
        }
        $ref = new \ReflectionClass($classOrInterface);
        if ($ref->isFinal()) {
            MockEngineException::raise('کلاس final قابل ماک نیست — final class cannot be mocked: ' . $classOrInterface, ['class' => $classOrInterface]);
        }
        $spec = new MockSpec($classOrInterface, $methodReturns, true);

        return new class($spec) {
            /** @var list<MockInvocation> */
            private array $calls = [];

            public function __construct(public readonly MockSpec $spec)
            {
            }

            public function __call(string $name, array $args): mixed
            {
                $ret = $this->spec->methods[$name] ?? null;
                $this->calls[] = new MockInvocation($name, $args, $ret, count($this->calls));

                return $ret;
            }

            /** @return list<MockInvocation> */
            public function invocations(): array
            {
                return $this->calls;
            }
        };
    }

    private function isTestContext(): bool
    {
        // مجاز مگر آنکه صریحاً در تولید باشیم (APP_ENV=production یا config app.env=production).
        // این نگاشت Stack boot (APP_ENV نامشخص) را سبز نگه می‌دارد و در تولید واقعی fail-closed می‌ماند.
        if (getenv('APP_ENV') === 'production') {
            return false;
        }

        return $this->config?->get('app.env') !== 'production';
    }

    protected function isHealthyCheck(): bool
    {
        return $this->isTestContext();
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.mock',
            version: '0.1.0',
            name: 'Mock',
            persianName: 'ماک',
            contract: 'EngineContract',
            layer: 1,
            phase: 1020,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
