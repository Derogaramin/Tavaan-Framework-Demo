# engine.clock — موتور ساعت Tavaan

موتور ۱۱۹ (group utility، phase ۱۸۵). ساعت قابل‌کنترل با چرخهٔ عمر قطعی و
زمان قفل‌شونده (freeze) برای تست قطعی.

## ساختار (مهاجرت‌شده به چندفایلی)

| فایل | نقش |
| --- | --- |
| `src/ClockEngine.php` | موتور ساعت (now/timestamp/freeze/useTimezone) |
| `src/ClockEngineFactory.php` | کارخانه |
| `src/ClockSnapshot.php` | تصویر لحظه‌ای تغییرناپذیر (timestamp + iso) |
| `contracts/ClockOptionsContract.php` | قرارداد توانمندی‌های زمانی |
| `exceptions/ClockException.php` | استثنای اختصاصی |

## مصرف

```php
use Tavaan\Engines\Clock\ClockEngineFactory;

$clock = ClockEngineFactory::create();
$clock->register();
$clock->boot();
$clock->freezeAt(new \DateTimeImmutable('2026-01-01', new \DateTimeZone('UTC')));
echo $clock->now()->format('Y-m-d'); // 2026-01-01
```

## مهاجرت

از `src/Engines/Utility/ClockEngine.php` (FQCN `Tavaan\Engines\Utility\ClockEngine`)
به `src/Engines/clock/` (FQCN `Tavaan\Engines\Clock\ClockEngine`) منتقل شد.
ارجاعات در `tests/` و `DateEngine` به‌روز شدند.
