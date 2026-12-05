<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۱۲۳ — Integration & Webhook: امضا و راستی‌آزمایی HMAC وب‌هوک.
 * phase 690، layer 2، group integration، profile shared+full، survival non-vital.
 */
final class IntegrationWebhookEngine extends AbstractEngine
{
    public function __construct(private readonly string $secret = '')
    {
    }

    /** امضای HMAC-SHA256 بار. */
    public function sign(string $payload): string
    {
        if ($this->secret === '') {
            InfrastructureException::raise('راز وب‌هوک تعیین نشده — webhook secret missing', []);
        }

        return hash_hmac('sha256', $payload, $this->secret);
    }

    /** راستی‌آزمایی امضا با مقایسهٔ ثابت‌زمان. */
    public function verify(string $payload, string $signature): bool
    {
        if ($this->secret === '') {
            return false;
        }

        return hash_equals($this->sign($payload), $signature);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.webhook',
            version: '0.1.0',
            name: 'Integration & Webhook',
            persianName: 'یکپارچه‌سازی و وب‌هوک',
            contract: 'EngineContract',
            layer: 2,
            phase: 690,
            group: 'integration',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
