<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

/**
 * فهرست منسوخی‌های builtin — شیء مقدار تغییرناپذیر (موتور ۹۱).
 *
 * ~۲۰ تابع منسوخ‌شده با جایگزین و نسخهٔ منسوخ‌شدن. فیلتر نسخه: تنها ورودی‌هایی
 * پرچم می‌خورند که `deprecatedIn <= PHP_VERSION_ID` باشد (version-aware).
 *
 * @param list<array{fn:string, alternative:string, deprecatedIn:?string}> $entries
 */
final readonly class DeprecationCatalog
{
    /**
     * @return list<array{fn:string, alternative:string, deprecatedIn:?string}>
     */
    public static function defaults(): array
    {
        return [
            ['fn' => 'mysql_connect', 'alternative' => 'use PDO', 'deprecatedIn' => '5.5'],
            ['fn' => 'mysql_query', 'alternative' => 'use PDO', 'deprecatedIn' => '5.5'],
            ['fn' => 'mysql_fetch_array', 'alternative' => 'use PDOStatement::fetch', 'deprecatedIn' => '5.5'],
            ['fn' => 'mysql_pconnect', 'alternative' => 'use PDO persistent', 'deprecatedIn' => '5.5'],
            ['fn' => 'mysql_close', 'alternative' => 'use PDO', 'deprecatedIn' => '5.5'],
            ['fn' => 'create_function', 'alternative' => 'use closures', 'deprecatedIn' => '7.2'],
            ['fn' => 'each', 'alternative' => 'use foreach', 'deprecatedIn' => '7.2'],
            ['fn' => 'ereg', 'alternative' => 'use preg_match', 'deprecatedIn' => '5.3'],
            ['fn' => 'eregi', 'alternative' => 'use preg_match', 'deprecatedIn' => '5.3'],
            ['fn' => 'split', 'alternative' => 'use preg_split', 'deprecatedIn' => '5.3'],
            ['fn' => 'spliti', 'alternative' => 'use preg_split', 'deprecatedIn' => '5.3'],
            ['fn' => 'session_register', 'alternative' => 'use $_SESSION', 'deprecatedIn' => '5.3'],
            ['fn' => 'session_unregister', 'alternative' => 'use $_SESSION', 'deprecatedIn' => '5.3'],
            ['fn' => 'mcrypt_encrypt', 'alternative' => 'use OpenSSL/Sodium', 'deprecatedIn' => '7.1'],
            ['fn' => 'mcrypt_decrypt', 'alternative' => 'use OpenSSL/Sodium', 'deprecatedIn' => '7.1'],
            ['fn' => 'mcrypt_create_iv', 'alternative' => 'use random_bytes', 'deprecatedIn' => '7.1'],
            ['fn' => 'mhash', 'alternative' => 'use hash', 'deprecatedIn' => '5.3'],
            ['fn' => 'dl', 'alternative' => 'use extensions', 'deprecatedIn' => '5.3'],
            ['fn' => 'magic_quotes_runtime', 'alternative' => 'removed', 'deprecatedIn' => '7.0'],
            ['fn' => 'set_magic_quotes_runtime', 'alternative' => 'removed', 'deprecatedIn' => '7.0'],
        ];
    }
}
