# موتور ErrorHandler (engine.errorhandler)

موتور ۱ — مدیریت خطای مرکزی. **واحد چندفایلی کانونی** و مرجع ساختار جدید برای همهٔ موتورها.

## ساختار

```
errorhandler/
├── engine.json                      # مانیفست هم‌نام (kind: engine)
├── init.php                         # نقطهٔ ورود مستقل (۵ مرحله)
├── contracts/
│   └── ErrorHandlerOptionsContract.php
├── src/
│   ├── ErrorHandler.php             # پیاده‌سازی اصلی
│   ├── ErrorHandlerOptions.php      # گزینهٔ‌ها (readonly DTO)
│   ├── ErrorHandlerFactory.php      # کارخانه
│   └── Enums/
│       └── ErrorSeverity.php        # enum شدت خطا
├── exceptions/
│   ├── ErrorHandlerException.php
│   └── ErrorHandlerNotFound.php
├── config/defaults.php
└── docs/README.md
```

## استفادهٔ مستقل

```php
$handler = require '/path/to/errorhandler/init.php';
$handler->register();
$handler->boot();
// خطاهای خام PHP اکنون به TavaanException ترجمه می‌شوند.
```

## درون فریمورک

`Kernel` این موتور را از طریق Autoloader بارگذاری می‌کند (`Tavaan\Engines\ErrorHandler\ErrorHandler`).
`init.php` هرگز توسط Kernel اجرا نمی‌شود (تضمین ساختاری + دفاعی `TAVAAN_KERNEL_ACTIVE`).
