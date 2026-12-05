<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem\Modules;

use Tavaan\Ecosystem\Module;

/**
 * ماژول Tavaan Shop — نمونهٔ ماژول تجارت الکترونیک اکوسیستم.
 */
final class ShopModule implements Module
{
    private bool $booted = false;

    public function id(): string
    {
        return 'shop';
    }

    public function name(): string
    {
        return 'Tavaan Shop';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function boot(): void
    {
        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    /** @return array{type:string, payload:array<string, mixed>} */
    public function orderPlaced(int $orderId, int $amountRials): array
    {
        return ['type' => 'shop.order.placed', 'payload' => ['id' => $orderId, 'amount_rials' => $amountRials]];
    }
}
