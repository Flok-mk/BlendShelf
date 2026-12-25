<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use BlendShelf\Data\AccountRepository;
use BlendShelf\Model\Asset;
use BlendShelf\Model\User;
use BlendShelf\Data\LocalFiles;
use DomainException;
use Throwable;

final class AccountService
{
    public const BANNERS = ['the-end', 'underwater', 'christmas-2025'];

    public function __construct(private AccountRepository $accounts, private LocalFiles $storage)
    {
    }

    public function user(?int $id): ?User
    {
        return $id === null ? null : $this->accounts->user($id);
    }

    public function appearance(User $user, array $input, array $uploads): void
    {
        $values = ['avatar' => $user->avatar, 'banner' => $user->banner];
        $new = [];
        try {
            foreach ($values as $field => $previous) {
                $choice = UserInput::text($input, $field . '_choice');
                if ($choice === 'keep' && ($uploads[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $choice = 'upload';
                }
                if ($choice === 'reset') {
                    $values[$field] = null;
                } elseif ($field === 'banner' && in_array($choice, self::BANNERS, true)) {
                    $values[$field] = $choice;
                } elseif ($choice === 'upload') {
                    $file = $uploads[$field] ?? null;
                    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
                        || !is_uploaded_file($file['tmp_name']) || $file['size'] > 8388608) {
                        throw new DomainException('Выбери изображение размером до 8 МБ.');
                    }
                    $values[$field] = $new[] = $this->storage->store($file, 'previews', ImageUpload::extension($file));
                }
            }
            $this->accounts->appearance($user->id, $values['avatar'], $values['banner']);
        } catch (Throwable $failure) {
            foreach ($new as $key) {
                $this->storage->remove($key);
            }
            throw $failure;
        }
        foreach ($values as $field => $value) {
            $previous = $user->$field;
            if ($previous && $previous !== $value && str_starts_with($previous, 'previews/')) {
                $this->storage->remove($previous);
            }
        }
    }

    public function register(array $input): User
    {
        $nickname = UserInput::text($input, 'nickname') ?: UserInput::text($input, 'name');
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}_.-]{1,44}$/uD', $nickname)) {
            throw new DomainException('Ник должен начинаться с буквы или цифры и содержать от 2 до 45 знаков. Подойдут буквы, цифры, точка, дефис и подчёркивание.');
        }
        $email = strtolower(UserInput::text($input, 'email'));
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new DomainException('Укажи корректный адрес электронной почты.');
        }
        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new DomainException('Пароль должен содержать от 8 до 72 байт.');
        }

        $key = mb_strtolower($nickname);
        $user = $this->accounts->register($nickname, $key, $email, password_hash($password, PASSWORD_DEFAULT));
        if ($user === null) {
            throw new DomainException($this->accounts->byNickname($key) !== null
                ? 'Этот ник уже занят.'
                : 'Аккаунт с такой почтой уже существует.');
        }

        return $user;
    }

    public function login(array $input): User
    {
        $login = UserInput::text($input, 'nickname') ?: UserInput::text($input, 'email');
        $user = str_contains($login, '@')
            ? $this->accounts->byEmail(strtolower($login))
            : $this->accounts->byNickname(mb_strtolower($login));
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if ($user === null || $user->password_hash === '' || strlen($password) > 72 || str_contains($password, "\0")
            || !password_verify($password, $user->password_hash)) {
            throw new DomainException('Проверь ник или почту и пароль.');
        }

        return $user;
    }

    public function favorite(User $user, Asset $asset, bool $set): void
    {
        $this->accounts->saveFavorite($user->id, $asset->id, $set);
    }

    public function review(User $user, Asset $asset, array $input): void
    {
        $rating = UserInput::id($input['rating'] ?? null);
        if ($rating === null || $rating > 5) {
            throw new DomainException('Выбери оценку от 1 до 5.');
        }
        $body = UserInput::requireText($input, 'body', 'Отзыв', 1200, 3);
        $this->accounts->saveReview($user->id, $asset->id, $rating, $body);
    }
}
