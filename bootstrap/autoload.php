<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$composer = $root . '/vendor/autoload.php';
if (is_file($composer)) {
    require_once $composer;
} else {
    // The project has no third-party packages. This PSR-4 loader also supports portable PHP.
    spl_autoload_register(static function (string $class) use ($root): void {
        $prefix = 'BlendShelf\\';
        if (str_starts_with($class, $prefix)) {
            $file = $root . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}
