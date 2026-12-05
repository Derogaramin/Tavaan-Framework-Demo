<?php

declare(strict_types=1);

namespace Tavaan\Services;

use Tavaan\Manifest\DocId;

/**
 * سرویس تجارت الکترونیک — مستندات: 03-سرویس‌ها/02-تجارت-الکترونیک.
 * قالب‌نوع Service (Type0104)، شناسهٔ DOC-SVC-02.
 */
final class EcommerceService implements Service
{
    private bool $booted = false;

    public function id(): string
    {
        return 'service.ecommerce';
    }

    public function name(): string
    {
        return 'Tavaan E-Commerce';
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

    public function docId(): string
    {
        return DocId::forService(2);
    }

    /** @return array{type:string, payload:array<string, mixed>} */
    public function placeOrder(int $orderId, int $amountRials): array
    {
        return ['type' => 'ecommerce.order.placed', 'payload' => ['id' => $orderId, 'amount_rials' => $amountRials]];
    }
}
