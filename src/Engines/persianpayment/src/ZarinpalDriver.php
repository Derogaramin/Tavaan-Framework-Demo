<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;

/**
 * درایور زرین‌پال — تأیید واقعی با API زرین‌پال + مقایسهٔ مبلغ.
 *
 * SECURE (گروه ۸، S1/S2 CRITICAL): verify() از Authority موجود در callbackParams
 * استفاده می‌کند و دروازه را با `{merchant_id, authority, amount}` فراخوانی می‌کند.
 * مبلغ بازگشتی باید با expectedAmountRials برابر باشد؛ در غیر این صورت
 * PaymentVerificationFailed پرتاب می‌شود. callback جعلی (بدون Authority) رد می‌شود.
 * redirect_url از Authority (توکن دروازه) ساخته می‌شود — نه از amount.
 */
final class ZarinpalDriver implements PaymentDriverContract
{
    public function __construct(
        private readonly HttpTransport $http,
        private readonly ClockEngine $clock,
        private readonly GatewayConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'zarinpal';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        $payload = [
            'merchant_id' => $this->config->merchantId,
            'amount' => $amountRials,
            'callback_url' => $callbackUrl,
            'description' => $description,
        ];
        $resp = $this->http->postJson(
            $this->config->baseUrl() . '/pg/v4/payment/Request.json',
            $payload,
        );
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $authority = $data['data']['authority'] ?? null;
        if (!is_string($authority) || $authority === '') {
            PersianPaymentEngineException::raise(
                'دریافت Authority ناموفق — zarinpal request failed',
                ['status' => $resp['status'] ?? 0],
            );
        }
        $host = $this->config->sandbox ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://www.zarinpal.com/pg/StartPay/';

        return [
            'transaction_id' => 'zp:' . $authority,
            'redirect_url' => $host . $authority,
        ];
    }

    public function verify(string $transactionId, int $expectedAmountRials, array $callbackParams): PaymentReceipt
    {
        $authority = $this->resolveAuthority($transactionId, $callbackParams);
        if ($authority === '') {
            PersianPaymentEngineException::raise(
                'Authority جعلی/غایب — forged callback (no authority)',
                ['transactionId' => $transactionId],
            );
        }
        $payload = [
            'merchant_id' => $this->config->merchantId,
            'authority' => $authority,
            'amount' => $expectedAmountRials,
        ];
        $resp = $this->http->postJson(
            $this->config->baseUrl() . '/pg/v4/payment/Verify.json',
            $payload,
        );
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $status = (int) ($data['data']['code'] ?? -1);
        $refId = is_string($data['data']['ref_id'] ?? null) ? $data['data']['ref_id'] : null;
        // M-Zarinpal-amount (دور ۲): defense-in-depth — حتی روی status===100، فیلد
        // amount باید کلید حاضر باشد (نه fallback به expectedAmount). fail-closed.
        if (!array_key_exists('amount', $data['data'] ?? []) || $data['data']['amount'] === null) {
            PersianPaymentEngineException::raise(
                'پاسخ Verify بدون مبلغ — zarinpal verify returned no amount (fail-closed)',
                ['authority' => $authority, 'body' => (string) ($resp['body'] ?? '')],
            );
        }
        $returnedAmount = (int) $data['data']['amount'];
        // 100 = موفقیت در زرین‌پال v4.
        if ($status !== 100) {
            PersianPaymentEngineException::raise(
                'تأیید پرداخت ناموفق — zarinpal verify failed (status=' . $status . ')',
                ['status' => $status, 'authority' => $authority],
            );
        }
        if ((int) $returnedAmount !== $expectedAmountRials) {
            PersianPaymentEngineException::raise(
                'تفاوت مبلغ — amount mismatch: expected=' . $expectedAmountRials . ' returned=' . $returnedAmount,
                ['expected' => $expectedAmountRials, 'returned' => $returnedAmount],
            );
        }

        return new PaymentReceipt(
            status: PaymentReceipt::STATUS_PAID,
            verifiedAmount: $expectedAmountRials,
            refId: $refId,
            paidAt: $this->clock->now(),
        );
    }

    /** Authority از تراکنش ذخیره‌شده یا callback خام استخراج می‌شود. */
    private function resolveAuthority(string $transactionId, array $callbackParams): string
    {
        if (str_starts_with($transactionId, 'zp:')) {
            return substr($transactionId, 3);
        }
        $candidate = $callbackParams['Authority'] ?? $callbackParams['authority'] ?? '';
        if (!is_string($candidate) || $candidate === '') {
            return '';
        }
        // Authority باید الگوی هگز/UUID داشته باشد — نه 'fake'.
        if (!preg_match('/^[A-Za-z0-9_-]{8,}$/', $candidate)) {
            return '';
        }

        return $candidate;
    }

    /** @return array<string, mixed> */
    private function decodeBody(string $body): array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
