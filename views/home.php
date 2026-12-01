<?php
// Home: buttons first. "Most popular" (the file with the most downloads) leads the buttons,
// then the link buttons from the admin, then videos and files. Same slim top bar as every page.
$head = fn (string $title, string $href, string $more) => '<a class="sec-head" href="' . e($href) . '"><h2 class="sec-title">' . e($title) . '</h2><span class="sec-all">' . e($more) . '</span><span class="link-chev">' . icon('chevron', 20) . '</span></a>';
?>
<h1 class="visually-hidden"><?= e(setting('site_name', 'D.R. Made It')) ?></h1>
<div class="front">

<nav class="links front-links" aria-label="Links">
  <?php if ($popular): ?>
    <a class="link link-popular" href="/files/<?= e($popular['slug']) ?>">
      <?php if ($popular['thumb']): ?>
        <img class="link-thumb" src="<?= e(img_url($popular['thumb'], true)) ?>" alt="" width="52" height="52">
      <?php else: ?>
        <span class="link-thumb link-icon"><?= icon('file', 26) ?></span>
      <?php endif; ?>
      <span class="link-title"><small>Most popular</small><?= e($popular['title']) ?></span>
      <span class="link-chev"><?= icon('chevron', 20) ?></span>
    </a>
  <?php endif; ?>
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
</nav>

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

<?php if ($homeFiles): ?>
<section class="front-sec front-files" aria-label="Files">
  <?= $head('Files', '/files', 'All') ?>
  <div class="thumbs thumbs-square">
    <?php foreach ($homeFiles as $f): $free = !(int) $f['price_cents']; ?>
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

<?php if ($socials = socials()): ?>
<nav class="socials front-socials" aria-label="Social">
  <?php foreach ($socials as $s): ?>
    <a href="<?= e($s['url']) ?>" aria-label="<?= e($s['label']) ?>" target="_blank" rel="noopener"><?= icon($s['key']) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

</div>
