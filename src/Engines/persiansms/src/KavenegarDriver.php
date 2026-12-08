<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianSms\Exceptions\PersianSmsEngineException;

/**
 * درایور کاوه‌نگار — ارسال واقعی با /sms/send.json، OTP با /verify/lookup.json،
 * موجودی با /account/info.json. هیچ apiKey پیش‌فرضی — از ProviderConfig (SecretEngine).
 */
final class KavenegarDriver implements SmsDriverContract
{
    public function __construct(
        private readonly HttpTransport $http,
        private readonly ProviderConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'kavenegar';
    }

    public function send(SmsMessage $message): SmsResult
    {
        $url = $this->config->baseUrl . '/' . $this->config->apiKey . '/sms/send.json';
        $resp = $this->http->postJson($url, [
            'receptor' => $message->to,
            'sender' => $this->config->lineNumber,
            'message' => $message->body,
        ]);
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $entry = $data['entries'][0] ?? $data['entry'] ?? [];

        return new SmsResult(
            status: isset($entry['messageid']) ? SmsResult::STATUS_SENT : SmsResult::STATUS_REJECTED,
            messageId: is_string($entry['messageid'] ?? null) ? (string) $entry['messageid'] : null,
            cost: (int) ($entry['cost'] ?? 0),
            segments: $message->segments,
        );
    }

    public function verifyCode(string $to, SmsTemplate $template): SmsResult
    {
        $params = ['receptor' => $to, 'token' => $template->params['token'] ?? '', 'template' => $template->name];
        foreach ($template->params as $key => $value) {
            $params['token' . ($key === 'token' ? '' : '2')] = $value;
            if (count($params) > 5) {
                break;
            }
        }
        $url = $this->config->baseUrl . '/' . $this->config->apiKey . '/verify/lookup.json';
        $resp = $this->http->postJson($url, $params);
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $entry = $data['entries'][0] ?? $data['entry'] ?? [];

        return new SmsResult(
            status: isset($entry['messageid']) ? SmsResult::STATUS_SENT : SmsResult::STATUS_REJECTED,
            messageId: is_string($entry['messageid'] ?? null) ? (string) $entry['messageid'] : null,
            cost: (int) ($entry['cost'] ?? 0),
            segments: 1,
        );
    }

    public function balance(): int
    {
        $url = $this->config->baseUrl . '/' . $this->config->apiKey . '/account/info.json';
        $resp = $this->http->get($url);
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $remain = $data['entries']['remaincredit'] ?? $data['remaincredit'] ?? 0;

        return (int) $remain;
    }

    /** @return array<string, mixed> */
    private function decodeBody(string $body): array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
