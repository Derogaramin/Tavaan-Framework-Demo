<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

use Tavaan\Engines\HttpClient\HttpTransport;

/**
 * درایور فراپیامک — ارسال با /SMS/Rest/SendSMS، OTP با /SMS/Rest/SendOTP.
 * هیچ apiKey پیش‌فرضی — از ProviderConfig (SecretEngine).
 */
final class FarapayamakDriver implements SmsDriverContract
{
    public function __construct(
        private readonly HttpTransport $http,
        private readonly ProviderConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'farapayamak';
    }

    public function send(SmsMessage $message): SmsResult
    {
        $resp = $this->http->postJson($this->config->baseUrl . '/SMS/Rest/SendSMS', [
            'username' => $this->config->apiKey,
            'password' => $this->config->sender,
            'from' => $this->config->lineNumber,
            'to' => $message->to,
            'text' => $message->body,
        ]);
        $body = $resp['body'] ?? '{}';
        $data = json_decode($body, true);
        $messageId = is_array($data) && isset($data['value']) ? (string) $data['value'] : null;
        // Farapayamak رشته برمی‌گرداند؛ guid معتبر = ارسال موفق.
        $sent = $messageId !== null && $messageId !== '' && $messageId !== '0';

        return new SmsResult(
            status: $sent ? SmsResult::STATUS_SENT : SmsResult::STATUS_REJECTED,
            messageId: $sent ? $messageId : null,
            cost: 0,
            segments: $message->segments,
        );
    }

    public function verifyCode(string $to, SmsTemplate $template): SmsResult
    {
        $resp = $this->http->postJson($this->config->baseUrl . '/SMS/Rest/SendOTP', [
            'username' => $this->config->apiKey,
            'password' => $this->config->sender,
            'to' => $to,
            'template' => $template->name,
            'params' => $template->params,
        ]);
        $data = json_decode((string) ($resp['body'] ?? '{}'), true);
        $messageId = is_array($data) && isset($data['value']) ? (string) $data['value'] : null;
        $sent = $messageId !== null && $messageId !== '' && $messageId !== '0';

        return new SmsResult(
            status: $sent ? SmsResult::STATUS_SENT : SmsResult::STATUS_REJECTED,
            messageId: $sent ? $messageId : null,
            cost: 0,
            segments: 1,
        );
    }

    public function balance(): int
    {
        $resp = $this->http->postJson($this->config->baseUrl . '/SMS/Rest/GetCredit', [
            'username' => $this->config->apiKey,
            'password' => $this->config->sender,
        ]);
        $data = json_decode((string) ($resp['body'] ?? '{}'), true);
        $credit = is_array($data) ? ($data['value'] ?? 0) : 0;

        return (int) $credit;
    }
}
