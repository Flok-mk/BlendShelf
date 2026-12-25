<?php

declare(strict_types=1);

namespace BlendShelf\Controller;

use BlendShelf\Http\HttpError;
use BlendShelf\Model\Asset;
use BlendShelf\Model\User;
use BlendShelf\Service\MediaService;

final class MediaController
{
    public function __construct(private MediaService $media, private ?User $user)
    {
    }

    public function download(Asset $asset, int $release, int $file): void
    {
        $entry = $this->media->download($asset, $release, $file)
            ?? throw new HttpError(404, 'У выбранной версии нет такого файла.');
        $path = $this->media->localPath($entry->path);
        if ($path === null && $entry->url === null) {
            throw new HttpError(404, 'Файл недоступен.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
            $this->media->track($entry, $this->user);
        }
        if ($entry->url !== null) {
            redirect($entry->url, 302);
            return;
        }
        header('Content-Disposition: attachment; filename="asset.blend"; filename*=UTF-8\'\'' . rawurlencode($entry->name));
        $this->stream($path, 'application/octet-stream');
    }

    public function image(int $id): void
    {
        $preview = $this->media->image($id, is_string($_GET['key'] ?? null) ? $_GET['key'] : '') ?? throw new HttpError(404, 'Превью не найдено.');
        if ($preview->url !== null) {
            redirect($preview->url, 302);
            return;
        }
        $path = $this->media->localPath($preview->path);
        if ($path === null) {
            throw new HttpError(404, 'Изображение недоступно.');
        }
        $mime = match (pathinfo($path, PATHINFO_EXTENSION)) {
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp',
            default => throw new HttpError(404, 'Изображение недоступно.'),
        };
        header('Cache-Control: private, no-cache');
        $this->stream($path, $mime);
    }

    public function appearance(int $id, string $field): void
    {
        header('Cache-Control: private, no-cache');
        $path = $this->media->appearance($id, $field);
        if (!$path) {
            redirect('/static/avatar.svg', 302);
            return;
        }
        if (str_starts_with($path, '/static/')) {
            redirect($path, 302);
            return;
        }
        $mime = match (pathinfo($path, PATHINFO_EXTENSION)) {
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp',
            default => throw new HttpError(404, 'Изображение недоступно.'),
        };
        $this->stream($path, $mime);
    }

    public function video(int $id): void
    {
        $clip = $this->media->video($id);
        $path = $this->media->localPath($clip?->path) ?? throw new HttpError(404, 'Видеопревью недоступно.');
        header('Cache-Control: public, max-age=3600');
        $this->stream($path, 'video/mp4');
    }

    private function stream(string $path, string $mime): void
    {
        session_write_close();
        $length = filesize($path);
        $start = 0;
        $end = $length - 1;
        $range = $_SERVER['HTTP_RANGE'] ?? null;
        header('Accept-Ranges: bytes');
        if (is_string($range)) {
            if (!preg_match('/^bytes=([0-9]*)-([0-9]*)$/D', $range, $matches)
                || ($matches[1] === '' && ($matches[2] === '' || (int) $matches[2] === 0))) {
                $this->invalidRange($length);
                return;
            }
            if ($matches[1] === '') {
                $start = max(0, $length - (int) $matches[2]);
            } else {
                $start = (int) $matches[1];
                $end = $matches[2] === '' ? $end : min($end, (int) $matches[2]);
            }
            if ($start > $end) {
                $this->invalidRange($length);
                return;
            }
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$length}");
        }
        $remaining = $end - $start + 1;
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $remaining);
        if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
            return;
        }
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            return;
        }
        fseek($stream, $start);
        while ($remaining > 0 && !feof($stream) && !connection_aborted()) {
            $chunk = fread($stream, min(65536, $remaining));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $remaining -= strlen($chunk);
            echo $chunk;
        }
        fclose($stream);
    }

    private function invalidRange(int $length): void
    {
        http_response_code(416);
        header("Content-Range: bytes */{$length}");
        header('Content-Length: 0');
    }
}
