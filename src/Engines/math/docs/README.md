# engine.math — موتور ریاضیات Tavaan

موتور ۵۹ (group utility، phase ۱۹۹). عملیات ریاضی پایه با چرخهٔ عمر قطعی.

## ساختار (مهاجرت‌شده به چندفایلی)

| فایل | نقش |
| --- | --- |
| `src/MathEngine.php` | موتور (sum/average/clamp/clampAll) |
| `src/MathEngineFactory.php` | کارخانه |
| `src/MathStats.php` | آمار توصیفی تغییرناپذیر (count/sum/avg/min/max) |
| `contracts/MathOptionsContract.php` | قرارداد عملیات پایه |
| `exceptions/MathException.php` | استثنای اختصاصی |

## مصرف

```php
use Tavaan\Engines\Math\MathEngine;
use Tavaan\Engines\Math\MathStats;

MathEngine::sum([1, 2, 3]);              // 6
$stats = MathStats::from([2, 4, 6, 8]);  // count=4, avg=5.0
```

## مهاجرت

از `src/Engines/Utility/MathEngine.php` (FQCN `Tavaan\Engines\Utility\MathEngine`)
به `src/Engines/math/` (FQCN `Tavaan\Engines\Math\MathEngine`) منتقل شد.
