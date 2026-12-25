<?php

declare(strict_types=1);

namespace BlendShelf\Data;

final class Installer
{
    public function __construct(private Database $db, private string $root)
    {
    }

    public function initialize(): void
    {
        $this->db->initialize(file_get_contents($this->root . '/database/schema.sql'));
        (new Schema($this->db))->upgrade();
        $this->db->transaction(function (): void {
            $this->db->run("INSERT INTO roles (slug, name) VALUES ('member','Участник') ON CONFLICT DO NOTHING");
            $this->db->run("INSERT INTO categories (slug, name) VALUES ('models','3D-модели'), ('materials','Материалы'),
                ('scenes','Сцены'), ('animations','Анимации'), ('hdri','HDRI') ON CONFLICT DO NOTHING");
            $this->db->run("INSERT INTO licenses (name, url) VALUES
                ('CC0','https://creativecommons.org/publicdomain/zero/1.0/'),
                ('CC BY 4.0','https://creativecommons.org/licenses/by/4.0/') ON CONFLICT DO NOTHING");
            $this->db->run("INSERT INTO sources (slug, name, url) VALUES ('local','BlendShelf','/') ON CONFLICT DO NOTHING");
        });
    }
}
