<?php
// A number on the picture: same tap-to-type box as the other calculators, placed on the drawing by hood.js
$chip = fn (string $name, string $label, string $default) => '<button type="button" class="field sh-chip" data-field="' . e($name) . '" data-type="len" data-default="' . e($default) . '">'
    . '<span class="f-label">' . e($label) . '</span><span class="f-val"></span></button>';
?>
<main class="form-app hood-app">
  <section class="hood-intro">
    <h2>Cut a box with sloped sides</h2>
    <p>Like a range hood. Tap any number on the picture to change it.</p>
  </section>

  <section class="fields">
    <?= app_choice('sides', 'How many sides of your box slope?', ['3' => '3 (back is on a wall)', '4' => 'All 4'], '3') ?>
  </section>

  <div class="sh" id="hood-shape">
    <svg viewBox="0 0 360 300" role="img" aria-label="Your box"></svg>
    <?= $chip('wt', 'Top width', '16') ?>
    <?= $chip('dt', 'Top depth', '10') ?>
    <?= $chip('h', 'Height', '30') ?>
    <?= $chip('wb', 'Bottom width', '36') ?>
    <?= $chip('db', 'Bottom depth', '21') ?>
  </div>
  <p class="sh-key">All sizes are the outside of the box.<span data-show-when="sides=3"> Depth is measured from the wall.</span></p>

  <section class="fields">
    <?= app_field('t', 'How thick is your wood?', 'len', '3/4') ?>
    <?= app_choice('joint', 'How do the corners meet?', ['miter' => 'Angled (mitered)', 'butt' => 'Overlapped (butt)'], 'miter') ?>
    <p class="hint-line" data-show-when="joint=miter">Both pieces get cut at an angle and meet in the middle. Cleanest look.</p>
    <div data-show-when="joint=butt"><?= app_choice('through', 'Which piece covers the corner?', ['front' => 'Front', 'sides' => 'Sides'], 'front') ?></div>
    <p class="hint-line" data-show-when="joint=butt">One piece covers the end of the other. Easier to cut and glue.</p>
  </section>
  <p class="note" data-out="msg"></p>

  <h2 class="list-title">The numbers you'll use</h2>
  <section class="outs" aria-live="polite">
    <div class="out out-big"><span>Blade tilt for the corners</span><b data-out="corner">—</b></div>
    <div class="out"><span data-out="flat-label">Tilt for the top and bottom</span><b data-out="flat">—</b></div>
    <?= app_out('pieces', 'Pieces to cut') ?>
  </section>

  <h2 class="list-title">How to cut each piece</h2>
  <div class="hood-panels" data-out="panels"></div>

  <h2 class="list-title">Fit it on your sheets</h2>
  <section class="fields">
    <?= app_field('qty', 'How many are you making?', 'num', '1') ?>
    <?= app_choice('sheet', 'Sheet size', ['48x96' => '4×8', '48x120' => '4×10', '60x60' => '5×5', '60x120' => '5×10', 'custom' => 'Other'], '48x96') ?>
    <div data-show-when="sheet=custom"><?= app_field('sw', 'Sheet width', 'len', '48') ?></div>
    <div data-show-when="sheet=custom"><?= app_field('sl', 'Sheet length', 'len', '96') ?></div>
    <?= app_field('kerf', 'Blade width (space between pieces)', 'len', '1/8') ?>
    <?= app_field('margin', 'Trim off each sheet edge', 'len', '1/4') ?>
    <?= app_choice('grain', 'Grain runs up every piece', ['1' => 'Yes', '0' => "Doesn't matter"], '1') ?>
  </section>
  <section class="outs" aria-live="polite">
    <?= app_out('sheets', 'Sheets you need') ?>
    <?= app_out('fill', 'Wood used') ?>
  </section>
  <div class="hood-nest" data-out="nest"></div>

  <details class="help"><summary>Tips</summary>
    <p><b>Cut a test corner from scrap first.</b> Saw tilt scales are often off by a degree.</p>
    <p><b>Track saw:</b> outside face up, rail on your line. <b>Miter saw:</b> only if the piece fits; outside face down, bottom edge on the fence.</p>
    <p><b>Thickness is already counted.</b> Every size here makes the outside of the box match your numbers.</p>
  </details>
</main>
