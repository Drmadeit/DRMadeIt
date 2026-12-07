<?php
declare(strict_types=1);

const LINK_HOURS = 48;
const LINK_USES = 5;
const REQUESTS_PER_HOUR = 5; // per email, stops someone spamming an inbox

function price_label(int $cents): string
{
    if ($cents <= 0) {
        return 'Free';
    }
    return '$' . ($cents % 100 === 0 ? number_format($cents / 100) : number_format($cents / 100, 2));
}

function type_label(string $type): string
{
    return $type === '3d' ? '3D print' : 'CNC';
}

function license_text(string $license): string
{
    return $license === 'commercial'
        ? (setting('license_commercial') ?: 'Commercial OK: you can sell what you make with this file. Please don\'t share or resell the file itself.')
        : (setting('license_personal') ?: 'Personal use: make it for yourself or as a gift. Please don\'t sell items made from it or share the file.');
}

function find_published_file(string $slug): array
{
    $st = db()->prepare("SELECT * FROM files WHERE slug = ? AND (status = 'published' OR ?)");
    $st->execute([strtolower($slug), is_admin() ? 1 : 0]); // admin can preview drafts
    $file = $st->fetch();
    if (!$file && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && redirect_route('/files/' . strtolower($slug))) {
        exit; // an old address: sent on to where the file lives now
    }
    return $file ?: not_found();
}

