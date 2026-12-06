<main class="form-app">
  <section class="outs" aria-live="polite">
    <?= app_out('corner', 'Corners: blade bevel', true) ?>
    <?= app_out('lean-front', 'Front leans in') ?>
    <?= app_out('lean-side', 'Sides lean in') ?>
    <p class="note" data-out="msg"></p>
  </section>
  <section class="fields">
    <?= app_choice('sides', 'Sides', ['3' => '3 (on a wall)', '4' => '4'], '3') ?>
    <?= app_field('h', 'Height', 'len', '30') ?>
    <?= app_field('wb', 'Bottom width', 'len', '36') ?>
    <?= app_field('db', 'Bottom depth', 'len', '21') ?>
    <?= app_field('wt', 'Top width', 'len', '16') ?>
    <?= app_field('dt', 'Top depth', 'len', '10') ?>
    <?= app_field('t', 'Material thickness', 'len', '3/4') ?>
    <?= app_choice('joint', 'Corners', ['miter' => 'Mitered', 'butt' => 'Butt'], 'miter') ?>
    <div data-show-when="joint=butt"><?= app_choice('through', 'Runs past', ['front' => 'Front', 'sides' => 'Sides'], 'front') ?></div>
  </section>

  <h2 class="list-title">Panels</h2>
  <div class="hood-panels" data-out="panels"></div>

  <h2 class="list-title">Nest on your sheets</h2>
  <section class="fields">
    <?= app_field('qty', 'How many', 'num', '1') ?>
    <?= app_choice('sheet', 'Sheet', ['48x96' => '4×8', '48x120' => '4×10', '60x60' => '5×5', '60x120' => '5×10', 'custom' => 'Other'], '48x96') ?>
    <div data-show-when="sheet=custom"><?= app_field('sw', 'Sheet width', 'len', '48') ?></div>
    <div data-show-when="sheet=custom"><?= app_field('sl', 'Sheet length', 'len', '96') ?></div>
    <?= app_field('kerf', 'Blade kerf (gap between parts)', 'len', '1/8') ?>
    <?= app_field('margin', 'Trim off each sheet edge', 'len', '1/4') ?>
    <?= app_choice('grain', 'Grain runs up the panels', ['1' => 'Yes', '0' => "Doesn't matter"], '1') ?>
  </section>
  <section class="outs" aria-live="polite">
    <?= app_out('sheets', 'Sheets') ?>
    <?= app_out('fill', 'Sheet used') ?>
  </section>
  <div class="hood-nest" data-out="nest"></div>

  <details class="help" open><summary>How to use</summary>
    <p><b>Sizes are the outside</b> of the hood. With 3 sides the back is the wall, so the depths are measured from the wall.</p>
    <p><b>Lay out on the outside face.</b> Draw the bottom edge, measure the height straight up from it, and mark the top corners in from the bottom corners by the amounts shown.</p>
    <p><b>Rail angle</b> is how far the side edge turns off square from the bottom edge. <b>Bevel</b> is the blade tilt. The <b>long point</b> tells you which face ends up bigger at that edge, so you know which way to tilt.</p>
    <p><b>Track saw:</b> outside face up, rail on your line, blade at the bevel. <b>Miter saw</b> (if the panel fits): outside face down, bottom edge on the fence, miter = rail angle, bevel = bevel.</p>
    <p><b>Butt corners:</b> the panels that run past cover the end grain of the others. Every number already allows for the thickness.</p>
    <p>Cut a test corner from scrap first. Blade and saw scales vary.</p>
  </details>
</main>
