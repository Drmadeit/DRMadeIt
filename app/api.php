<?php
declare(strict_types=1);

/**
 * Upload door for Claude (or any script you trust): add or update files without the admin.
 *   GET  /api/files   -> list of your file items (id, title, slug, status, review)
 *   GET  /api/review  -> just the ones waiting for the final check (review = waiting)
 *   GET  /api/stats   -> the Stats screen as numbers (?days=7, 30, or 0 for all time). Counts only, no email addresses.
 *   POST /api/upload  -> add a file item (a draft unless status=published), or update one (id=… or slug=…)
 *                        status=published / status=draft puts it live or takes it down.
 * Key: header "Authorization: Bearer <key>" (or X-Api-Key). Only a hash of the key is stored here.
 * Make a new key in Admin → Settings → Uploads (the old one stops working).
 */

function api_route(string $path, string $method): bool
{
    if (!str_starts_with($path, '/api/')) {
        return false;
    }
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    $hdr = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $key = preg_match('/^Bearer\s+(\S+)$/i', $hdr, $m) ? $m[1] : (string) ($_SERVER['HTTP_X_API_KEY'] ?? $_POST['key'] ?? '');
    $hash = setting('api_key_hash');
    if ($hash === '' || $key === '' || !hash_equals($hash, hash('sha256', $key))) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Wrong or missing key. Make a new one in Admin → Settings → Uploads.']);
        return true;
    }
    try {
        $out = match (true) {
            $path === '/api/files' && $method === 'GET' => ['ok' => true, 'files' => db()->query(
                "SELECT id, title, slug, type, status, review, viewer, variants, makerworld_url, '" . base_url() . "/files/' || slug AS url FROM files ORDER BY id")->fetchAll()],
            $path === '/api/review' && $method === 'GET' => ['ok' => true, 'waiting' => db()->query(
                "SELECT id, title, slug, type, status, viewer, variants, notes, '" . base_url() . "/files/' || slug AS url FROM files WHERE review = 'waiting' ORDER BY id")->fetchAll()],
            $path === '/api/stats' && $method === 'GET' => ['ok' => true, 'days' => ($d = max(0, min(3650, (int) ($_GET['days'] ?? 30))))] + stats_report($d),
            $path === '/api/upload' && $method === 'POST' => api_upload(),
            $path === '/api/fetch' && $method === 'GET' => api_fetch(), // review: download a file's zip or a 3D page file, drafts included
            default => null,
        };
    } catch (RuntimeException $ex) {
        http_response_code(400);
        $out = ['ok' => false, 'error' => $ex->getMessage()];
    }
    if ($out === null) {
        http_response_code(404);
        $out = ['ok' => false, 'error' => 'Use GET /api/files, GET /api/review, GET /api/stats, GET /api/fetch or POST /api/upload.'];
    }
    echo json_encode($out, JSON_UNESCAPED_SLASHES);
    return true;
}

/**
 * For the site session's final check: GET /api/fetch?slug=x streams that file's download (drafts too);
 * GET /api/fetch?viewer=name&path=index.html streams one file of a 3D page. Key required like every /api call.
 */
function api_fetch(): never
{
    if (($slug = strtolower(trim((string) ($_GET['slug'] ?? '')))) !== '') {
        $st = db()->prepare('SELECT file_path FROM files WHERE slug = ?');
        $st->execute([$slug]);
        $rel = (string) ($st->fetchColumn() ?: throw new RuntimeException('No file with that slug.'));
        $full = realpath(DATA_DIR . '/files/' . $rel);
        $base = realpath(DATA_DIR . '/files');
    } else {
        $dir = viewer_dir((string) ($_GET['viewer'] ?? '')) ?? throw new RuntimeException('No 3D page with that name.');
        $full = realpath($dir . '/' . ltrim((string) ($_GET['path'] ?? 'index.html'), '/'));
        $base = realpath($dir);
    }
    if (!$full || !$base || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
        throw new RuntimeException('Not found.');
    }
    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . filesize($full));
    header('Content-Disposition: attachment; filename="' . basename($full) . '"');
    readfile($full);
    exit;
}

