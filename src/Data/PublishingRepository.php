<?php

declare(strict_types=1);

namespace BlendShelf\Data;

use BlendShelf\Model\AssetTag;

final class PublishingRepository
{
    public function __construct(private Database $db)
    {
    }

    public function transaction(callable $operation): mixed
    {
        return $this->db->transaction($operation);
    }

    public function localAsset(int $author, int $category, int $license, string $slug, string $title, string $description): int
    {
        return $this->db->insert('INSERT INTO assets (source_id, author_id, category_id, license_id, slug, title, description)
            VALUES ((SELECT id FROM sources WHERE slug = \'local\'), ?, ?, ?, ?, ?, ?)',
            [$author, $category, $license, $slug, $title, $description]);
    }

    public function edit(int $asset, int $author, string $title, string $description, int $license): void
    {
        $this->db->run('UPDATE assets SET title=?, description=?, license_id=? WHERE id=? AND author_id=?',
            [$title, $description, $license, $asset, $author]);
    }

    public function collectionLicense(): int
    {
        $this->db->run("INSERT INTO licenses(name,url) VALUES ('Указана у каждого ассета','#members') ON CONFLICT DO NOTHING");
        return (int) $this->db->run("SELECT id FROM licenses WHERE url='#members'")->fetchColumn();
    }

    public function quickCollection(int $author, string $title, string $access, int $member): void
    {
        $this->transaction(function () use ($author, $title, $access, $member): void {
            $license = $this->collectionLicense();
            $category = (int) $this->db->run("SELECT id FROM categories WHERE slug='collections'")->fetchColumn();
            $id = $this->localAsset($author, $category, $license, 'list-' . bin2hex(random_bytes(16)), $title, '');
            $this->visibility($id, $access);
            $this->collection($this->release($id, '1.0', null, ''), [$member]);
        });
    }

    public function visibility(int $asset, string $visibility): void
    {
        $this->db->run('UPDATE assets SET visibility=? WHERE id=?', [$visibility, $asset]);
    }

    public function release(int $asset, string $number, ?string $blender, string $notes): ?int
    {
        $row = $this->db->one('INSERT INTO asset_versions (asset_id, version, blender_version, notes) VALUES (?, ?, ?, ?)
            ON CONFLICT(asset_id, version) DO NOTHING RETURNING id', [$asset, $number, $blender, $notes]);

        return $row['id'] ?? null;
    }

    public function file(int $version, string $label, string $name, ?string $path, ?string $url, ?int $bytes): void
    {
        $this->db->run('INSERT INTO asset_files (version_id, label, name, path, url, bytes) VALUES (?, ?, ?, ?, ?, ?)
            ON CONFLICT(version_id, label) DO UPDATE SET name = excluded.name, path = excluded.path,
            url = excluded.url, bytes = excluded.bytes', [$version, $label, $name, $path, $url, $bytes]);
    }

    public function preview(int $asset, ?string $path, ?string $url): void
    {
        $this->db->run('INSERT INTO previews (asset_id, path, url) VALUES (?, ?, ?)
            ON CONFLICT(asset_id, position) DO UPDATE SET path = excluded.path, url = excluded.url', [$asset, $path, $url]);
    }

    public function setTags(int $asset, array $names): void
    {
        $this->db->run('DELETE FROM asset_tags WHERE asset_id = ?', [$asset]);
        foreach ($names as $name) {
            $this->db->run('INSERT INTO tags (name) VALUES (?) ON CONFLICT DO NOTHING', [$name]);
            $tagId = (int) $this->db->run('SELECT id FROM tags WHERE name = ?', [$name])->fetchColumn();
            $link = new AssetTag($asset, $tagId);
            $this->db->run('INSERT INTO asset_tags (asset_id, tag_id) VALUES (?, ?) ON CONFLICT DO NOTHING',
                [$link->asset_id, $link->tag_id]);
        }
    }

    public function linkRig(int $release, int $rig): void
    {
        $this->db->run('UPDATE asset_versions SET rig_version_id=? WHERE id=?', [$rig, $release]);
    }

    public function nodeType(int $asset, string $kind): void
    {
        $this->db->run('UPDATE assets SET node_type=? WHERE id=?', [$kind, $asset]);
    }

    public function collection(int $release, array $members): void
    {
        foreach ($members as $pos => $member) {
            $this->db->run('INSERT INTO collection_items VALUES (?,?,?)', [$release, $member, $pos]);
        }
    }

    public function clip(int $version, int $rigVersion, string $title, string $path): void
    {
        $this->db->run('INSERT INTO animation_previews (version_id, rig_version_id, title, path) VALUES (?, ?, ?, ?)',
            [$version, $rigVersion, $title, $path]);
    }

    public function rigVersion(string $name, string $version): int
    {
        $this->db->run('INSERT INTO rigs (name) VALUES (?) ON CONFLICT DO NOTHING', [$name]);
        $id = (int) $this->db->run('SELECT id FROM rigs WHERE name = ?', [$name])->fetchColumn();
        $this->db->run('INSERT INTO rig_versions (rig_id, version) VALUES (?, ?) ON CONFLICT DO NOTHING', [$id, $version]);

        return (int) $this->db->run('SELECT id FROM rig_versions WHERE rig_id = ? AND version = ?', [$id, $version])
            ->fetchColumn();
    }
}
