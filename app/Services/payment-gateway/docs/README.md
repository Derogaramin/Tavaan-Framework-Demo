# service.payment-gateway — سرویس دروازهٔ پرداخت

این سرویس (Kind=service) دروازهٔ پرداخت یکپارچهٔ Tavaan است که درایورهای
فارسی‌محور را در پشت یک قرارداد واحد ارائه می‌دهد. درایورهای موجود در موتور
`PersianPaymentEngine`: **زرین‌پال** و **سامان**.

## جریان پرداخت

```
ساخت درخواست (driver.request) → هدایت کاربر → بازگشت به callback → تأیید (driver.verify)
```

## امنیت

- `merchant_id` و `secret` از محیط (موتور `Secret`) تزریق می‌شوند، نه در پیکربندی.
- راستی‌آزمایی امضای callback و idempotency در تأیید (پیکربندی `security`).

## پیکربندی

`config/defaults.php` شامل `default_driver`، فهرست درایورها، `callback_route`،
ارز (پیش‌فرض IRR) و تنظیمات امنیتی است.

## نقشهٔ توسعه

اتصال به `OutboxEngine` برای انتشار رخداد `payment.completed` و یکپارچه‌سازی با
ماژول فروش (در CONTENT-ROADMAP.md).
