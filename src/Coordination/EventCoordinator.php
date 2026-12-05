<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventDispatcher\EventDispatcherEngine;

/**
 * هماهنگ‌کنندهٔ ۴۷ — رویداد (Event Coordinator).
 *
 * تضمین ترتیب و idempotency در Event Bus و ثبت پایدار در Event Store via Dispatcher.
 * بدون منطق تجاری؛ فقط اعتبارسنجی هماهنگی (هر خطا = CoordinatorException).
 * مرجع: tavaan/05-هماهنگ‌کننده‌ها. وابستگی: engine.event-bus، engine.event-dispatcher.
 */
final class EventCoordinator implements CoordinatorContract
{
    public function __construct(
        private readonly EventBusEngine $bus,
        private readonly EventDispatcherEngine $dispatcher,
    ) {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.event',
            version: '0.1.0',
            name: 'Event Coordinator',
            persianName: 'هماهنگ‌کنندهٔ رویداد',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 920,
            group: 'orchestration',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.event-bus', 'engine.event-dispatcher'],
            swappable: false,
            minImplementations: 1,
        );
    }

    /**
     * چرخهٔ هماهنگی: اعتبارسنجی سلامت Bus و Dispatcher پیش از پذیرش انتشار رویداد.
     * ترتیب و idempotency در Bus تضمین‌شده‌اند؛ ثبت پایدار در Store توسط Dispatcher.
     */
    public function coordinate(): void
    {
        if (!$this->bus->isHealthy() || !$this->dispatcher->isHealthy()) {
            \Tavaan\Exception\CoordinatorException::raise(
                'مولفه‌های رویداد ناسالم‌اند — event components not healthy',
                ['bus' => $this->bus::class, 'dispatcher' => $this->dispatcher::class],
            );
        }
    }
}
