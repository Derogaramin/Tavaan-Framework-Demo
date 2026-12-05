# موتور UUID (engine.uuid)

موتور ۵۶ — شناسهٔ یکتای جهانی نسخهٔ ۴. واحد چندفایلی، مهاجرت‌شده از `src/Engines/Io/UuidEngine.php`.

## ساختار

```
uuid/
├── engine.json · init.php
├── contracts/UuidContract.php
├── src/{UuidEngine.php, UuidFactory.php, Enums/UuidVersion.php}
├── exceptions/UuidException.php
├── config/defaults.php · tests/UuidTest.php · docs/README.md
```

## استفادهٔ مستقل

```php
$uuid = require '/path/to/uuid/init.php';
echo $uuid->v4();
```
