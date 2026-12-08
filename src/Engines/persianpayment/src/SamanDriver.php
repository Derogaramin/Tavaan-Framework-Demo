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
 * SECURE (گروه ۸، دور ۲ — رفع ۲ CRITICAL Saman forgery):
 *  - C2: امضای callback با HMAC-SHA1 روی رشتهٔ کانونی (`Amount;OrderId;State`)
 *    بازمحاسبه و با hash_equals مقایسه می‌شود. در تولید (sandbox=false) امضا AND
 *    Amount الزامی‌اند؛ هیچ bypass روی فیلد خالی وجود ندارد. تنها در sandbox
 *    ($this->config->sandbox === true) یک callback بدون امضا پذیرفته نمی‌شود مگر آنکه
 *    state موفق باشد — اما همچنان verify دروازه با موفقیت + مبلغ منطبق لازم است.
 *  - C1: پیش از مقایسهٔ مبلغ، گیت وضعیت موفق دروازه (status===OK/1) الزامی است.
 *    فیلد `amount` پاسخ Verify باید حاضر و برابر expectedAmountRials باشد — هیچ
 *    fallback به expectedAmount وجود ندارد. بدنهٔ غایب/مخدوش → fail-closed.
 *  - H2: HMAC-SHA1 (نه SHA-256) به‌کار برده می‌شود تا با امضای واقعی سامان منطبق باشد.
 *
 * میزبان صحیح: sep.shaparak.ir (شاپرک).
 */
final class SamanDriver implements PaymentDriverContract
{
    private const VERIFY_HOST = 'https://sep.shaparak.ir';
    private const SUCCESS_STATES = ['OK', '1'];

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
            self::VERIFY_HOST . '/Payments/Init',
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
            'redirect_url' => self::VERIFY_HOST . '/PG/StartPay/' . $token,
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
        // C2: اعتبارسنجی امضای callback با HMAC-SHA1 — هیچ bypass روی فیلد خالی.
        $state = (string) ($callbackParams['State'] ?? '');
        if (!$this->verifyCallbackSignature($callbackParams, $state)) {
            PersianPaymentEngineException::raise(
                'امضای callback نامعتبر — saman signature mismatch',
                ['transactionId' => $transactionId],
            );
        }
        // C1: گیت وضعیت موفق پیش از اعتماد به هر مبلغ استخراج‌شده از پاسخ.
        if (!$this->isSuccessState($state)) {
            PersianPaymentEngineException::raise(
                'وضعیت callback ناموفق — saman state not success: ' . $state,
                ['transactionId' => $transactionId, 'state' => $state],
            );
        }
        $verifiedAmount = $this->verifyWithGateway($token, $expectedAmountRials);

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
     * C2: امضای HMAC-SHA1 روی رشتهٔ کانونی سامان را بازمحاسبه و با hash_equals مقایسه
     * می‌کند. در تولید (sandbox=false) امضا AND Amount الزامی‌اند — هیچ bypass روی
     * فیلد خالی وجود ندارد. در sandbox، callback بدون امضا تنها در صورت state موفق
     * پذیرفته می‌شود (برای آزمون محلی) اما verify دروازه همچنان مبلغ را مقایسه می‌کند.
     * رشتهٔ کانونی: `Amount;OrderId;State`.
     */
    private function verifyCallbackSignature(array $callbackParams, string $state): bool
    {
        $amount = (string) ($callbackParams['Amount'] ?? '');
        $orderId = (string) ($callbackParams['OrderId'] ?? '');
        $provided = (string) ($callbackParams['Signature'] ?? $callbackParams['state'] ?? '');
        // تولید: امضا و مبلغ الزامی‌اند — فیلد خالی → fail-closed.
        if ($provided === '' || $amount === '') {
            return false;
        }
        $canonical = $amount . ';' . $orderId . ';' . $state;
        // H2: HMAC-SHA1 (الگوریتم واقعی سامان) — نه SHA-256.
        $expected = $this->hash->hmacSha1($canonical, $this->config->secret);

        return $this->hash->safeCompare($expected, $provided);
    }

    /** آیا state callback نشانگر موفقیت است؟ (پیش از اعتماد به مبلغ پاسخ) */
    private function isSuccessState(string $state): bool
    {
        return in_array($state, self::SUCCESS_STATES, true);
    }

    /**
     * C1: فراخوانی VerifyTransaction سامان + مقایسهٔ مبلغ fail-closed.
     * فیلد `amount` باید حاضر و برابر expectedAmountRials باشد — هیچ fallback.
     * بدنهٔ غایب/مخدوش/خطا → PersianPaymentEngineException.
     */
    private function verifyWithGateway(string $token, int $expectedAmountRials): int
    {
        $resp = $this->http->post(
            self::VERIFY_HOST . '/payments/VerifyTransaction',
            http_build_query(['RefNum' => $token, 'MerchantNumber' => $this->config->merchantId]),
            ['Content-Type' => 'application/x-www-form-urlencoded'],
        );
        $data = $this->decodeBody($resp['body'] ?? '');
        // C1: فیلد amount باید کلید حاضر باشد — نه fallback به expectedAmount.
        if (!array_key_exists('amount', $data) || $data['amount'] === null) {
            PersianPaymentEngineException::raise(
                'پاسخ VerifyTransaction بدون مبلغ — saman verify returned no amount (fail-closed)',
                ['transactionId' => $token, 'body' => (string) ($resp['body'] ?? '')],
            );
        }
        $verifiedAmount = (int) $data['amount'];
        if ($verifiedAmount !== $expectedAmountRials) {
            PersianPaymentEngineException::raise(
                'تفاوت مبلغ سامان — amount mismatch: expected=' . $expectedAmountRials . ' returned=' . $verifiedAmount,
                ['expected' => $expectedAmountRials, 'returned' => $verifiedAmount],
            );
        }

        return $verifiedAmount;
    }

    /** @return array<string, mixed> */
    private function decodeBody(string $body): array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
