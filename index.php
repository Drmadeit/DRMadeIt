<?php
declare(strict_types=1);

// Local dev server (php -S): let it serve real files under /assets directly.
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (str_starts_with($p, '/assets/') && is_file(__DIR__ . $p)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

// One backup a day, made after the visitor already has their page.
register_shutdown_function(function () {
    if (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    } elseif (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (PHP_SAPI !== 'cli-server') {
        return; // can't detach from the visitor: skip rather than slow the page
    }
    maybe_nightly_backup();
});

$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (str_starts_with($path, '/admin') && $path !== '/admin.webmanifest') {
    // After a deploy, make sure the server runs the new code (some hosts keep the old compiled PHP for a while)
    $codeTime = max(array_map('filemtime', glob(ROOT . '/{app,views,views/admin}/*.php', GLOB_BRACE) ?: [__FILE__]));
    if ((string) $codeTime !== setting('code_mtime')) {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        set_setting('code_mtime', (string) $codeTime);
        if ($method === 'GET') {
            header('Location: ' . $_SERVER['REQUEST_URI'], true, 303); // reload once on the fresh code
            exit;
        }
    }
    require ROOT . '/app/admin.php';
    admin_route($path, $method);
    exit;
}

if (str_starts_with($path, '/api/')) {
    require ROOT . '/app/admin.php'; // upload helpers
    api_route($path, $method);
    exit;
}

if ($path === '/version') { // open pages ask this to notice a new version and reload
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['v' => site_version()]);
    exit;
}

if (preg_match('#^/media/([^/]+)$#', $path, $m)) {
    serve_media($m[1]);
}

$q = function (string $sql, array $args = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
};

// ---- Home (About is a regular page now, made in Admin → Pages) ----
if ($path === '/') {
    render('home', [
        'links' => buttons_in('home'),
        'videos' => setting('videos_on_home') === '1' ? videos_for_site(6) : [],
        'homeFiles' => setting('files_on_home') === '1' ? $q("SELECT f.*, (SELECT image FROM file_images i WHERE i.file_id = f.id ORDER BY sort_order, id LIMIT 1) thumb
            FROM files f WHERE status = 'published' ORDER BY featured DESC, published_at DESC, id DESC LIMIT 6")->fetchAll() : [],
        // Most popular: the published file people actually downloaded most
        'popular' => $q("SELECT f.*, (SELECT image FROM file_images i WHERE i.file_id = f.id ORDER BY sort_order, id LIMIT 1) thumb,
            (SELECT COUNT(*) FROM downloads d WHERE d.file_id = f.id AND d.uses > 0) got
            FROM files f WHERE status = 'published' ORDER BY got DESC, featured DESC, sort_order, id LIMIT 1")->fetch() ?: null,
        'bodyClass' => 'is-front',
    ]);

// ---- Tool lists are gone (they became buttons); old /tools/<list> addresses forward via redirects ----
} elseif ($path === '/tools' || str_starts_with($path, '/tools/')) {
    if (!redirect_route($path)) {
        redirect('/');
    }

// ---- File shop ----
} elseif ($path === '/files') {
    // One filter row: All · CNC · 3D print · Free · Paid. Only choices that would actually narrow the list are shown.
    $filters = ['cnc' => ['CNC', "type = 'cnc'"], '3d' => ['3D print', "type = '3d'"], 'free' => ['Free', 'price_cents = 0'], 'paid' => ['Paid', 'price_cents > 0']];
    $show = (string) ($_GET['show'] ?? $_GET['type'] ?? $_GET['price'] ?? ''); // old ?type= / ?price= links still work
    $show = isset($filters[$show]) ? $show : '';
    $total = (int) $q("SELECT COUNT(*) FROM files WHERE status = 'published'")->fetchColumn();
    $chips = [];
    foreach ($filters as $key => [$label, $cond]) {
        $n = (int) $q("SELECT COUNT(*) FROM files WHERE status = 'published' AND $cond")->fetchColumn();
        if (($n > 0 && $n < $total) || $key === $show) {
            $chips[$key] = $label;
        }
    }
    // Sort: Newest (pinned files first), Most downloaded, A-Z. Pins only lead on Newest, so other sorts stay honest.
    $sorts = ['' => ['Newest', 'featured DESC, CASE WHEN featured THEN sort_order END, published_at DESC, f.id DESC'],
        'popular' => ['Most downloaded', 'got DESC, published_at DESC, f.id DESC'],
        'az' => ['A–Z', 'title COLLATE NOCASE, f.id']];
    $sort = (string) ($_GET['sort'] ?? '');
    $sort = isset($sorts[$sort]) ? $sort : '';
    render('files', ['title' => 'Files', 'show' => $show, 'chips' => $chips, 'sort' => $sort, 'sorts' => array_map(fn ($s) => $s[0], $sorts), 'files' => $q(
        "SELECT f.*, (SELECT image FROM file_images i WHERE i.file_id = f.id ORDER BY sort_order, id LIMIT 1) thumb,
         (SELECT COUNT(*) FROM downloads d WHERE d.file_id = f.id AND d.uses > 0) got
         FROM files f WHERE status = 'published'" . ($show ? ' AND ' . $filters[$show][1] : '') . ' ORDER BY ' . $sorts[$sort][1])->fetchAll()]);
} elseif (preg_match('#^/files/([A-Za-z0-9-]+)$#', $path, $m)) {
    $file = find_published_file($m[1]);
    $images = file_images((int) $file['id']);
    render('file', ['file' => $file, 'images' => $images, 'title' => $file['title'],
        'description' => mb_strimwidth($file['description'], 0, 180, '…'), 'ogImage' => img_url($images[0] ?? '')]);
} elseif (preg_match('#^/files/([A-Za-z0-9-]+)/3d(?:/([A-Za-z0-9_.-]*))?$#', $path, $m)) {
    $file = find_published_file($m[1]);
    if (!isset($m[2]) && !str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/')) {
        redirect('/files/' . $file['slug'] . '/3d/'); // so the page finds its model data next to it
    }
    serve_viewer($file, $m[2] ?? '');
} elseif ($method === 'POST' && preg_match('#^/files/([a-z0-9-]+)/get$#', $path, $m)) {
    check_csrf();
    request_download(find_published_file($m[1]));
} elseif (preg_match('#^/download/([a-f0-9]{40})$#', $path, $m)) {
    serve_download($m[1]);

// ---- Videos ----
} elseif ($path === '/videos') {
    render('videos', ['title' => 'Videos', 'videos' => videos_latest(12)]);

// ---- MakerWorld bookmark sends your models here (its secret key stands in for the login, which Safari won't send from another site) ----
} elseif ($path === '/makerworld-sync' && $method === 'POST') {
    $key = setting('mw_token');
    if ($key === '' || !hash_equals($key, (string) ($_GET['k'] ?? ''))) {
        http_response_code(403);
        exit('This bookmark is out of date. Copy it again from DR Admin → Files → Update from MakerWorld.');
    }
    require ROOT . '/app/admin.php';
    $_POST['links'] = (string) ($_POST['data'] ?? '');
    set_setting('mw_last_result', makerworld_import_run());
    // Hop to the admin from this page (not a redirect), so Safari treats it as your own site and keeps you logged in
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Updated</title>'
        . '<p style="font:600 18px system-ui;padding:24px">Done. Opening your files…</p>'
        . '<script>location.replace("/admin/files")</script><noscript><a href="/admin/files">Open your files</a></noscript>';
    exit;

// ---- Stats: taps sent by assets/js/stats.js ----
} elseif ($path === '/t' && $method === 'POST') {
    stats_beacon();

// ---- Admin as a home-screen app (fetched without the login cookie, so it skips the admin login check) ----
} elseif ($path === '/admin.webmanifest') {
    header('Content-Type: application/manifest+json');
    header('Cache-Control: no-cache');
    echo json_encode([
        'name' => setting('site_name', 'D.R. Made It') . ' Admin', 'short_name' => 'DR Admin', 'id' => '/admin',
        'start_url' => '/admin', 'scope' => '/admin', 'display' => 'standalone',
        'background_color' => '#000000', 'theme_color' => '#0a0a0b',
        'icons' => [['src' => asset('img/admin-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                    ['src' => asset('img/admin-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any']],
    ], JSON_UNESCAPED_SLASHES);

// ---- Robots ----
} elseif ($path === '/robots.txt') {
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /download/\nDisallow: /t$\nDisallow: /u/\n";
} elseif (!unsub_route($path, $method) && !apps_route($path) && !pages_route($path) && !redirect_route($path)) { // buttons, then old addresses
    not_found();
}
