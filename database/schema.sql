CREATE TABLE roles (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL
);
CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    role_id INTEGER NOT NULL REFERENCES roles(id),
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    nickname TEXT,
    nickname_key TEXT
);
CREATE UNIQUE INDEX users_nickname_key ON users (nickname_key);
CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL
);
CREATE TABLE licenses (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    url TEXT NOT NULL
);
CREATE TABLE sources (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    url TEXT NOT NULL
);
CREATE TABLE assets (
    id INTEGER PRIMARY KEY,
    source_id INTEGER NOT NULL REFERENCES sources(id),
    author_id INTEGER REFERENCES users(id),
    category_id INTEGER NOT NULL REFERENCES categories(id),
    license_id INTEGER NOT NULL REFERENCES licenses(id),
    slug TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    external_key TEXT,
    external_url TEXT,
    external_author TEXT,
    featured INTEGER NOT NULL DEFAULT 0 CHECK (featured IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    external_files_checked_at INTEGER,
    UNIQUE (source_id, external_key),
    CHECK ((author_id IS NOT NULL AND external_key IS NULL AND external_url IS NULL)
        OR (author_id IS NULL AND external_key IS NOT NULL AND external_url IS NOT NULL))
);
CREATE TABLE asset_versions (
    id INTEGER PRIMARY KEY,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    version TEXT NOT NULL,
    blender_version TEXT,
    notes TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (asset_id, version)
);
CREATE TABLE asset_files (
    id INTEGER PRIMARY KEY,
    version_id INTEGER NOT NULL REFERENCES asset_versions(id) ON DELETE CASCADE,
    label TEXT NOT NULL,
    name TEXT NOT NULL,
    path TEXT,
    url TEXT,
    bytes INTEGER CHECK (bytes > 0),
    CHECK ((path IS NOT NULL) <> (url IS NOT NULL)),
    UNIQUE (version_id, label)
);
CREATE TABLE previews (
    id INTEGER PRIMARY KEY,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    path TEXT,
    url TEXT,
    position INTEGER NOT NULL DEFAULT 0,
    CHECK ((path IS NOT NULL) <> (url IS NOT NULL)),
    UNIQUE (asset_id, position)
);
CREATE TABLE tags (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);
CREATE TABLE asset_tags (
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    tag_id INTEGER NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    PRIMARY KEY (asset_id, tag_id)
);
CREATE TABLE favorites (
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, asset_id)
);
CREATE TABLE reviews (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body TEXT NOT NULL,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, asset_id)
);
CREATE TABLE downloads (
    id INTEGER PRIMARY KEY,
    file_id INTEGER NOT NULL REFERENCES asset_files(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE rigs (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);
CREATE TABLE rig_versions (
    id INTEGER PRIMARY KEY,
    rig_id INTEGER NOT NULL REFERENCES rigs(id),
    version TEXT NOT NULL,
    UNIQUE (rig_id, version)
);
CREATE TABLE animation_previews (
    id INTEGER PRIMARY KEY,
    version_id INTEGER NOT NULL REFERENCES asset_versions(id) ON DELETE CASCADE,
    rig_version_id INTEGER NOT NULL REFERENCES rig_versions(id),
    title TEXT NOT NULL,
    path TEXT NOT NULL,
    UNIQUE (version_id, rig_version_id, title)
);
CREATE INDEX assets_source_category ON assets (source_id, category_id);
CREATE INDEX asset_tags_tag ON asset_tags (tag_id, asset_id);
CREATE INDEX previews_asset ON previews (asset_id, position);
CREATE INDEX downloads_file ON downloads (file_id);
CREATE INDEX reviews_asset ON reviews (asset_id);
CREATE INDEX animations_rig_version ON animation_previews (rig_version_id, version_id);
ALTER TABLE asset_versions ADD COLUMN rig_version_id INTEGER REFERENCES rig_versions(id);
ALTER TABLE assets ADD COLUMN node_type TEXT;
CREATE TABLE collection_items (
    collection_version_id INTEGER NOT NULL REFERENCES asset_versions(id) ON DELETE CASCADE,
    member_version_id INTEGER NOT NULL REFERENCES asset_versions(id),
    position INTEGER NOT NULL,
    PRIMARY KEY (collection_version_id, member_version_id),
    UNIQUE (collection_version_id, position)
);
INSERT INTO categories (slug,name) VALUES ('nodes','Сборки нод'), ('addons','Аддоны и расширения'),
    ('collections','Коллекции') ON CONFLICT DO NOTHING;
ALTER TABLE assets ADD COLUMN visibility TEXT NOT NULL DEFAULT 'public' CHECK (visibility IN ('public','private','unlisted'));
ALTER TABLE users ADD COLUMN avatar TEXT;
ALTER TABLE users ADD COLUMN banner TEXT;
PRAGMA user_version = 5;
