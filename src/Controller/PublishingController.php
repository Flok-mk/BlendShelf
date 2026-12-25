<?php

declare(strict_types=1);

namespace BlendShelf\Controller;

use BlendShelf\Http\HttpError;
use BlendShelf\Http\Session;
use BlendShelf\Http\View;
use BlendShelf\Model\Asset;
use BlendShelf\Model\User;
use BlendShelf\Service\PublishingService;
use DomainException;

final class PublishingController
{
    public function __construct(
        private View $view,
        private Session $session,
        private PublishingService $service,
        private ?User $user,
    ) {
    }

    public function saves(Asset $asset, bool $submit): void
    {
        if (!$this->user) {
            throw new HttpError(401, 'Войди в аккаунт.');
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            echo json_encode($this->service->saves($this->user, $asset, $submit ? $_POST : null), JSON_THROW_ON_ERROR);
        } catch (DomainException $error) {
            http_response_code(422);
            echo json_encode(['error' => $error->getMessage()]);
        }
    }

    public function order(Asset $asset): void
    {
        if (!$this->user || $this->user->id !== $asset->author_id) {
            throw new HttpError(403, 'Изменять коллекцию может только автор.');
        }
        try {
            $this->service->reorder($this->user, $asset, $_POST);
        } catch (DomainException $error) {
            $this->session->flash($error->getMessage(), true);
        }
        redirect(asset_url($asset->slug));
    }

    public function form(bool $submit, ?Asset $asset = null, bool $editing = false): void
    {
        if ($this->user === null) {
            redirect('/login');
            return;
        }
        if ($asset !== null && $asset->author_id !== $this->user->id) {
            throw new HttpError(403, 'Изменять публикацию может только автор.');
        }
        $error = null;
        if ($submit) {
            try {
                if ($editing) {
                    $this->service->edit($this->user, $asset, $_POST, $_FILES);
                    $this->session->flash('Изменения сохранены.');
                    redirect(asset_url($asset->slug));
                    return;
                }
                $slug = $this->service->publish($this->user, $_POST, $_FILES, $asset);
                $this->session->flash($asset === null ? 'Ассет опубликован.' : 'Новая версия опубликована.');
                redirect('/assets/' . $slug);
                return;
            } catch (DomainException $failure) {
                $error = $failure->getMessage();
            }
        }
        $input = $submit ? $_POST : ($editing ? $this->service->editForm($asset) : []);
        if (!$submit && !$asset && isset($_GET['add'])) {
            $input['members'] = [$_GET['add']];
        }
        $title = $editing ? 'Редактировать публикацию' : ($asset === null ? 'Опубликовать ассет' : 'Добавить версию');
        $data = $this->service->form($asset, $input);
        if ($data['type'] === 'collections' && !$editing) {
            $title = 'Изменить состав коллекции';
        }
        $this->view->render('publish', $title, [
            ...$data, 'asset' => $asset, 'editing' => $editing, 'input' => $input, 'error' => $error,
        ], $error ? 422 : 200);
    }
}