/** Other published files for the bottom of a file page, so it isn't a dead end. */
function more_files(int $exceptId, int $limit = 6): array
{
    $st = db()->prepare("SELECT f.*, (SELECT image FROM file_images i WHERE i.file_id = f.id ORDER BY sort_order, id LIMIT 1) thumb
        FROM files f WHERE status = 'published' AND id != ? ORDER BY featured DESC, sort_order, id LIMIT ?");
    $st->execute([$exceptId, $limit]);
    return $st->fetchAll();
}

function file_images(int $fileId): array
{
    $st = db()->prepare('SELECT image FROM file_images WHERE file_id = ? ORDER BY sort_order, id');
    $st->execute([$fileId]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/** POST /files/<slug>/get — email-gated free download. */
function request_download(array $file): void
{
    if ($file['file_path'] === '') { // MakerWorld-only file: nothing to email
        redirect('/files/' . $file['slug']);
    }
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $state = ['file' => $file, 'images' => file_images((int) $file['id']), 'title' => $file['title'], 'email' => $email];

    // Bots fill the hidden "website" box; pretend it worked.
    if (!empty($_POST['website'])) {
        render('file', $state + ['sent' => true]);
        return;
    }
    if ($file['price_cents'] > 0 || $file['file_path'] === '') {
        not_found();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) {
        render('file', $state + ['formError' => 'Please enter a valid email address.']);
        return;
    }

    $optIn = empty($_POST['news']) && empty($_POST['updates']) ? 0 : 1; // "updates" = the old single checkbox
    db()->prepare('INSERT INTO subscribers (email, opted_in, unsub_key) VALUES (?, ?, ?) ON CONFLICT(email) DO UPDATE SET opted_in = MAX(opted_in, excluded.opted_in)')
        ->execute([$email, $optIn, bin2hex(random_bytes(16))]);
    $sub = db()->prepare('SELECT id FROM subscribers WHERE email = ?');
    $sub->execute([$email]);
    $subId = (int) $sub->fetchColumn();
    if (!empty($_POST['watch'])) {
        db()->prepare('INSERT OR IGNORE INTO file_watchers (subscriber_id, file_id) VALUES (?, ?)')->execute([$subId, $file['id']]);
    }

    $variant = '';
    if (($set = variant_set((string) ($file['variants'] ?? ''))) !== null) {
        $vp = variant_pick($set, $_POST);
        if (!$vp['ok']) {
            render('file', $state + ['formError' => "That plywood and bit combination doesn't make a clean sheet. Try a different bit."]);
            return;
        }
        $variant = $vp['key'];
    }

    $recent = db()->prepare("SELECT COUNT(*) FROM downloads WHERE subscriber_id = ? AND created_at >= datetime('now', '-1 hour')");
    $recent->execute([$subId]);
    if ((int) $recent->fetchColumn() >= REQUESTS_PER_HOUR) {
        render('file', $state + ['formError' => 'You already asked for a few links in the last hour. Check your inbox and spam folder.']);
        return;
    }

    $token = bin2hex(random_bytes(20));
    db()->prepare("INSERT INTO downloads (file_id, subscriber_id, token, expires_at, variant) VALUES (?, ?, ?, datetime('now', ?), ?)")
        ->execute([$file['id'], $subId, $token, '+' . LINK_HOURS . ' hours', $variant]);

    $link = base_url() . '/download/' . $token;
    $key = subscriber_key($subId);
    [$subject, $body] = download_email($file, $link, $key, !empty($_POST['watch']), $variant !== '' ? variant_label($set, $variant) : '');
    $err = send_mail($email, $subject, $body, unsub_headers($key, 'all'));
    if ($err !== null) {
        // Don't lose the visitor: their email is already saved, so hand them the link right here.
        error_log("Download email to $email failed: $err");
        render('file', $state + ['directLink' => $link]);
        return;
    }
    render('file', $state + ['sent' => true]);
}

/** GET /download/<token> — stream the file if the link is still good. */
function serve_download(string $token): void
{
    $st = db()->prepare("SELECT d.*, f.file_path, f.title, f.slug, f.variants, (d.expires_at < datetime('now')) expired
        FROM downloads d JOIN files f ON f.id = d.file_id WHERE d.token = ?");
    $st->execute([$token]);
    $d = $st->fetch();
    $vfile = $d && $d['variant'] !== '' ? (variant_file((string) $d['variants'], (string) $d['variant'], 'dxf') ?? variant_file((string) $d['variants'], (string) $d['variant'], 'zip')) : null;
    $problem = match (true) {
        !$d => 'This download link is not valid.',
        (bool) $d['expired'] => 'This download link has expired.',
        $d['uses'] >= LINK_USES => 'This download link has been used ' . LINK_USES . ' times already.',
        $vfile === null && ($d['file_path'] === '' || !is_file(DATA_DIR . '/files/' . $d['file_path'])) => 'This file is not available right now.',
        default => null,
    };
    if ($problem !== null) {
        http_response_code(410);
        render('download_problem', ['title' => 'Download', 'problem' => $problem, 'slug' => $d['slug'] ?? null]);
        return;
    }
    db()->prepare('UPDATE downloads SET uses = uses + 1 WHERE id = ?')->execute([$d['id']]);
    if ($vfile !== null) { // made-to-measure: the DXF for their sheet
        $zip = str_ends_with($vfile, '.zip'); // a size with more than one sheet comes as a zip
        $data = $zip ? (string) file_get_contents($vfile) : (string) gzdecode((string) file_get_contents($vfile));
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $d['slug']) . '_' . $d['variant'] . ($zip ? '.zip' : '.dxf');
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($zip ? 'application/zip' : 'application/dxf'));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo $data;
        return;
    }

    $path = DATA_DIR . '/files/' . $d['file_path'];
    @set_time_limit(0);
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $d['file_path']) . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    readfile($path);
}

function amazon_link(string $url): string
{
    $tag = setting('amazon_tag');
    $host = (string) parse_url($url, PHP_URL_HOST);
    if ($tag === '' || !preg_match('/(^|\.)amazon\.[a-z.]+$/', $host) || preg_match('/[?&]tag=/', $url)) {
        return $url;
    }
    return $url . (str_contains($url, '?') ? '&' : '?') . 'tag=' . rawurlencode($tag);
}

/** "https://makerworld.com/en/models/123456-spice-rack?x" → ['id' => '123456', 'url' => clean link, 'guess' => 'Spice Rack'] */
function makerworld_model(string $line): ?array
{
    if (!preg_match('#https?://(?:www\.)?makerworld\.com(?:/[a-z]{2}(?:-[a-z]{2})?)?/models/(\d+)(-[A-Za-z0-9-]+)?#i', $line, $m)) {
        return null;
    }
    $slug = trim($m[2] ?? '', '-');
    return ['id' => $m[1], 'url' => 'https://makerworld.com/en/models/' . $m[1] . ($slug !== '' ? '-' . $slug : ''),
        'guess' => $slug !== '' ? ucwords(str_replace('-', ' ', $slug)) : ''];
}

/** Title + cover photo from the model page, if MakerWorld lets the server read it. */
function makerworld_lookup(string $url): array
{
    $html = http_get($url, 10);
    if (!$html) {
        return [];
    }
    $meta = function (string $prop) use ($html): string {
        foreach (['property', 'name'] as $attr) {
            if (preg_match('#<meta[^>]+' . $attr . '=["\']' . preg_quote($prop, '#') . '["\'][^>]+content=["\']([^"\']+)#i', $html, $m)
                || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+' . $attr . '=["\']' . preg_quote($prop, '#') . '["\']#i', $html, $m)) {
                return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
            }
        }
        return '';
    };
    $title = trim(preg_replace('/\s*[-|–]\s*MakerWorld.*$/i', '', $meta('og:title')));
    return ['title' => $title, 'image' => $meta('og:image') ?: $meta('twitter:image'), 'description' => $meta('og:description')];
}

/** Interactive pages for files live in viewers/<name>/ (in the site) or drmadeit-data/viewers/<name>/ (uploaded). */
function viewer_dir(string $name): ?string
{
    $name = viewer_base($name);
    if (!preg_match('/^[a-z0-9-]{1,60}$/', $name)) {
        return null;
    }
    foreach ([DATA_DIR . '/viewers/' . $name, ROOT . '/viewers/' . $name] as $dir) {
        if (is_file($dir . '/index.html')) {
            return $dir;
        }
    }
    return null;
}

/** "shop-sheet#router-4x8" -> "shop-sheet" (the part after # picks a design inside a shared 3D page) */
function viewer_base(string $viewer): string
{
    return explode('#', $viewer, 2)[0];
}

/** Link to a file's 3D page, opened on its own design when the page holds several. */
function viewer_href(array $file): string
{
    $hash = explode('#', (string) ($file['viewer'] ?? ''), 2)[1] ?? '';
    return '/files/' . $file['slug'] . '/3d/' . ($hash !== '' && preg_match('/^[A-Za-z0-9_-]{1,60}$/', $hash) ? '#' . $hash : '');
}

function viewer_names(): array
{
    $out = [];
    foreach ([ROOT . '/viewers', DATA_DIR . '/viewers'] as $base) {
        foreach (glob($base . '/*/index.html') ?: [] as $f) {
            $out[] = basename(dirname($f));
        }
    }
    $out = array_unique($out);
    sort($out);
    return $out;
}

/** /files/<slug>/3d/ and the files beside its page (model data, images). */
function serve_viewer(array $file, string $asset): void
{
    $dir = viewer_dir((string) ($file['viewer'] ?? ''));
    if ($dir === null) {
        not_found();
    }
    $asset = $asset === '' ? 'index.html' : $asset;
    // Made-to-measure data comes from variants/<set>/ (stored gzipped)
    $set = (string) ($file['variants'] ?? '');
    if ($set !== '' && variant_set($set) && preg_match('/^(variants|model-(\d+)|nest-([a-z0-9_-]+))\.json$/', $asset, $vm)) {
        $src = $vm[1] === 'variants' ? ROOT . '/variants/' . $set . '/index.json'
            : (isset($vm[3]) && $vm[3] !== '' ? variant_file($set, $vm[3], 'nest.json') : variant_file($set, 'model-' . $vm[2], 'json'));
        if (!$src || !is_file($src)) {
            not_found();
        }
        header('Content-Type: application/json');
        header('Cache-Control: public, max-age=86400');
        echo str_ends_with($src, '.gz') ? gzdecode((string) file_get_contents($src)) : file_get_contents($src);
        exit;
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $asset) || str_starts_with($asset, '.') || !is_file($dir . '/' . $asset)) {
        not_found();
    }
    $types = ['html' => 'text/html; charset=utf-8', 'json' => 'application/json', 'js' => 'text/javascript', 'css' => 'text/css',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'];
    $ext = strtolower(pathinfo($asset, PATHINFO_EXTENSION));
    if (!isset($types[$ext])) {
        not_found();
    }
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=3600');
    if ($asset === 'index.html') {
        stat_view();
    }
    readfile($dir . '/' . $asset);
    exit;
}
