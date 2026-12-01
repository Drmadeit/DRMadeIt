<?php
// Home: straight to the point. The newest file up top, then the links, videos and files.
// Uses the same slim top bar as every other page (no big header photo).
$feature = $homeFiles[0] ?? null;
$moreFiles = array_slice($homeFiles, 1);
$head = fn (string $title, string $href, string $more) => '<a class="sec-head" href="' . e($href) . '"><h2 class="sec-title">' . e($title) . '</h2><span class="sec-all">' . e($more) . '</span><span class="link-chev">' . icon('chevron', 20) . '</span></a>';
?>
<h1 class="visually-hidden"><?= e(setting('site_name', 'D.R. Made It')) ?></h1>
<div class="front">

<?php if ($feature): $free = !(int) $feature['price_cents'];
    $blurb = trim((string) strtok((string) $feature['description'], "\n"));
    $blurb = mb_strlen($blurb) > 150 ? rtrim(mb_substr($blurb, 0, 148)) . '…' : $blurb; ?>
<a class="feat" href="/files/<?= e($feature['slug']) ?>">
  <span class="feat-media">
    <?php if ($feature['thumb']): ?><img src="<?= e(img_url($feature['thumb'])) ?>" alt="" width="800" height="600"><?php else: ?><span class="thumb-empty"><?= icon('file', 32) ?></span><?php endif; ?>
  </span>
  <span class="feat-body">
    <small class="feat-tag"><?= e(price_label((int) $feature['price_cents'])) ?> · <?= e($feature['type'] === '3d' ? '3D print' : 'CNC') ?></small>
    <b class="feat-title"><?= e($feature['title']) ?></b>
    <?php if ($blurb !== ''): ?><span class="feat-text"><?= e($blurb) ?></span><?php endif; ?>
    <span class="btn feat-btn"><?= $free ? 'Get it free' : 'See it' ?></span>
  </span>
</a>
<?php endif; ?>

<?php if ($links): ?>
<nav class="links front-links" aria-label="Links">
  <?php foreach ($links as $l): $href = button_href($l); $ext = is_external($href); $img = button_image($l); ?>
    <a class="link<?= $l['featured'] ? ' is-featured' : '' ?>" data-t="btn:<?= (int) $l['id'] ?>" href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>>
      <?php if ($img !== ''): ?>
        <img class="link-thumb" src="<?= e($img) ?>" alt="" width="52" height="52" loading="lazy">
      <?php else: ?>
        <span class="link-thumb link-icon"><?= icon($l['icon'] ?: ($l['kind'] === 'folder' ? 'folder' : 'link'), 26) ?></span>
      <?php endif; ?>
      <span class="link-title"><?= e($l['title']) ?></span>
      <span class="link-chev"><?= icon('chevron', 20) ?></span>
    </a>
  <?php endforeach; ?>
  <?php if ($socials = socials()): ?>
  <span class="socials front-socials">
    <?php foreach ($socials as $s): ?>
      <a href="<?= e($s['url']) ?>" aria-label="<?= e($s['label']) ?>" target="_blank" rel="noopener"><?= icon($s['key']) ?></a>
    <?php endforeach; ?>
  </span>
  <?php endif; ?>
</nav>
<?php endif; ?>

<?php if ($videos): ?>
<section class="front-sec front-videos" aria-label="Latest videos">
  <?= $head('Latest videos', '/videos', 'All') ?>
  <div class="thumbs thumbs-tall">
    <?php foreach ($videos as $v): ?>
      <a class="thumb" href="https://www.youtube.com/watch?v=<?= e($v['id']) ?>" target="_blank" rel="noopener">
        <span class="thumb-crop"><img src="<?= e(youtube_thumb($v['id'])) ?>" alt="" loading="lazy" width="320" height="180">
          <span class="thumb-bar"><span><?= e($v['title']) ?></span></span></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($moreFiles): ?>
<section class="front-sec front-files" aria-label="Files">
  <?= $head('Files', '/files', 'All') ?>
  <div class="thumbs thumbs-square">
    <?php foreach ($moreFiles as $f): $free = !(int) $f['price_cents']; ?>
      <a class="thumb" href="/files/<?= e($f['slug']) ?>">
        <span class="thumb-media">
          <?php if ($f['thumb']): ?><img src="<?= e(img_url($f['thumb'], true)) ?>" alt="" loading="lazy" width="320" height="320"><?php else: ?><span class="thumb-empty"><?= icon('file', 26) ?></span><?php endif; ?>
          <span class="thumb-bar"><small class="thumb-tag<?= $free ? '' : ' is-paid' ?>"><?= e(price_label((int) $f['price_cents'])) ?> · <?= e($f['type'] === '3d' ? '3D' : 'CNC') ?></small><span><?= e($f['title']) ?></span></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

</div>
