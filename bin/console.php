<?php

declare(strict_types=1);

use BlendShelf\Data\Database;
use BlendShelf\Data\Installer;

require dirname(__DIR__) . '/bootstrap/autoload.php';

$root = dirname(__DIR__);
$command = $argv[1] ?? '';
$storage = $root . '/storage';
$filename = $storage . '/blendshelf.sqlite';

try {
    if ($command === 'init') {
        if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
            throw new RuntimeException('Не удалось создать каталог storage.');
        }
        $db = new Database($filename);
        $installer = new Installer($db, $root);
        $installer->initialize();
        echo "База данных готова.\n";
    } elseif ($command === 'versions') {
        echo implode(', ', \BlendShelf\Data\BlenderVersions::list(true)) . PHP_EOL;
    } else {
        echo "php bin/console.php init\n";
        echo "php bin/console.php versions\n";
    }
} catch (Throwable $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
