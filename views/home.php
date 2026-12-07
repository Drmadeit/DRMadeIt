<?php
// Home: the most popular file as one compact card (picture, name, its numbers), the links beside it,
// then files and videos. Orange is the accent only: the first number, the label, one button.
$stats = [];
if ($popular) {
    foreach (preg_split('/\R/', trim((string) ($popular['stats'] ?? ''))) as $line) {
        if (str_contains($line, '|')) {
            [$n, $label] = array_map('trim', explode('|', $line, 2));
            $stats[] = [$n, $label];
        }
    }
}
$head = fn (string $title, string $href, string $more) => '<div class="h-head"><h2 class="h-title">' . e($title) . '</h2><a class="h-all" href="' . e($href) . '">' . e($more) . ' ›</a></div>';
?>
<h1 class="visually-hidden"><?= e(setting('site_name', 'D.R. Made It')) ?></h1>
<div class="h-front">
<?php if (($bio = setting('bio')) !== ''): ?><p class="h-bio"><?= e($bio) ?></p><?php endif; ?>

<div class="h-top">
  <?php if ($popular): ?>
    <a class="h-pop" href="/files/<?= e($popular['slug']) ?>">
      <span class="h-pop-pic">
        <?php if ($popular['thumb']): ?><img src="<?= e(img_url($popular['thumb'], true)) ?>" alt="" width="200" height="200"><?php else: ?><?= icon('file', 32) ?><?php endif; ?>
      </span>
      <span class="h-pop-body">
        <span class="h-eyebrow">Most popular · <?= e(price_label((int) $popular['price_cents'])) ?> <?= $popular['type'] === '3d' ? '3D print' : 'CNC' ?> file</span>
        <span class="h-pop-title"><?= e($popular['title']) ?></span>
        <?php if ($stats): ?>
          <span class="h-stats">
            <?php foreach ($stats as $i => [$n, $label]): ?>
              <span><b<?= $i === 0 ? ' class="acc"' : '' ?>><?= e($n) ?></b><small><?= e($label) ?></small></span>
            <?php endforeach; ?>
          </span>
        <?php endif; ?>
        <span class="h-go">Get the <?= (int) $popular['price_cents'] ? '' : 'free ' ?>file</span>
      </span>
      <?php if ($stats): /* phones: the numbers get their own row under the picture */ ?>
        <span class="h-stats" aria-hidden="true">
          <?php foreach ($stats as $i => [$n, $label]): ?>
            <span><b<?= $i === 0 ? ' class="acc"' : '' ?>><?= e($n) ?></b><small><?= e($label) ?></small></span>
          <?php endforeach; ?>
        </span>
      <?php endif; ?>
    </a>
  <?php endif; ?>

  <?php // Laptop: always 3 rows, as tall as the popular card. Past 3 links, rows split (first rows first): 4 = 2+1+1, 5 = 2+2+1, 6 = 2+2+2
  $n = count($links); $rowSizes = $n <= 3 ? array_fill(0, $n, 1) : array_map(fn ($r) => intdiv($n, 3) + ($r < $n % 3 ? 1 : 0), [0, 1, 2]);
  $rows = []; $at = 0; foreach ($rowSizes as $size) { $rows[] = array_slice($links, $at, $size); $at += $size; } ?>
  <nav class="h-links" aria-label="Links">
    <?php foreach ($rows as $row): ?><div class="h-row">
    <?php foreach ($row as $l): $href = button_href($l); $ext = is_external($href); $img = button_image($l); ?>
      <a class="h-link" data-t="btn:<?= (int) $l['id'] ?>" href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>>
        <?php if ($img !== ''): ?><img class="h-sq" src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="h-sq h-sq-edge"><?= icon($l['icon'] ?: ($l['kind'] === 'folder' ? 'folder' : 'link'), 20) ?></span><?php endif; ?>
        <span><?= e($l['title']) ?></span>
        <span class="h-chev"><?= icon('chevron', 18) ?></span>
      </a>
    <?php endforeach; ?>
    </div><?php endforeach; ?>
  </nav>
</div>

<?php if ($homeFiles): ?>
<section class="h-sec" aria-label="Files">
  <?= $head('Files', '/files', 'All files') ?>
  <div class="h-files">
    <?php foreach ($homeFiles as $f): ?>
      <a class="h-tile" href="/files/<?= e($f['slug']) ?>">
        <?php if ($f['thumb']): ?><img src="<?= e(img_url($f['thumb'], true)) ?>" alt="" loading="lazy" width="320" height="320"><?php else: ?><span class="h-empty"><?= icon('file', 26) ?></span><?php endif; ?>
        <small><?= e($f['type'] === '3d' ? '3D print' : 'CNC') ?> · <?= e(price_label((int) $f['price_cents'])) ?></small>
        <b><?= e($f['title']) ?></b>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($videos): ?>
<section class="h-sec" aria-label="Videos">
  <?= $head('Videos', '/videos', 'All videos') ?>
  <div class="h-vids">
    <?php foreach ($videos as $v): ?>
      <a class="h-vid" href="https://www.youtube.com/watch?v=<?= e($v['id']) ?>" target="_blank" rel="noopener">
        <span class="h-vid-pic"><img src="<?= e(youtube_thumb($v['id'])) ?>" alt="" loading="lazy" width="320" height="180"></span>
        <b><?= e(video_title($v['title'])) ?></b>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($socials = socials()): ?>
<nav class="socials h-socials" aria-label="Social">
  <?php foreach ($socials as $s): ?>
    <a href="<?= e($s['url']) ?>" aria-label="<?= e($s['label']) ?><?= $s['count'] !== '' ? ', ' . e($s['count']) . ' views' : '' ?>" target="_blank" rel="noopener"<?= $s['count'] !== '' ? ' class="has-count"' : '' ?>><?= icon($s['key']) ?><?php if ($s['count'] !== ''): ?><small aria-hidden="true"><?= e($s['count']) ?></small><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($total = socials_total($socials)): ?><p class="socials-total"><?= e($total) ?></p><?php endif; ?>
<?php endif; ?>

</div>
