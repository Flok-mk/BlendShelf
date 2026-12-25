<?php

declare(strict_types=1);

use BlendShelf\Controller\AccountController;
use BlendShelf\Controller\CatalogController;
use BlendShelf\Controller\MediaController;
use BlendShelf\Controller\PublishingController;
use BlendShelf\Data\AccountRepository;
use BlendShelf\Data\CatalogRepository;
use BlendShelf\Data\Database;
use BlendShelf\Data\LocalFiles;
use BlendShelf\Data\PublishingRepository;
use BlendShelf\Data\Schema;
use BlendShelf\Http\HttpError;
use BlendShelf\Http\Session;
use BlendShelf\Http\View;
use BlendShelf\Service\AccountService;
use BlendShelf\Service\CatalogService;
use BlendShelf\Service\MediaService;
use BlendShelf\Service\PublishingService;

require __DIR__ . '/helpers.php';
$root = dirname(__DIR__);
$database = $root . '/storage/blendshelf.sqlite';
if (!is_file($database)) {
    throw new HttpError(503, 'Сначала инициализируй каталог командой php bin/console.php init.');
}

$db = new Database($database);
(new Schema($db))->upgrade();
$session = new Session();
$catalogData = new CatalogRepository($db, $session->userId());
$accountData = new AccountRepository($db);
$publishingData = new PublishingRepository($db);
$storage = new LocalFiles($root . '/storage');
$accounts = new AccountService($accountData, $storage);
$user = $accounts->user($session->userId());
$view = new View($root, $session, $user);

return [
    'view' => $view,
    'session' => $session,
    'catalog' => new CatalogController($view, $session, new CatalogService($catalogData), $accounts, $user),
    'account' => new AccountController($view, $session, $accounts),
    'publishing' => new PublishingController($view, $session,
        new PublishingService($publishingData, $catalogData, $storage, $accountData), $user),
    'media' => new MediaController(new MediaService($catalogData, $accountData, $storage), $user),
];
