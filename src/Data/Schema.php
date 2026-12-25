<?php

declare(strict_types=1);

namespace BlendShelf\Data;

final class Schema
{
    public const VERSION = 5;

    public function __construct(private Database $db)
    {
    }

    public function upgrade(): void
    {
        $this->db->changeSchema(1, 2, function (): void {
            $this->db->run('ALTER TABLE users ADD COLUMN nickname TEXT');
            $this->db->run('ALTER TABLE users ADD COLUMN nickname_key TEXT');
            $this->db->run('CREATE UNIQUE INDEX users_nickname_key ON users (nickname_key)');
            $this->db->run('ALTER TABLE assets ADD COLUMN external_files_checked_at INTEGER');
            $this->db->run("UPDATE assets AS a SET external_files_checked_at = CAST(strftime('%s', 'now') AS INTEGER)
                WHERE a.external_key IS NOT NULL AND EXISTS (
                    SELECT 1 FROM asset_versions v JOIN asset_files f ON f.version_id = v.id
                    WHERE v.asset_id = a.id
                )");
            $this->restoreNicknames();
        });
        $this->db->changeSchema(2, 3, function (): void {
            $this->db->run('ALTER TABLE asset_versions ADD COLUMN rig_version_id INTEGER REFERENCES rig_versions(id)');
            $this->db->run('ALTER TABLE assets ADD COLUMN node_type TEXT');
            $this->db->run('UPDATE asset_versions SET rig_version_id = (
                SELECT rig_version_id FROM animation_previews WHERE version_id = asset_versions.id ORDER BY id LIMIT 1
            )');
            $this->db->run('CREATE TABLE collection_items (
    collection_version_id INTEGER NOT NULL REFERENCES asset_versions(id) ON DELETE CASCADE,
    member_version_id INTEGER NOT NULL REFERENCES asset_versions(id),
    position INTEGER NOT NULL,
    PRIMARY KEY (collection_version_id, member_version_id),
    UNIQUE (collection_version_id, position)
)');
            $this->db->run("INSERT INTO categories (slug,name) VALUES ('nodes','Сборки нод'), ('addons','Аддоны и расширения'),
    ('collections','Коллекции') ON CONFLICT DO NOTHING");
        });
        $this->db->changeSchema(3, 4, function (): void {
            $this->db->run("ALTER TABLE assets ADD COLUMN visibility TEXT NOT NULL DEFAULT 'public' CHECK (visibility IN ('public','private','unlisted'));");
        });
        $this->db->changeSchema(4, 5, function (): void {
            $this->db->run('ALTER TABLE users ADD COLUMN avatar TEXT');
            $this->db->run('ALTER TABLE users ADD COLUMN banner TEXT');
        });
    }

    private function restoreNicknames(): void
    {
        $users = $this->db->many("SELECT u.id, u.name FROM users u JOIN roles r ON r.id = u.role_id
            WHERE r.slug = 'member' ORDER BY u.id");
        $assigned = [];
        $duplicates = [];
        foreach ($users as $user) {
            $id = $user['id'];
            $base = trim(preg_replace('/[^\p{L}\p{N}_.-]+/u', '_', $user['name']) ?? '', '_.-');
            $base = mb_substr($base, 0, 45);
            if (mb_strlen($base) < 2) {
                $base = 'user-' . $id;
            }
            $key = mb_strtolower($base);
            if (isset($assigned[$key])) {
                $duplicates[] = [$id, $base];
                continue;
            }
            $assigned[$key] = true;
            $this->setNickname($id, $base, $key);
        }
        foreach ($duplicates as [$id, $base]) {
            $suffix = '-' . $id;
            $nickname = mb_substr($base, 0, 45 - strlen($suffix)) . $suffix;
            $attempt = 1;
            while (isset($assigned[mb_strtolower($nickname)])) {
                $extra = $suffix . '-' . $attempt++;
                $nickname = mb_substr($base, 0, 45 - strlen($extra)) . $extra;
            }
            $key = mb_strtolower($nickname);
            $assigned[$key] = true;
            $this->setNickname($id, $nickname, $key);
        }
    }

    private function setNickname(int $id, string $nickname, string $key): void
    {
        $this->db->run('UPDATE users SET nickname = ?, nickname_key = ? WHERE id = ?', [$nickname, $key, $id]);
    }
}
