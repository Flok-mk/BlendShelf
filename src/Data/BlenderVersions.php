<?php

declare(strict_types=1);

namespace BlendShelf\Data;

final class BlenderVersions
{
    private const INDEX = 'https://download.blender.org/release/';

    // Keep an offline copy for new installations and refresh in the background on startup.
    public static function list(bool $refresh = false): array
    {
        $root = dirname(__DIR__, 2);
        $cache = $root . '/storage/blender-versions.json';
        $versions = json_decode((string) @file_get_contents($cache), true);
        if (!is_array($versions) || !$versions) {
            $versions = json_decode(file_get_contents($root . '/database/blender-versions.json'), true, flags: JSON_THROW_ON_ERROR);
        }
        if (!$refresh || @filemtime($cache) > time() - 86400 || @filemtime($cache . '.checked') > time() - 3600) {
            return $versions;
        }
        touch($cache . '.checked');
        $options = ['http' => [
            'timeout' => 12, 'follow_location' => 0, 'user_agent' => 'BlendShelf/1.0', 'header' => "Connection: close\r\n",
        ]];
        $ca = $root . '/runtime/php/cacert.pem';
        if (PHP_OS_FAMILY === 'Windows' && is_file($ca) && !ini_get('openssl.cafile')) {
            $options['ssl']['cafile'] = $ca;
        }
        $context = stream_context_create($options);
        $html = @file_get_contents(self::INDEX, false, $context, 0, 262144);
        preg_match_all('~href="Blender([2-9]\.[0-9]+)/"~', (string) $html, $matches);
        $found = array_unique(array_filter($matches[1], static fn ($v) => version_compare($v, '2.80', '>=')));
        if (!array_diff($versions, $found)) {
            usort($found, static fn ($a, $b) => version_compare($b, $a));
            file_put_contents($cache, json_encode($found), LOCK_EX);
            return $found;
        }
        return $versions;
    }
}
