<?php

declare(strict_types=1);

use BlendShelf\Http\HttpError;

require dirname(__DIR__) . '/bootstrap/autoload.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
$app = [];
try {
    $app = require dirname(__DIR__) . '/bootstrap/app.php';
    $method = $_SERVER['REQUEST_METHOD'];
    $path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $read = in_array($method, ['GET', 'HEAD'], true);
    $post = $method === 'POST';
    if ($post) {
        if ($_POST === [] && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new HttpError(413, 'Не удалось прочитать форму. Проверь суммарный размер загружаемых файлов.');
        }
        $app['session']->verify($_POST['_token'] ?? null);
    }

    $catalog = $app['catalog'];
    $media = $app['media'];
    if ($read && $path === '/') {
        $catalog->index();
    } elseif ($read && $path === '/history') {
        $catalog->index(false, true);
    } elseif ($read && $path === '/catalog/choices') {
        $catalog->choices();
    } elseif ($read && $path === '/favorites') {
        $catalog->index(true);
    } elseif (($read || $post) && in_array($path, ['/login', '/register'], true)) {
        $app['account']->form($path === '/register', $post);
    } elseif (($read || $post) && $path === '/profile/edit') {
        $app['account']->profile($post);
    } elseif ($read && preg_match('~^/users/([1-9][0-9]*)/(avatar|banner)$~D', $path, $parts)) {
        $media->appearance((int) $parts[1], $parts[2]);
    } elseif ($post && $path === '/logout') {
        $app['account']->logout();
    } elseif (($read || $post) && $path === '/publish') {
        $app['publishing']->form($post);
    } elseif (($read || $post) && preg_match('~^/assets/([a-z0-9_-]+)/edit$~D', $path, $parts)) {
        $app['publishing']->form($post, $catalog->asset($parts[1]), true);
    } elseif ($post && preg_match('~^/assets/([a-z0-9_-]+)/order$~D', $path, $parts)) {
        $app['publishing']->order($catalog->asset($parts[1]));
    } elseif (($read || $post) && preg_match('~^/assets/([a-z0-9_-]+)/releases/new$~D', $path, $parts)) {
        $app['publishing']->form($post, $catalog->asset($parts[1]));
    } elseif (($read || $post) && preg_match('~^/assets/([a-z0-9_-]+)/saves$~D', $path, $parts)) {
        $app['publishing']->saves($catalog->asset($parts[1]), $post);
    } elseif ($post && preg_match('~^/assets/([a-z0-9_-]+)/(favorite|review)$~D', $path, $parts)) {
        $catalog->activity($parts[1], $parts[2]);
    } elseif ($read && preg_match('~^/assets/([a-z0-9_-]+)/download/([1-9][0-9]*)/([1-9][0-9]*)$~D', $path, $parts)) {
        $media->download($catalog->asset($parts[1]), (int) $parts[2], (int) $parts[3]);
    } elseif ($read && preg_match('~^/assets/([a-z0-9_-]+)$~D', $path, $parts)) {
        $catalog->show($parts[1]);
    } elseif ($read && preg_match('~^/preview/([1-9][0-9]*)$~D', $path, $parts)) {
        $media->image((int) $parts[1]);
    } elseif ($read && preg_match('~^/video/([1-9][0-9]*)$~D', $path, $parts)) {
        $media->video((int) $parts[1]);
    } else {
        throw new HttpError(404, 'Страница не найдена.');
    }
} catch (Throwable $failure) {
    $status = $failure instanceof HttpError ? $failure->status : 500;
    $message = $failure instanceof HttpError ? $failure->getMessage() : 'Не удалось выполнить запрос.';
    if ($status === 500) {
        error_log((string) $failure);
    }
    if (isset($app['view'])) {
        $app['view']->render('error', 'Ошибка ' . $status, ['message' => $message, 'status' => $status], $status);
    } else {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $message;
    }
}
