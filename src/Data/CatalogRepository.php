<?php

declare(strict_types=1);

namespace BlendShelf\Data;

use BlendShelf\Model\AnimationPreview;
use BlendShelf\Model\Asset;
use BlendShelf\Model\AssetFile;
use BlendShelf\Model\AssetVersion;
use BlendShelf\Model\Category;
use BlendShelf\Model\License;
use BlendShelf\Model\Preview;
use BlendShelf\Model\Rig;
use BlendShelf\Model\RigVersion;
use BlendShelf\Model\Tag;

final class CatalogRepository
{
    private const CARDS = '
        SELECT a.*, c.name AS category_name, c.slug AS category_slug,
            COALESCE(u.nickname, u.name) AS author_name,
            (SELECT id FROM previews WHERE asset_id = a.id ORDER BY position LIMIT 1) AS cover,
            (SELECT count(*) FROM downloads d JOIN asset_files f ON f.id=d.file_id
                JOIN asset_versions v ON v.id=f.version_id WHERE v.asset_id=a.id) AS download_count,
            current.id AS matchedVersion, current.version AS release_name, current.blender_version AS minimum
        FROM assets a JOIN categories c ON c.id = a.category_id
        LEFT JOIN users u ON u.id = a.author_id
        JOIN asset_versions current ON current.id = (SELECT max(v.id) FROM asset_versions v WHERE v.asset_id=a.id';

    private const SAVED = 'SELECT asset_id FROM favorites WHERE user_id = ?
        UNION SELECT m.asset_id FROM assets b
        JOIN collection_items ci ON ci.collection_version_id = (SELECT max(id) FROM asset_versions WHERE asset_id=b.id)
        JOIN asset_versions m ON m.id=ci.member_version_id WHERE b.author_id=?';

    public function saved(int $user, int $asset): bool
    {
        return (bool) $this->db->one('SELECT 1 FROM (' . self::SAVED . ') WHERE asset_id=?', [$user, $user, $asset]);
    }

    public function collections(int $user, int $asset): array
    {
        return $this->db->many("SELECT a.slug, a.title, a.visibility, v.id AS release,
            (SELECT m.id FROM collection_items ci JOIN asset_versions m ON m.id=ci.member_version_id
                WHERE ci.collection_version_id=v.id AND m.asset_id=?) AS member
            FROM assets a JOIN categories c ON c.id=a.category_id
            JOIN asset_versions v ON v.id=(SELECT max(id) FROM asset_versions WHERE asset_id=a.id)
            WHERE a.author_id=? AND c.slug='collections' ORDER BY v.id DESC", [$asset, $user]);
    }

    // Older installations still contain the bundled studio account and its sample assets.
    private const VISIBLE_ASSET = "a.author_id IS NOT NULL AND a.external_key IS NULL AND NOT EXISTS (
        SELECT 1 FROM users owner JOIN roles role ON role.id = owner.role_id
        WHERE owner.id = a.author_id AND owner.email = 'studio@blendshelf.invalid' AND role.slug = 'studio'
    )";

    public function __construct(private Database $db, private ?int $viewer = null)
    {
    }

    public function browse(array $filters, int $page, int $pageSize, ?int $favoriteUser): array
    {
        $conditions = [self::VISIBLE_ASSET];
        $params = [];
        $cards = self::CARDS;
        if ($filters['rig']) {
            $cards .= ' AND v.rig_version_id=?';
            $params[] = $filters['rig'];
        } elseif ($filters['rigged']) {
            $cards .= ' AND v.rig_version_id IS NOT NULL';
        }
        if ($filters['blender'] === 'unknown') {
            $cards .= ' AND v.blender_version IS NULL';
        } elseif ($filters['blender'] !== '') {
            $cards .= ' AND compatible(v.blender_version, ?)';
            $params[] = $filters['blender'];
        }
        $cards .= ')';
        // Only the owner's library includes hidden collections. Direct links are handled in find().
        if ($this->viewer && ($filters['author'] === $this->viewer || $favoriteUser || $filters['history'] !== null)) {
            $conditions[] = "(a.visibility='public' OR a.author_id=?" .
                ($favoriteUser || $filters['history'] !== null ? " OR a.visibility='unlisted'" : '') . ')';
            $params[] = $this->viewer;
        } else {
            $conditions[] = "a.visibility='public'";
        }
        foreach (preg_split('/[\s,]+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $negative = str_starts_with($term, '-') && $term !== '-';
            $text = $negative ? substr($term, 1) : $term;
            $conditions[] = ($negative ? 'NOT ' : '') . '(instr(fold(a.title), fold(?)) > 0 OR EXISTS (
                SELECT 1 FROM asset_tags at JOIN tags t ON at.tag_id=t.id WHERE at.asset_id=a.id AND instr(fold(t.name),fold(?)) > 0))';
            $params[] = $text;
            $params[] = $text;
        }
        if ($filters['category'] !== '') {
            $conditions[] = 'c.slug = ?';
            $params[] = $filters['category'];
        }
        if ($filters['kind'] !== '') {
            $conditions[] = 'a.node_type = ?';
            $params[] = $filters['kind'];
        }
        if ($filters['author']) {
            $conditions[] = 'a.author_id = ?';
            $params[] = $filters['author'];
        }
        if ($filters['history'] !== null) {
            $conditions[] = 'a.id IN (' . implode(',', $filters['history'] ?: [0]) . ')';
        }
        if ($favoriteUser !== null) {
            $conditions[] = 'a.id IN (' . self::SAVED . ')';
            $params[] = $favoriteUser;
            $params[] = $favoriteUser;
        }
        $where = ' WHERE ' . implode(' AND ', $conditions);
        $total = (int) $this->db->run('SELECT count(*) FROM (' . $cards . $where . ')', $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);
        $order = match ($filters['sort']) {
            'title' => 'fold(a.title), a.id',
            'recent' => 'a.created_at DESC, a.id DESC',
            default => 'download_count DESC, a.id DESC',
        };
        if ($filters['history'] && !$filters['sort']) {
            $order = "instr('," . implode(',', $filters['history']) . ",', ',' || a.id || ',')";
        }
        $rows = $this->db->many(
            $cards . $where . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?',
            [...$params, $pageSize, ($page - 1) * $pageSize]
        );

        return ['cards' => array_map($this->card(...), $rows), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(string $slug): ?array
    {
        $row = $this->db->one(self::CARDS . ') WHERE a.slug = ? AND ' . self::VISIBLE_ASSET
            . " AND (a.visibility!='private' OR a.author_id=?)", [$slug, $this->viewer]);
        return $row === null ? null : $this->card($row);
    }

    private function card(array $row): array
    {
        $meta = array_intersect_key($row, array_flip(['category_name', 'category_slug', 'author_name',
            'cover', 'release_name', 'matchedVersion', 'download_count', 'minimum']));

        return ['asset' => new Asset(...array_diff_key($row, $meta)), ...$meta];
    }

    public function options(): array
    {
        return [
            'categories' => $this->db->many("SELECT * FROM categories WHERE slug IN ('models','materials','hdri','nodes','addons','collections')
                ORDER BY instr('models,hdri,materials,nodes,addons,collections',slug)", model: Category::class),
            'rigs' => $this->rigs(),
        ];
    }

    public function licenses(): array
    {
        return $this->db->many("SELECT * FROM licenses WHERE url!='#members' ORDER BY id", model: License::class);
    }

    public function license(int $id): ?License
    {
        return $this->db->one('SELECT * FROM licenses WHERE id = ?', [$id], License::class);
    }

    public function rigs(): array
    {
        $rows = $this->db->many('SELECT v.*, r.name AS rig_name FROM rig_versions v JOIN rigs r ON r.id = v.rig_id
            WHERE EXISTS (
                SELECT 1 FROM asset_versions av JOIN assets a ON a.id = av.asset_id
                WHERE av.rig_version_id = v.id AND ' . self::VISIBLE_ASSET . '
            ) ORDER BY r.name, v.id DESC');

        return array_map(static function (array $row): array {
            $rig = new Rig($row['rig_id'], $row['rig_name']);
            unset($row['rig_name']);
            return ['rig' => $rig, 'version' => new RigVersion(...$row)];
        }, $rows);
    }

    public function versions(int $asset): array
    {
        return $this->db->many(
            'SELECT * FROM asset_versions WHERE asset_id = ? ORDER BY id DESC',
            [$asset],
            AssetVersion::class
        );
    }

    public function releaseFiles(int $asset): array
    {
        $files = $this->db->many('SELECT f.* FROM asset_files f JOIN asset_versions v ON v.id=f.version_id
            WHERE v.asset_id=? ORDER BY f.id', [$asset], AssetFile::class);
        $grouped = [];
        foreach ($files as $file) {
            $grouped[$file->version_id][] = $file;
        }
        return $grouped;
    }

    public function files(int $version): array
    {
        return $this->db->many('SELECT * FROM asset_files WHERE version_id = ? ORDER BY id', [$version], AssetFile::class);
    }

    public function tags(int $asset): array
    {
        return $this->db->many(
            'SELECT t.* FROM tags t JOIN asset_tags a ON a.tag_id = t.id WHERE a.asset_id = ? ORDER BY fold(t.name)',
            [$asset],
            Tag::class
        );
    }

    public function animations(int $version): array
    {
        $rows = $this->db->many('SELECT a.*, v.version AS rig_version, r.name AS rig_name
            FROM animation_previews a JOIN rig_versions v ON v.id = a.rig_version_id
            JOIN rigs r ON r.id = v.rig_id WHERE a.version_id = ? ORDER BY a.id', [$version]);

        return array_map(static function (array $row): array {
            $rig = $row['rig_name'] . ' v' . $row['rig_version'];
            unset($row['rig_name'], $row['rig_version']);
            return ['clip' => new AnimationPreview(...$row), 'rig' => $rig];
        }, $rows);
    }

    public function fileForRelease(int $asset, int $release, ?int $id): ?AssetFile
    {
        return $this->db->one('SELECT f.* FROM asset_files f JOIN asset_versions v ON v.id = f.version_id
            WHERE v.asset_id = ? AND v.id = ?' . ($id === null ? '' : ' AND f.id = ?') . ' ORDER BY f.id LIMIT 1',
            $id === null ? [$asset, $release] : [$asset, $release, $id], AssetFile::class);
    }

    public function preview(int $id, string $key = ''): ?Preview
    {
        return $this->db->one('SELECT p.* FROM previews p JOIN assets a ON a.id = p.asset_id
            WHERE p.id = ? AND ' . self::VISIBLE_ASSET
            . " AND (a.visibility='public' OR a.author_id=? OR (a.visibility='unlisted' AND a.slug=?))",
            [$id, $this->viewer, $key], Preview::class);
    }

    public function animation(int $id): ?AnimationPreview
    {
        return $this->db->one('SELECT ap.* FROM animation_previews ap
            JOIN asset_versions v ON v.id = ap.version_id JOIN assets a ON a.id = v.asset_id
            WHERE ap.id = ? AND ' . self::VISIBLE_ASSET, [$id], AnimationPreview::class);
    }

    public function choices(string $search): array
    {
        return $this->db->many("SELECT a.id, a.title, v.id AS release, v.version,
            (SELECT id FROM previews WHERE asset_id=a.id ORDER BY position LIMIT 1) AS cover
            FROM assets a JOIN asset_versions v ON v.asset_id=a.id JOIN categories c ON a.category_id=c.id
            WHERE c.slug != 'collections' AND " . self::VISIBLE_ASSET . "
            AND instr(fold(a.title),fold(?)) > 0 ORDER BY a.external_key IS NULL DESC,a.id DESC,v.id DESC LIMIT 60", [$search]);
    }

    public function member(int $release): ?array
    {
        return $this->db->one("SELECT a.id,a.author_id,a.slug,a.title,v.id AS release,v.version,c.name AS category,
            (SELECT COALESCE(nickname,name) FROM users WHERE id=a.author_id) AS creator,
            (SELECT id FROM previews WHERE asset_id=a.id ORDER BY position LIMIT 1) AS cover
            FROM assets a JOIN asset_versions v ON v.asset_id=a.id JOIN categories c ON a.category_id=c.id
            WHERE v.id=? AND c.slug!='collections' AND " . self::VISIBLE_ASSET, [$release]);
    }

    public function members(int $release): array
    {
        $rows = $this->db->many('SELECT member_version_id FROM collection_items
            WHERE collection_version_id=? ORDER BY position', [$release]);
        return array_values(array_filter(array_map($this->member(...), array_column($rows,'member_version_id'))));
    }

    public function categorySlug(int $id): string
    {
        return (string) $this->db->run('SELECT slug FROM categories WHERE id=?', [$id])->fetchColumn();
    }

    public function author(int $id): ?string
    {
        return $this->db->one("SELECT COALESCE(nickname,name) AS display FROM users WHERE id=? AND nickname IS NOT NULL", [$id])['display'] ?? null;
    }

    public function rigLabel(int $id): string
    {
        $row = $this->db->one('SELECT r.name,v.version FROM rig_versions v JOIN rigs r ON r.id=v.rig_id WHERE v.id=?', [$id]);
        return $row['name'] . ' v' . $row['version'];
    }
}
