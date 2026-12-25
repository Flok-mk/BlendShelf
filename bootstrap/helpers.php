<?php

declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location, int $status = 303): void
{
    header('Location: ' . $location, true, $status);
}

function asset_url(string $slug, ?int $version = null, ?int $rig = null): string
{
    $query = http_build_query(['version' => $version, 'rig' => $rig]);
    return '/assets/' . rawurlencode($slug) . ($query === '' ? '' : '?' . $query);
}

function filter_url(string $path, array $filters, array $override = []): string
{
    $query = http_build_query(array_filter(array_replace($filters, $override), static fn ($value) => $value !== ''));
    return $path . ($query === '' ? '' : '?' . $query);
}

function input_value(array $input, string $key, string $default = ''): string
{
    return is_string($input[$key] ?? null) ? $input[$key] : $default;
}

function display_size(?int $bytes): string
{
    if ($bytes === null) {
        return '';
    }

    return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', ' ') . ' МБ'
        : (string) max(1, (int) round($bytes / 1024)) . ' КБ';
}

function avatar(int $id, string $name): string
{
    return '<img class="avatar" width="36" height="36" src="/users/' . $id . '/avatar" alt="'
        . e($name) . '" title="' . e($name) . '">';
}

function icon(string $name, int $size = 19): string
{
    $path = match ($name) {
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Zm-2 5 6 6',
        'models' => 'm12 2 9 5v10l-9 5-9-5V7Zm9 5-9 5-9-5m9 5v10',
        'hdri' => 'M2 5q10 4 20 0v14q-10-4-20 0ZM2 15l6-5 5 4 4-3 5 4',
        'materials' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM12 3v18m0-4 8-8m-8 3 6-6m-6 15 9-9',
        'nodes' => 'M2 4h7v6H2zM15 14h7v6h-7ZM9 7c7 0-1 10 6 10',
        'addons' => 'M4 4h6a2.5 2.5 0 1 1 5 0h5v6a2.5 2.5 0 0 0 0 5v5h-6a2.5 2.5 0 0 0-5 0H4v-5a2.5 2.5 0 0 1 0-5Z',
        'collections' => 'M3 5h18M3 11h18M3 17h8m5-3 6 3.5-6 3.5Z',
        'heart' => 'M12 21 3.8 13a5.9 5.9 0 0 1 8.2-8.5A5.9 5.9 0 0 1 20.2 13Z',
        'time' => 'M3 5v5h5m-5 0a9 9 0 1 1 2 8m7-11v5l3 2',
        'profile' => 'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21c0-9 16-9 16 0',
        'edit' => 'm4 15 12-12 5 5-12 12-6 1Zm10-10 5 5',
        'exit' => 'M11 3H4v18h7m-1-9h12m-5-5 5 5-5 5',
        'upload' => 'M12 16V3m-5 5 5-5 5 5M3 15v6h18v-6',
        'download' => 'M12 3v13m-5-5 5 5 5-5M3 15v6h18v-6',
        'link' => 'M10 14 14 10m-5 0 4-5a4.25 4.25 0 0 1 6 6l-4 4m0-1-4 5a4.25 4.25 0 0 1-6-6l4-4',
        'image' => 'M3 4h18v16H3ZM3 17l5-5 4 4 4-6 5 6m-11-8H9',
        'versions' => 'M3 5h10l9 9-9 9-10-10Zm5 5h.2',
        default => 'm2 8 10-5 10 5-10 5ZM2 12l10 5 10-5M2 16l10 5 10-5',
    };
    return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="'.$path.'"/></svg>';
}
