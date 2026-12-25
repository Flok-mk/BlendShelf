<?php

declare(strict_types=1);

namespace BlendShelf\Controller;

use BlendShelf\Http\HttpError;
use BlendShelf\Http\Session;
use BlendShelf\Http\View;
use BlendShelf\Model\Asset;
use BlendShelf\Model\User;
use BlendShelf\Service\AccountService;
use BlendShelf\Service\CatalogService;
use BlendShelf\Service\UserInput;
use DomainException;

final class CatalogController
{
    public function __construct(
        private View $view,
        private Session $session,
        private CatalogService $catalog,
        private AccountService $accounts,
        private ?User $user,
    ) {
    }

    public function index(bool $favorites = false, bool $history = false): void
    {
        if ($favorites && $this->user === null) {
            redirect('/login');
            return;
        }
        $this->view->render('catalog', $favorites ? 'Избранное' : 'Каталог ассетов',
            $this->catalog->browse($_GET, $favorites ? $this->user->id : null, $history ? ($_SESSION['recent'] ?? []) : null, $this->user?->id));
    }

    public function show(string $slug): void
    {
        $version = UserInput::id($_GET['version'] ?? null);
        $rig = UserInput::id($_GET['rig'] ?? null);
        $data = $this->catalog->detail($slug, $version, $rig, $this->user);
        if ($data === null) {
            throw new HttpError(404, 'Ассет или версия не найдены.');
        }
        $_SESSION['recent'] = array_slice(array_unique([$data['asset']->id, ...($_SESSION['recent'] ?? [])]), 0, 80);
        $this->view->render('asset', $data['asset']->title, $data);
    }

    public function choices(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->catalog->choices(UserInput::text($_GET, 'q')), JSON_THROW_ON_ERROR);
    }

    public function activity(string $slug, string $action): void
    {
        if ($this->user === null) {
            redirect('/login');
            return;
        }
        $asset = $this->catalog->find($slug) ?? throw new HttpError(404, 'Ассет не найден.');
        if ($action === 'favorite') {
            $this->accounts->favorite($this->user, $asset, ($_POST['set'] ?? null) === '1');
        } else {
            try {
                $this->accounts->review($this->user, $asset, $_POST);
                $this->session->flash('Отзыв сохранён.');
            } catch (DomainException $error) {
                $this->session->flash($error->getMessage(), true);
            }
        }
        if ($action === 'favorite' && ($_POST['inline'] ?? '') === '1') {
            http_response_code(204);
            return;
        }
        $release = UserInput::id($_POST['version'] ?? null);
        redirect('/assets/' . $asset->slug . ($release === null ? '' : '?version=' . $release)
            . ($action === 'review' ? '#reviews' : ''));
    }

    public function asset(string $slug): Asset
    {
        return $this->catalog->find($slug) ?? throw new HttpError(404, 'Ассет не найден.');
    }
}
