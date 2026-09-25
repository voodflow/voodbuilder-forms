<?php

declare(strict_types=1);

/**
 * Package-local PHPUnit bootstrap.
 *
 * Registers Vforms PSR-4 mappings so unit tests run even when the host app
 * Composer metadata still points at the pre-rename package name.
 */
$root = dirname(__DIR__);
$hostAutoload = $root . '/../../../vendor/autoload.php';

if (! is_file($hostAutoload)) {
    fwrite(STDERR, "Host vendor/autoload.php not found at {$hostAutoload}\n");
    exit(1);
}

require $hostAutoload;

$loader = new class
{
    /** @var array<string, string> */
    private array $prefixes = [];

    public function addPsr4(string $prefix, string $baseDir): void
    {
        $this->prefixes[$prefix] = rtrim($baseDir, '/') . '/';
    }

    public function register(): void
    {
        spl_autoload_register(function (string $class): void {
            foreach ($this->prefixes as $prefix => $baseDir) {
                if (! str_starts_with($class, $prefix)) {
                    continue;
                }

                $relative = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                $file = $baseDir . $relative;
                if (is_file($file)) {
                    require $file;
                }
            }
        });
    }
};

$loader->addPsr4('Voodflow\\Vforms\\', $root . '/src');
$loader->addPsr4('Voodflow\\Vforms\\Tests\\', $root . '/tests');
$loader->addPsr4('Voodflow\\Voodbuilder\\Modules\\Forms\\', $root . '/src/Modules/Forms');
$loader->register();
