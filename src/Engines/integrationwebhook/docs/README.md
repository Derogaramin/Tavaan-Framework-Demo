# engine.webhook — موتور یکپارچه‌سازی و وب‌هوک Tavaan

موتور 123 (group integration، phase 690). مهاجرت‌شده به ساختار چندفایلی.

## مهاجرت

از `src/Engines/Integration/IntegrationWebhookEngine.php` (FQCN `Tavaan\Engines\Integration\IntegrationWebhookEngine`) به `src/Engines/integrationwebhook/` (FQCN `Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine`) منتقل شد.

## امنیت ارسال خروجی — دفاع در عمق SSRF (DOC-FOLLOWUP-023، مکالمه ۵)

- **لایهٔ اول — `WebhookUrl::validate`:** پس از https-only و allowlist، میزبان رد می‌شود اگر به نشانی خصوصی/loopback/link-local حل شود (RFC 1918، 127/8، ::1، 169.254/16 cloud metadata، fe80::/10، 0/8، CGNAT 100.64/10، مولتی‌کست/محفوظ، ULA fc00::/7 و نگاشت‌های IPv4-in-IPv6). IP literal مستقیم چک می‌شود؛ hostname با resolve (A + AAAA)؛ تطبیق CIDR باینری. hostname غیرقابل‌حل fail-open است. گارد بدون شرط است — حتی میزبان allowlist از دسترسی به شبکهٔ داخلی محروم می‌ماند.
- **لایهٔ دوم — NetworkGuard در HttpTransport:** در زمان اتصال، هدف دوباره چک می‌شود (allowLoopback=false) — پوشش DNS-rebinding بین validate و ارسال.
- استثنای هر دو لایه در مسیر `deliver`: `IntegrationWebhookEngineException` (لایهٔ URL) / `Tavaan\Exception\Infrastructure\Network` (لایهٔ transport).