function api_upload(): array
{
    $p = fn (string $k) => trim((string) ($_POST[$k] ?? ''));
    $file = null;
    if ($p('id') !== '' || $p('slug') !== '') {
        $st = db()->prepare('SELECT * FROM files WHERE id = ? OR slug = ?');
        $st->execute([(int) $p('id'), strtolower($p('slug'))]);
        $file = $st->fetch() ?: throw new RuntimeException('No file with that id/slug. GET /api/files lists them.');
    }
    // A live file changes only through the site session's final check. Other sessions send their change as a
    // draft (it lands in the review queue) and the site session applies it. The site session passes live_edit=1.
    if ($file && $file['status'] === 'published' && $p('live_edit') !== '1') {
        throw new RuntimeException('"' . $file['title'] . '" is live, so changes to it go through review. Upload your change as a new draft '
            . '(no slug; slug_word=' . $file['slug'] . '-update) and say in notes what it changes on ' . $file['slug'] . '. David\'s site session will check it and apply it.');
    }
    $changes = [];
    $set = function (string $col, $val) use (&$changes) { $changes[$col] = $val; };
    foreach (['title', 'description', 'notes', 'formats', 'stats'] as $k) {
        if (isset($_POST[$k])) {
            $set($k, $p($k));
        }
    }
    if (isset($_POST['type'])) {
        $set('type', $p('type') === '3d' ? '3d' : 'cnc');
    }
    if (isset($_POST['price'])) {
        $set('price_cents', max(0, (int) round((float) str_replace(['$', ','], '', $p('price')) * 100)));
    }
    foreach (['buy_url', 'makerworld_url', 'video_url'] as $k) {
        if (isset($_POST[$k])) {
            $set($k, clean_url($p($k)));
        }
    }
    if (!empty($_FILES['download']['name'])) {
        $set('file_path', save_api_file($_FILES['download']));
        if (empty($_POST['formats'])) {
            $set('formats', strtoupper(implode(', ', detect_formats(DATA_DIR . '/files/' . $changes['file_path']))));
        }
    }
    // Interactive page (3D model etc.): viewer_name + viewer_files[] (index.html plus anything it loads)
    // Or point at a 3D page that's already on the site: viewer=shop-sheet#router-4x8 (# opens it on that design)
    if ($p('viewer') !== '') {
        viewer_dir($p('viewer')) && preg_match('/^[a-z0-9-]{1,60}(#[A-Za-z0-9_-]{1,60})?$/', $p('viewer')) ?: throw new RuntimeException('No 3D page called ' . viewer_base($p('viewer')) . ' on the site.');
        $set('viewer', $p('viewer'));
    }
    if ($p('viewer_name') !== '' && !empty($_FILES['viewer_files']['name'][0] ?? '')) {
        $set('viewer', save_viewer($p('viewer_name'), $_FILES['viewer_files']));
    }
    if (isset($_POST['variants'])) { // made-to-measure set (a folder in variants/), or empty to turn it off
        $p('variants') === '' || variant_set($p('variants')) !== null ?: throw new RuntimeException('No made-to-measure set called ' . $p('variants') . '.');
        $set('variants', $p('variants'));
    }
    if (in_array($p('status'), ['published', 'draft'], true)) {
        $set('status', $p('status'));
    }
    // Review queue: a draft upload waits for the final check; publishing (or review=done) clears it
    if ($p('review') === 'done' || $p('status') === 'published') {
        $set('review', '');
    } elseif ($p('review') === 'waiting' || ($p('status') !== 'draft' && $changes && (!$file || $file['status'] !== 'published'))) {
        $set('review', 'waiting');
    }
    if (!$file) {
        $title = $changes['title'] ?? '';
        if ($title === '') {
            throw new RuntimeException('A new file needs a title.');
        }
        $changes += ['slug' => file_address($p('slug_word'), 0, null), 'status' => 'draft', 'license' => 'personal'];
        $cols = array_keys($changes);
        db()->prepare('INSERT INTO files (' . implode(', ', $cols) . ', sort_order) VALUES (:' . implode(', :', $cols) . ', (SELECT COALESCE(MAX(sort_order), -1) + 1 FROM files))')
            ->execute($changes);
        $id = (int) db()->lastInsertId();
    } else {
        $id = (int) $file['id'];
        if ($changes) {
            db()->prepare('UPDATE files SET ' . implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($changes))) . ' WHERE id = :id')
                ->execute($changes + ['id' => $id]);
        }
    }
    // Photos: added after the existing ones (replace_photos=1 clears them first)
    $photos = 0;
    if (!empty($_FILES['photos']['name'][0] ?? '')) {
        if ($p('replace_photos') === '1') {
            $old = db()->prepare('SELECT image FROM file_images WHERE file_id = ?');
            $old->execute([$id]);
            foreach ($old->fetchAll(PDO::FETCH_COLUMN) as $img) {
                delete_image($img);
            }
            db()->prepare('DELETE FROM file_images WHERE file_id = ?')->execute([$id]);
        }
        $ins = db()->prepare('INSERT INTO file_images (file_id, image, sort_order) VALUES (?, ?, (SELECT COALESCE(MAX(sort_order), -1) + 1 FROM file_images WHERE file_id = ?))');
        foreach ($_FILES['photos']['name'] as $i => $n) {
            $one = ['name' => $n, 'tmp_name' => $_FILES['photos']['tmp_name'][$i], 'error' => $_FILES['photos']['error'][$i], 'size' => $_FILES['photos']['size'][$i]];
            $ins->execute([$id, save_uploaded_image($one), $id]);
            $photos++;
        }
    }
    $st = db()->prepare('SELECT id, title, slug, status, review, viewer FROM files WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return ['ok' => true, 'created' => !$file, 'file' => $row, 'photos_added' => $photos,
        'page' => base_url() . '/files/' . $row['slug'], 'viewer_page' => $row['viewer'] !== '' ? base_url() . viewer_href($row) : null,
        'admin' => base_url() . '/admin/files/' . $id,
        'note' => $row['status'] === 'published' ? 'This file is live; changes show now.' : 'Saved as a draft. Publish it in the admin when it looks right.'];
}

