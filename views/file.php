<?php
$free = (int) $file['price_cents'] === 0;
$embed = $file['video_url'] ? youtube_embed_url($file['video_url']) : null;
?>
<article class="page">
  <a class="crumb" href="/files">← All files</a>
  <?php if ($file['status'] !== 'published'): ?><p class="notice">Draft: only you can see this page.</p><?php endif; ?>

  <div class="file-layout">
  <div class="file-media">
  <?php $has3d = !empty($file['viewer']) && viewer_dir($file['viewer']); ?>
  <?php if ($images): ?>
  <div class="gallery" aria-label="Photos">
    <?php foreach ($images as $i => $img): ?>
      <?php if ($i === 0 && $has3d): // the cover is the way into 3D: big screens spin it right here, phones open the 3D page ?>
      <a class="spin3d" href="<?= e(viewer_href($file)) ?>" data-embed="<?= e(preg_replace('/(#|$)/', '?embed=1$1', viewer_href($file), 1)) ?>">
        <img src="<?= e(img_url($img)) ?>" alt="<?= e($file['title']) ?>: open the 3D model">
        <span class="spin3d-badge"><?= icon('cube', 18) ?> Spin it in 3D</span>
      </a>
      <?php else: ?>
      <img src="<?= e(img_url($img)) ?>" alt="<?= e($file['title']) ?> photo <?= $i + 1 ?>" <?= $i ? 'loading="lazy"' : '' ?>>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <script>
  (function () {
    var a = document.querySelector('.spin3d');
    if (!a) return;
    a.addEventListener('click', function (ev) {
      if (!matchMedia('(min-width: 900px)').matches) return; // phones: the full 3D page
      ev.preventDefault();
      var box = document.createElement('div'); box.className = 'spin3d-live';
      box.innerHTML = '<iframe title="3D model" allow="fullscreen"></iframe><a class="spin3d-full" href="">Open the full 3D view, with the cut sheets</a>';
      box.firstChild.src = a.dataset.embed; box.lastChild.href = a.href;
      a.replaceWith(box);
    });
  })();
  </script>
  <?php if (count($images) > 1): ?><p class="gallery-hint">Swipe for more photos</p><?php endif; ?>
  <?php endif; ?>
  </div>
  <div class="file-info">

  <h1 class="page-title<?= mb_strlen($file['title']) > 22 ? ' is-long' : '' ?>"><?= e($file['title']) ?></h1>
  <p class="meta"><?= e(type_label($file['type'])) ?> · <b class="<?= $free ? 'free' : '' ?>"><?= e(price_label((int) $file['price_cents'])) ?></b></p>
  <?php if ($has3d && !$images): ?>
    <a class="btn btn-outline btn-wide btn-3d" href="<?= e(viewer_href($file)) ?>"><?= icon('ruler', 20) ?> Explore it in 3D</a>
  <?php endif; ?>

  <?php if ($mw = $file['makerworld_url'] ?? ''): ?>
    <div class="mw-box">
      <a class="btn btn-wide" href="<?= e($mw) ?>" target="_blank" rel="noopener" data-t="mw:<?= (int) $file['id'] ?>">Get it on MakerWorld</a>
      <p class="mw-note">Free with a MakerWorld account. Downloading it there supports me.</p>
    </div>
  <?php endif; ?>

  <?php if ($free && $file['file_path'] !== ''): ?>
    <div class="get-box" id="get">
      <?php if (!empty($directLink)): ?>
        <p class="ok"><b>Thanks!</b> Here's your download. (Our email is acting up, so you get it right here.)</p>
        <a class="btn btn-wide" href="<?= e($directLink) ?>">Download now</a>
      <?php elseif (!empty($sent)): ?>
        <p class="ok"><b>Check your email.</b> The download link is on its way to <?= e($email ?? '') ?>. It works <?= LINK_USES ?> times for <?= LINK_HOURS ?> hours. Not there? Check spam.</p>
      <?php else: ?>
        <form method="post" action="/files/<?= e($file['slug']) ?>/get#get" class="get-form">
          <?= csrf_field() ?>
          <?php if (!empty($formError)): ?><p class="error"><?= e($formError) ?></p><?php endif; ?>
          <?php if ($vset = variant_set((string) ($file['variants'] ?? ''))): $vp = variant_pick($vset, $_POST ?: $_GET); ?>
          <div class="fit-pick" data-keys="<?= e(implode(' ', array_keys($vset['items']))) ?>">
            <?php foreach (($vset['labels'] ?? []) + ['t' => 'Plywood', 'b' => 'Profile bit', 'w' => 'Rack width'] as $g => $glabel): ?>
              <?php if (count($vset['options'][$g]) === 1): // only one choice: no picker ?>
              <input type="hidden" name="<?= $g ?>" value="<?= e($vset['options'][$g][0]['value']) ?>">
              <?php else: ?>
              <label><?= e($glabel) ?> <select name="<?= $g ?>"><?php foreach ($vset['options'][$g] as $o): ?><option value="<?= e($o['value']) ?>"<?= $o['value'] === $vp[$g] ? ' selected' : '' ?>><?= e($o['label']) ?></option><?php endforeach; ?></select></label>
              <?php endif; ?>
            <?php endforeach; ?>
            <p class="fine"><?= e($vset['note'] ?? 'Measure your sheet. The slots and notches are cut to fit it.') ?></p>
          </div>
          <script>
          (function () { // grey out bits that don't work with the chosen plywood + spacing
            var box = document.currentScript.previousElementSibling, keys = ' ' + box.dataset.keys + ' ';
            var sel = function (n) { return box.querySelector('[name=' + n + ']'); };
            var k = function (t, b, w) { return ' t' + t.replace('/', '-') + '_b' + b.replace('/', '-') + '_w' + w + ' '; };
            function sync() {
              var t = sel('t').value, w = sel('w').value, b = sel('b');
              if (!b.options) return; // bit is fixed
              [].forEach.call(b.options, function (o) { o.disabled = keys.indexOf(k(t, o.value, w)) < 0; });
              if (b.selectedOptions[0].disabled) { var ok = [].find.call(b.options, function (o) { return !o.disabled; }); if (ok) b.value = ok.value; }
            }
            box.addEventListener('change', sync); sync();
          })();
          </script>
          <?php endif; ?>
          <label for="email"><?= $mw ? 'No account? Email me the free download' : 'Email me the free download' ?></label>
          <input id="email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="<?= e($email ?? '') ?>">
          <label class="check"><input type="checkbox" name="watch" value="1"> Email me if this file gets updated</label>
          <label class="check"><input type="checkbox" name="news" value="1"> Email me when new files come out</label>
          <p class="fine">No spam. Every email has a one-tap unsubscribe.</p>
          <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
          <button class="btn">Send download link</button>
        </form>
      <?php endif; ?>
    </div>
  <?php elseif ($free && !$mw): ?>
    <p class="mw-note"><b>Cut files coming soon.</b> Take a look around the 3D model for now.</p>
  <?php elseif ($file['buy_url']): ?>
    <a class="btn btn-wide<?= $mw ? ' btn-outline' : '' ?>" href="<?= e($file['buy_url']) ?>" target="_blank" rel="noopener">Buy for <?= e(price_label((int) $file['price_cents'])) ?></a>
  <?php endif; ?>

  </div>

  <div class="file-more">
  <?php if ($file['description']): ?><div class="prose"><?= paragraphs($file['description']) ?></div><?php endif; ?>

  <dl class="specs">
    <?php if ($file['formats']): ?>
      <dt>Formats</dt>
      <dd><?php foreach (array_filter(array_map('trim', explode(',', $file['formats']))) as $fmt): ?><span class="tag"><?= e($fmt) ?></span><?php endforeach; ?></dd>
    <?php endif; ?>
    <?php if ($file['notes']): ?><dt><?= $file['type'] === '3d' ? 'Printer notes' : 'Material &amp; machine' ?></dt><dd class="prose"><?= paragraphs($file['notes']) ?></dd><?php endif; ?>
    <dt>License</dt><dd><?= e(license_text($file['license'])) ?></dd>
  </dl>

  <?php if ($embed): ?>
    <div class="video"><iframe src="<?= e($embed) ?>" title="Video for <?= e($file['title']) ?>" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe></div>
  <?php elseif ($file['video_url']): ?>
    <a class="btn btn-outline" href="<?= e($file['video_url']) ?>" target="_blank" rel="noopener">Watch the video</a>
  <?php endif; ?>
  </div>
  </div>
</article>
<?php if ($more = more_files((int) $file['id'])): ?>
<section class="h-sec more-files" aria-label="More files">
  <div class="h-head"><h2 class="h-title">More files</h2><a class="h-all" href="/files">All files ›</a></div>
  <div class="h-files">
    <?php foreach ($more as $f): ?>
      <a class="h-tile" href="/files/<?= e($f['slug']) ?>">
        <?php if ($f['thumb']): ?><img src="<?= e(img_url($f['thumb'], true)) ?>" alt="" loading="lazy" width="320" height="320"><?php else: ?><span class="h-empty"><?= icon('file', 26) ?></span><?php endif; ?>
        <small><?= e($f['type'] === '3d' ? '3D print' : 'CNC') ?> · <?= e(price_label((int) $f['price_cents'])) ?></small>
        <b><?= e($f['title']) ?></b>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
