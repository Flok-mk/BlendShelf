<?php

declare(strict_types=1);

namespace BlendShelf\Data;

use RuntimeException;

final class LocalFiles
{
    public function __construct(private string $storage)
    {
    }

    public function path(string $key): ?string
    {
        if (!preg_match('~^(files|previews|videos)/[a-zA-Z0-9._-]+$~D', $key)) {
            return null;
        }
        $path = $this->storage . '/' . $key;

        return is_file($path) ? $path : null;
    }

    public function store(array $upload, string $directory, string $extension): string
    {
        $directoryPath = $this->storage . '/' . $directory;
        if (!is_dir($directoryPath) && !mkdir($directoryPath, 0775, true) && !is_dir($directoryPath)) {
            throw new RuntimeException('Не удалось создать каталог файлов.');
        }
        $key = $directory . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($upload['tmp_name'], $this->storage . '/' . $key)) {
            throw new RuntimeException('Не удалось сохранить файл.');
        }

        return $key;
    }

    public function remove(string $key): void
    {
        $path = $this->path($key);
        if ($path !== null && !unlink($path)) {
            error_log('Could not roll back file ' . $key);
        }
    }
}