/** Like the admin upload, but also accepts files that weren't sent through a browser form. */
function save_api_file(array $f): string
{
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The download file did not upload (too big? limit ' . upload_limit() . ').');
    }
    $name = ltrim(preg_replace('/[^A-Za-z0-9._-]+/', '-', basename((string) $f['name'])), '.-') ?: 'download.zip';
    if (preg_match('/\.(php\d?|phtml|phar|htaccess|html?|svgz?|js)$/i', $name)) {
        throw new RuntimeException('That download file type is not allowed.');
    }
    $info = pathinfo($name);
    $dest = DATA_DIR . '/files/' . $name;
    for ($i = 2; is_file($dest); $i++) {
        $dest = DATA_DIR . '/files/' . $info['filename'] . "-$i" . (isset($info['extension']) ? '.' . $info['extension'] : '');
    }
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save the download file.');
    }
    return basename($dest);
}

/** Save an interactive page into drmadeit-data/viewers/<name>/ (replacing an older one with that name). */
function save_viewer(string $name, array $files): string
{
    $name = slugify($name);
    $ok = ['html', 'json', 'js', 'css', 'png', 'jpg', 'jpeg', 'webp', 'svg'];
    $tmp = DATA_DIR . '/viewers/.incoming-' . bin2hex(random_bytes(4));
    @mkdir($tmp, 0750, true);
    foreach ($files['name'] as $i => $n) {
        $base = basename((string) $n);
        $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
        if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $base) || str_starts_with($base, '.') || !in_array($ext, $ok, true) || ($files['error'][$i] ?? 1) !== UPLOAD_ERR_OK) {
            throw new RuntimeException("Page file \"$base\" isn't allowed (html, json, js, css or images only).");
        }
        move_uploaded_file($files['tmp_name'][$i], "$tmp/$base");
    }
    if (!is_file("$tmp/index.html")) {
        array_map('unlink', glob("$tmp/*") ?: []);
        @rmdir($tmp);
        throw new RuntimeException('The interactive page needs an index.html.');
    }
    $dest = DATA_DIR . '/viewers/' . $name;
    if (is_dir($dest)) {
        array_map('unlink', glob("$dest/*") ?: []);
        @rmdir($dest);
    }
    rename($tmp, $dest);
    return $name;
}
