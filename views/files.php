<?php
$q = fn (string $show, string $sort) => ($p = http_build_query(array_filter(['show' => $show, 'sort' => $sort]))) ? '/files?' . $p : '/files';
$chip = function (string $label, string $key) use ($show, $sort, $q) {
    $on = $key === $show;
    return '<a class="chip' . ($on ? ' on' : '') . '" href="' . e($q($key, $sort)) . '"' . ($on ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
};
?>
<section class="page">
  <h1 class="page-title">Files</h1>
  <p class="page-lede">CNC and 3D print files from my shop.</p>
  <div class="files-bar">
    <?php if ($chips): ?>
    <nav class="chips" aria-label="Filter files">
      <?= $chip('All', '') ?><?php foreach ($chips as $key => $label): ?><?= $chip($label, $key) ?><?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if (count($files) > 1): ?>
    <form class="sort" method="get" action="/files">
      <?php if ($show): ?><input type="hidden" name="show" value="<?= e($show) ?>"><?php endif; ?>
      <label><span class="visually-hidden">Sort</span><select name="sort" onchange="this.form.submit()"><?php foreach ($sorts as $key => $label): ?><option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <noscript><button class="chip">Go</button></noscript>
    </form>
    <?php endif; ?>
  </div>

  <?php if (!$files): ?><p>No files here yet. Check back soon.</p><?php endif; ?>
  <div class="grid">
    <?php foreach ($files as $f): ?>
      <a class="tile" href="/files/<?= e($f['slug']) ?>">
        <span class="tile-media"><?php if ($f['thumb']): ?><img src="<?= e(img_url($f['thumb'], true)) ?>" alt="" loading="lazy"><?php else: ?><span class="tile-empty"></span><?php endif; ?><?php if ($f['featured']): ?><span class="tile-pin"><?= icon('pin', 13) ?> Pinned</span><?php endif; ?></span>
        <b><?= e($f['title']) ?></b>
        <small><?= e(type_label($f['type'])) ?> · <span class="<?= $f['price_cents'] ? '' : 'free' ?>"><?= e(price_label((int) $f['price_cents'])) ?></span></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>
