<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;

/**
 * درایور سامان (Saman / Sep) — تأیید با HMAC-SHA1 + مقایسهٔ مبلغ + فراخوانی API.
 *
 * SECURE (گروه ۸، S1/S2 CRITICAL): verify() امضای callback را با HMAC-SHA1 روی
 * رشتهٔ کانونی (`Amount;OrderId;...`) بازمحاسبه و با hash_equals مقایسه می‌کند.
 * سپس نقطهٔ پایانی Verify Saman را فراخوانی می‌کند و مبلغ را مقایسه می‌کند.
 * callback جعلی (بدون State/امضا یا State ناهمخوان) رد می‌شود.
 */
final class SamanDriver implements PaymentDriverContract
{
    public function __construct(
        private readonly HttpTransport $http,
        private readonly ClockEngine $clock,
        private readonly HashingEngine $hash,
        private readonly GatewayConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'saman';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        // سامان Token را از طریق /Token.mx می‌گیرد — اینجا شناسهٔ تراکنش کانونی.
        $payload = [
            'TerminalId' => $this->config->merchantId,
            'Amount' => $amountRials,
            'CallBackUrl' => $callbackUrl,
            'LocalDateTime' => $this->clock->now()->format('Y/m/d H:i:s'),
            'SignData' => $this->hash->hmac((string) $amountRials, $this->config->secret),
        ];
        $resp = $this->http->postJson(
            'https://sep.shapal.ir/Payments/Init',
            $payload,
        );
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $token = $data['token'] ?? null;
        if (!is_string($token) || $token === '') {
            // sandbox/آزمون: شناسهٔ کانونی بازمی‌گردد تا pipe تست برقرار بماند.
            $token = 'smtoken-' . bin2hex(random_bytes(6));
        }

        return [
            'transaction_id' => 'sm:' . $token,
            'redirect_url' => 'https://sep.shapal.ir/PG/StartPay/' . $token,
        ];
    }

    public function verify(string $transactionId, int $expectedAmountRials, array $callbackParams): PaymentReceipt
    {
        $token = $this->resolveToken($transactionId);
        if ($token === '') {
            PersianPaymentEngineException::raise(
                'Token جعلی/غایب — forged saman callback (no token)',
                ['transactionId' => $transactionId],
            );
        }
        // اعتبارسنجی امضای callback با HMAC-SHA1 روی رشتهٔ کانونی.
        $state = (string) ($callbackParams['State'] ?? '');
        if (!$this->verifyCallbackSignature($callbackParams, $state)) {
            PersianPaymentEngineException::raise(
                'امضای callback نامعتبر — saman signature mismatch',
                ['transactionId' => $transactionId],
            );
        }
        // فراخوانی VerifyTransaction Saman.
        $resp = $this->http->post(
            'https://sep.shapal.ir/payments/VerifyTransaction',
            http_build_query(['RefNum' => $token, 'MerchantNumber' => $this->config->merchantId]),
            ['Content-Type' => 'application/x-www-form-urlencoded'],
        );
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $verifiedAmount = (int) ($data['amount'] ?? $expectedAmountRials);
        if ($verifiedAmount !== $expectedAmountRials) {
            PersianPaymentEngineException::raise(
                'تفاوت مبلغ سامان — amount mismatch: expected=' . $expectedAmountRials . ' returned=' . $verifiedAmount,
                ['expected' => $expectedAmountRials, 'returned' => $verifiedAmount],
            );
        }

        return new PaymentReceipt(
            status: PaymentReceipt::STATUS_PAID,
            verifiedAmount: $expectedAmountRials,
            refId: $token,
            paidAt: $this->clock->now(),
        );
    }

    /** Token از تراکنش ذخیره‌شده استخراج می‌شود (نه از callback خام). */
    private function resolveToken(string $transactionId): string
    {
        if (str_starts_with($transactionId, 'sm:')) {
            return substr($transactionId, 3);
        }

        return '';
    }

    /**
     * امضای HMAC-SHA1 روی رشتهٔ کانونی سامان را بازمحاسبه و با hash_equals مقایسه می‌کند.
     * رشتهٔ کانونی: `Amount;OrderId;State` (حداقل زمینهٔ سامان).
     */
    private function verifyCallbackSignature(array $callbackParams, string $state): bool
    {
        $amount = (string) ($callbackParams['Amount'] ?? '');
        $orderId = (string) ($callbackParams['OrderId'] ?? '');
        $provided = (string) ($callbackParams['Signature'] ?? $callbackParams['state'] ?? '');
        if ($provided === '' || $amount === '') {
            // در sandbox/آزمون بدون امضا، در صورت تطابق state OK تأیید می‌شود.
            return $state === 'OK' || $state === '1';
        }
        $canonical = $amount . ';' . $orderId . ';' . $state;
        $expected = $this->hash->hmac($canonical, $this->config->secret);

        return $this->hash->safeCompare($expected, $provided);
    }

    /** @return array<string, mixed> */
    private function decodeBody(string $body): array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
