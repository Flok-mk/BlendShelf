<?php

declare(strict_types=1);

namespace BlendShelf\Data;

use BlendShelf\Model\Download;
use BlendShelf\Model\Favorite;
use BlendShelf\Model\Review;
use BlendShelf\Model\User;

final class AccountRepository
{
    public function __construct(private Database $db)
    {
    }

    public function user(int $id): ?User
    {
        return $this->db->one('SELECT * FROM users WHERE id = ?', [$id], User::class);
    }

    public function appearance(int $id, ?string $avatar, ?string $banner): void
    {
        $this->db->run('UPDATE users SET avatar=?, banner=? WHERE id=?', [$avatar, $banner, $id]);
    }

    public function byEmail(string $email): ?User
    {
        return $this->db->one('SELECT * FROM users WHERE email = ?', [$email], User::class);
    }

    public function byNickname(string $key): ?User
    {
        return $this->db->one('SELECT * FROM users WHERE nickname_key = ?', [$key], User::class);
    }

    public function register(string $nickname, string $key, string $email, string $hash): ?User
    {
        return $this->db->one(
            'INSERT INTO users (role_id, name, nickname, nickname_key, email, password_hash) VALUES
            ((SELECT id FROM roles WHERE slug = \'member\'), ?, ?, ?, ?, ?) ON CONFLICT DO NOTHING RETURNING *',
            [$nickname, $nickname, $key, $email, $hash],
            User::class
        );
    }

    public function favorite(int $user, int $asset): ?Favorite
    {
        return $this->db->one('SELECT * FROM favorites WHERE user_id = ? AND asset_id = ?', [$user, $asset],
            Favorite::class);
    }

    public function saveFavorite(int $user, int $asset, bool $set): void
    {
        if ($set) {
            $this->db->run('INSERT INTO favorites (user_id, asset_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$user, $asset]);
        } else {
            $this->db->run('DELETE FROM favorites WHERE user_id = ? AND asset_id = ?', [$user, $asset]);
        }
    }

    public function reviews(int $asset): array
    {
        $rows = $this->db->many('SELECT r.*, COALESCE(u.nickname, u.name) AS author FROM reviews r JOIN users u ON u.id = r.user_id
            WHERE r.asset_id = ? ORDER BY r.updated_at DESC, r.id DESC', [$asset]);

        return array_map(static function (array $row): array {
            $author = $row['author'];
            unset($row['author']);
            return ['review' => new Review(...$row), 'author' => $author];
        }, $rows);
    }

    public function saveReview(int $user, int $asset, int $rating, string $body): void
    {
        $this->db->run('INSERT INTO reviews (user_id, asset_id, rating, body) VALUES (?, ?, ?, ?)
            ON CONFLICT(user_id, asset_id) DO UPDATE SET rating = excluded.rating, body = excluded.body,
            updated_at = CURRENT_TIMESTAMP', [$user, $asset, $rating, $body]);
    }

    public function logDownload(int $file, ?int $user): Download
    {
        return $this->db->one('INSERT INTO downloads (file_id, user_id) VALUES (?, ?) RETURNING *',
            [$file, $user], Download::class);
    }
}
