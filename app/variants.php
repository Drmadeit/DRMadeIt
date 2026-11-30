<?php
declare(strict_types=1);

/**
 * Made-to-measure files: a design generated ahead of time for many sheet thicknesses, bits and widths.
 *   variants/<set>/index.json             the choices and what each one changes
 *   variants/<set>/<key>.dxf.gz           the full-sheet DXF for that combination
 *   variants/<set>/<key>.zip              ...or a zip, when a size is more than one sheet
 *   index.json may also set labels {t, b, w} and note (the line under the pickers)
 *   variants/<set>/<key>.nest.json.gz     its cut sheet (for the 3D page)
 *   variants/<set>/model-<width>.json.gz  the 3D model for each width
 * A file uses a set when files.variants = '<set>'. The email download then sends the visitor's size.
 */

function variant_set(string $name): ?array
{
    static $cache = [];
    if (!preg_match('/^[a-z0-9-]{1,60}$/', $name)) {
        return null;
    }
    if (!array_key_exists($name, $cache)) {
        $f = ROOT . '/variants/' . $name . '/index.json';
        $cache[$name] = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: null) : null;
    }
    return $cache[$name];
}

/** The combination the visitor picked (from t, b, w), or the default. */
function variant_pick(array $set, array $in): array
{
    $t = (string) ($in['t'] ?? $set['default']['t']);
    $b = (string) ($in['b'] ?? $set['default']['b']);
    $w = (string) ($in['w'] ?? $set['default']['w']);
    $key = variant_key($t, $b, $w);
    // ok = false: that combination doesn't exist (never quietly swap in a different size)
    return ['t' => $t, 'b' => $b, 'w' => $w, 'key' => $key, 'ok' => isset($set['items'][$key])];
}

function variant_key(string $t, string $b, string $w): string
{
    return 't' . str_replace('/', '-', $t) . '_b' . str_replace('/', '-', $b) . '_w' . $w;
}

/** "23/32" ply · 1/4" bit · 24" wide" */
function variant_label(array $set, string $key): string
{
    $it = $set['items'][$key] ?? null;
    if (!$it) {
        return '';
    }
    $lab = fn (string $group, string $v) => array_column($set['options'][$group], 'label', 'value')[$v] ?? $v;
    return $lab('t', $it['t']) . ' ply · ' . $lab('b', $it['b']) . ' bit · ' . $lab('w', $it['w']);
}

function variant_file(string $set, string $key, string $ext): ?string
{
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $key)) {
        return null;
    }
    $f = ROOT . '/variants/' . $set . '/' . $key . '.' . $ext . ($ext === 'zip' ? '' : '.gz');
    return is_file($f) ? $f : null;
}
