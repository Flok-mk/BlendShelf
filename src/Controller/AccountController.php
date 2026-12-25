<?php

declare(strict_types=1);

namespace BlendShelf\Controller;

use BlendShelf\Http\Session;
use BlendShelf\Http\View;
use BlendShelf\Service\AccountService;
use DomainException;

final class AccountController
{
    public function __construct(private View $view, private Session $session, private AccountService $service)
    {
    }

    public function form(bool $register, bool $submit): void
    {
        $error = null;
        if ($submit) {
            try {
                $user = $register ? $this->service->register($_POST) : $this->service->login($_POST);
                $this->session->login($user->id);
                redirect('/');
                return;
            } catch (DomainException $failure) {
                $error = $failure->getMessage();
            }
        }
        $this->view->render('account', $register ? 'Создать аккаунт' : 'Войти',
            ['register' => $register, 'error' => $error, 'input' => $submit ? $_POST : []], $error ? 422 : 200);
    }

    public function profile(bool $submit): void
    {
        $user = $this->service->user($this->session->userId());
        if (!$user) {
            redirect('/login');
            return;
        }
        $error = null;
        if ($submit) {
            try {
                $this->service->appearance($user, $_POST, $_FILES);
                $this->session->flash('Профиль обновлён.');
                redirect('/?author=' . $user->id);
                return;
            } catch (DomainException $failure) {
                $error = $failure->getMessage();
            }
        }
        $this->view->render('profile', 'Редактировать профиль',
            ['error' => $error, 'banners' => AccountService::BANNERS], $error ? 422 : 200);
    }

    public function logout(): void
    {
        $this->session->logout();
        redirect('/');
    }
}
