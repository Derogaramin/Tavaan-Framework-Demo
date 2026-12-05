<?php

declare(strict_types=1);

namespace Tavaan\Core\Support;

/**
 * CLI سازندهٔ واحد چندفایلی (ساختار جدید.md، بخش ۱۸ گام ۱۲).
 * `tavaan make:engine|plugin|module|service|theme|kit <name>` → اسکلت چندفایلی.
 */
final class Scaffolder
{
    /** @var array<string, array{0:string,1:string,2:string,3:string}> kind→[baseDir, baseContract, manifestName, nsPrefix] */
    private const KINDS = [
        'engine'  => ['src/Engines', 'EngineContract', 'engine', 'Tavaan\\Engines'],
        'plugin'  => ['app/Plugins', 'PluginContract', 'plugin', 'Tavaan\\Plugins'],
        'module'  => ['app/Modules', 'ModuleContract', 'module', 'Tavaan\\Modules'],
        'service' => ['app/Services', 'ServiceContract', 'service', 'Tavaan\\Services'],
        'theme'   => ['app/Themes', 'ThemeContract', 'theme', 'Tavaan\\Themes'],
        'kit'     => ['app/Kits', 'KitContract', 'kit', 'Tavaan\\Kits'],
    ];

    public static function create(string $kind, string $name): int
    {
        if (!isset(self::KINDS[$kind])) {
            fwrite(STDERR, "kind نامعتبر: $kind (مجاز: " . implode(',', array_keys(self::KINDS)) . ")\n");
            return 1;
        }
        if ($name === '' || !preg_match('/^[a-z][a-z0-9-]*$/', $name)) {
            fwrite(STDERR, "name الزامی است و با a-z و خط تیره (مثل blog, persian-rules)\n");
            return 1;
        }
        [$base, $contract, $manifestName, $nsPrefix] = self::KINDS[$kind];
        $root = dirname(__DIR__, 3);
        $dir = "$root/$base/$name";
        if (is_dir($dir)) {
            fwrite(STDERR, "واحد از قبل وجود دارد: $base/$name\n");
            return 1;
        }
        $pascal = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $name)));
        $ns = "$nsPrefix\\$pascal";
        $id = "$kind.$name";
        $baseContractFqcn = "Tavaan\\Core\\Contracts\\$contract";
        foreach (['contracts', 'src', 'exceptions', 'config', 'tests', 'docs'] as $sub) {
            @mkdir("$dir/$sub", 0777, true);
        }
        file_put_contents("$dir/$manifestName.json", self::manifestJson($kind, $id, $baseContractFqcn));
        file_put_contents("$dir/init.php", self::initPhp($ns, $id, $manifestName));
        file_put_contents("$dir/contracts/{$pascal}Contract.php", self::contractFile($ns, $pascal));
        file_put_contents("$dir/src/$pascal.php", self::mainClass($ns, $pascal, $baseContractFqcn, $contract, $id));
        file_put_contents("$dir/src/{$pascal}Factory.php", self::factory($ns, $pascal));
        @mkdir("$dir/src/Enums", 0777, true);
        file_put_contents("$dir/src/Enums/{$pascal}Type.php", self::enumFile($ns, $pascal));
        if ($kind === 'module') {
            @mkdir("$dir/src/Domain", 0777, true);
            @mkdir("$dir/src/Application", 0777, true);
            file_put_contents("$dir/src/Domain/{$pascal}Entity.php", self::domainEntity($ns, $pascal));
            file_put_contents("$dir/src/Application/{$pascal}UseCase.php", self::useCase($ns, $pascal));
        }
        file_put_contents("$dir/exceptions/{$pascal}Exception.php", self::exceptionFile($ns, $pascal));
        file_put_contents("$dir/config/defaults.php", "<?php\n\ndeclare(strict_types=1);\n\nreturn [];\n");
        file_put_contents("$dir/tests/{$pascal}Test.php", self::unitTest($ns, $pascal));
        file_put_contents("$dir/tests/InitTest.php", self::initTest($ns));
        file_put_contents("$dir/docs/README.md", "# $id\n\nواحد $kind `$name` — اسکلت چندفایلی (ساخته‌شده با `tavaan make:$kind`).\n");
        fwrite(STDOUT, "ساخته شد: $base/$name — ۱۱ فایل (multi-file unit)\n");
        fwrite(STDOUT, "  $manifestName.json · init.php · contracts/{$pascal}Contract.php\n");
        fwrite(STDOUT, "  src/$pascal.php · src/{$pascal}Factory.php · exceptions/{$pascal}Exception.php\n");
        fwrite(STDOUT, "  config/defaults.php · tests/{$pascal}Test.php · tests/InitTest.php · docs/README.md\n");
        return 0;
    }

    private static function manifestJson(string $kind, string $id, string $contractFqcn): string
    {
        $contractJson = str_replace('\\', '\\\\', $contractFqcn);

        return "{\n  \"kind\": \"$kind\",\n  \"id\": \"$id\",\n  \"contract\": \"$contractJson\",\n  \"contract_version\": \"^1.0\",\n  \"standalone\": { \"init\": \"init.php\" },\n  \"profile\": [\"shared\", \"full\"],\n  \"survival\": \"vital\",\n  \"depends_on\": [],\n  \"version\": \"0.1.0\"\n}\n";
    }

    private static function initPhp(string $ns, string $id, string $manifestName): string
    {
        $prefix = str_replace('\\\\', '\\', $ns) . '\\\\';
        return <<<PHP
<?php
declare(strict_types=1);
namespace $ns;

if (\\defined('TAVAAN_KERNEL_ACTIVE') && \\TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}
\\spl_autoload_register(static function (string \$class) use (): void {
    \$prefix = '$prefix';
    if (!\\str_starts_with(\$class, \$prefix)) { return; }
    \$rest = \\str_replace('\\\\', '/', \\substr(\$class, \\strlen(\$prefix)));
    foreach (['src', 'contracts', 'exceptions'] as \$sub) {
        \$p = __DIR__ . '/' . \$sub . '/' . \$rest . '.php';
        if (\\is_file(\$p)) { require \$p; return; }
    }
});
\$options = require __DIR__ . '/config/defaults.php';
PHP;
    }

    private static function contractFile(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns;\n\ninterface {$pascal}Contract\n{\n    // قرارداد اختصاصی واحد را اینجا تعریف کنید.\n}\n";
    }

    private static function mainClass(string $ns, string $pascal, string $contractFqcn, string $contractShort, string $id): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns;\n\nuse $contractFqcn;\nuse Tavaan\\Core\\Contracts\\LifecycleContract;\nuse Tavaan\\Core\\Contracts\\Manifest;\n\nfinal class $pascal implements $contractShort\n{\n    private string \$state = LifecycleContract::STATE_NEW;\n\n    public function register(): void { \$this->state = LifecycleContract::STATE_REGISTERED; }\n    public function boot(): void { \$this->state = LifecycleContract::STATE_BOOTED; }\n    public function shutdown(): void { \$this->state = LifecycleContract::STATE_SHUTDOWN; }\n    public function state(): string { return \$this->state; }\n    public function isHealthy(): bool { return \$this->state === LifecycleContract::STATE_BOOTED; }\n\n    public function manifest(): Manifest\n    {\n        return new Manifest(id: '$id', version: '0.1.0', name: '$pascal');\n    }\n}\n";
    }

    private static function factory(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns;\n\nfinal class {$pascal}Factory\n{\n    public static function create(): $pascal\n    {\n        return new $pascal();\n    }\n}\n";
    }

    private static function enumFile(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns\\Enums;\n\nenum {$pascal}Type: string\n{\n    case Default = 'default';\n}\n";
    }

    private static function domainEntity(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns\\Domain;\n\nfinal readonly class {$pascal}Entity\n{\n    public function __construct(public int \$id, public string \$name) {}\n}\n";
    }

    private static function useCase(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns\\Application;\n\nuse $ns\\Domain\\{$pascal}Entity;\n\nfinal class {$pascal}UseCase\n{\n    public function create(int \$id, string \$name): {$pascal}Entity\n    {\n        return new {$pascal}Entity(\$id, \$name);\n    }\n}\n";
    }

    private static function exceptionFile(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $ns\\Exceptions;\n\nuse Tavaan\\Exception\\TavaanException;\n\nclass {$pascal}Exception extends TavaanException\n{\n    protected const CODE = 9001;\n    public const MESSAGE_ID = 'ERR_$pascal';\n    protected const DEFAULT_MESSAGE = 'خطای واحد $pascal';\n}\n";
    }

    private static function unitTest(string $ns, string $pascal): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nuse $ns\\$pascal;\nuse $ns\\{$pascal}Factory;\nuse Tavaan\\Tests\\TestRunner;\n\nreturn static function (TestRunner \$t): void {\n    \$t->run('$pascal بوت می‌شود', function () use (\$t): void {\n        \$u = {$pascal}Factory::create();\n        \$u->register(); \$u->boot();\n        \$t->assertTrue(\$u->isHealthy());\n        \$u->shutdown();\n    });\n};\n";
    }

    private static function initTest(string $ns): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nuse Tavaan\\Tests\\TestRunner;\n\nreturn static function (TestRunner \$t): void {\n    \$t->run('init.php درون فریمورک بی‌اثر است', function () use (\$t): void {\n        \$t->assertTrue(\\defined('TAVAAN_KERNEL_ACTIVE'));\n        \$r = require __DIR__ . '/../init.php';\n        \$t->assertTrue(\$r === null);\n    });\n};\n";
    }
}
