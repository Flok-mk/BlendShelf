<?php

declare(strict_types=1);

namespace BlendShelf\Http;

use BlendShelf\Model\User;

final class View
{
    public function __construct(private string $root, private Session $session, private ?User $user)
    {
    }

    public function render(string $template, string $title, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        $user = $this->user;
        $token = $this->session->token();
        $notice = $this->session->notice();
        extract($data, EXTR_SKIP);
        require $this->root . '/templates/layout.php';
    }
}
