<?php
// One settings screen at a time; the list of screens is on the More tab.
$photo = function (string $key, string $label, string $hint = '', string $aspect = 'original') {
    echo photo_field($key, setting($key), $label, $hint, 'remove_' . $key, $aspect);
};
$field = fn (string $key, string $label, string $type = 'text', string $ph = '') =>
    '<label>' . e($label) . ' <input type="' . ($type === 'url' ? 'text' : $type) . '" name="' . e($key) . '" value="' . e(setting($key)) . '" placeholder="' . e($ph) . '"' . ($type === 'url' ? ' autocapitalize="none" inputmode="url"' : '') . '></label>';
?>
<a class="a-back" href="/admin/settings">‹ Settings</a>

<?php if (in_array($section, ['profile', 'social', 'email', 'amazon', 'wording'], true)): ?>
<form method="post" action="/admin/settings/<?= e($section) ?>" enctype="multipart/form-data" class="a-card a-form">
  <?= csrf_field() ?>

  <?php if ($section === 'profile'): ?>
    <?= $field('site_name', 'Name') ?>
    <?= $field('bio', 'One-line bio', 'text', 'Free CNC and 3D-print files, plus shop calculators that work with no signal.') ?>
    <?php $photo('hero_image', 'Header photo', 'Leave empty to use your carved-board background.', '16/9'); ?>
    <?php $photo('logo_image', 'Small logo', 'Shows at the top of inner pages and in browser tabs. Square works best.', '1'); ?>
    <fieldset class="a-fieldset">
      <legend>Home page, under the buttons</legend>
      <input type="hidden" name="home_sections_sent" value="1">
      <?php foreach (['videos_on_home' => 'Latest videos (3)', 'files_on_home' => 'Files (pinned first, then newest)'] as $k => $label): ?>
        <label class="a-check"><input type="checkbox" name="<?= $k ?>" value="1" <?= setting($k) === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php endforeach; ?>
    </fieldset>

  <?php elseif ($section === 'social'): ?>
    <p class="a-hint">Leave a box empty to hide that icon.</p>
    <?= $field('social_tiktok', 'TikTok', 'url', 'https://www.tiktok.com/@…') ?>
    <?= $field('social_tiktok_count', 'TikTok total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_instagram', 'Instagram', 'url', 'https://www.instagram.com/…') ?>
    <?= $field('social_instagram_count', 'Instagram total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_youtube', 'YouTube', 'url', 'https://www.youtube.com/@…') ?>
    <?= $field('social_youtube_count', 'YouTube total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_facebook', 'Facebook', 'url', 'https://www.facebook.com/…') ?>
    <?= $field('social_facebook_count', 'Facebook total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_x', 'X', 'url', 'https://x.com/…') ?>
    <?= $field('social_x_count', 'X total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_music', 'Music link', 'url', 'Spotify / Apple Music link') ?>
    <?= $field('social_music_count', 'Music total views (shown under the icon)', 'text', '31M') ?>
    <?= $field('social_music_label', 'Music label', 'text', 'Spotify') ?>

  <?php elseif ($section === 'email'): ?>
    <?php if ($mailErr = setting('mail_error')): ?><p class="a-error"><b>Last try failed:</b> <?= e($mailErr) ?></p><?php endif; ?>
    <?= $field('contact_email', 'Your email (test emails go here)', 'email') ?>
    <?= $field('mail_from', 'Send from address', 'email', 'you@drmadeit.com') ?>
    <?= $field('mail_from_name', 'Send from name', 'text', 'D.R. Made It') ?>
    <div class="a-grid2">
      <?= $field('smtp_host', 'SMTP server', 'text', 'smtp.gmail.com') ?>
      <?= $field('smtp_port', 'Port', 'text', '465') ?>
    </div>
    <?= $field('smtp_user', 'SMTP username', 'text', 'Your full Google email') ?>
    <?= $field('mail_address', 'Mailing address for email footers (optional)', 'text', 'PO Box 123, Raleigh, NC 27601') ?>
    <p class="a-hint">US law needs a mailing address at the bottom of "new file" emails. A PO box or virtual mailbox is fine. Until it's filled in, those emails stay switched off; download emails and file-update emails still work.</p>
    <label>SMTP password <small>(Google App Password<?= setting('smtp_pass') !== '' ? ', saved; leave blank to keep' : '' ?>)</small>
      <input type="password" name="smtp_pass" autocomplete="new-password"></label>
    <details class="a-help"><summary>How to get a Google App Password</summary>
      <p>In Safari open <b>myaccount.google.com/apppasswords</b> (turn on 2-Step Verification first if it asks). Name it "drmadeit", tap Create, copy the 16 letters and paste them above. Server <code>smtp.gmail.com</code>, port <code>465</code>, username = your full Google email.</p>
    </details>

  <?php elseif ($section === 'amazon'): ?>
    <?= $field('amazon_tag', 'Associates tracking ID (optional)', 'text', 'yourtag-20') ?>
    <p class="a-hint">If set, it's added to plain Amazon links that don't have one. Short amzn.to links already have it.</p>

  <?php elseif ($section === 'wording'): ?>
    <?= $field('footer_text', 'Footer line (bottom of every page)') ?>
    <p class="a-hint">Keep the Amazon Associates disclosure here.</p>
    <label>File license: personal use <textarea name="license_personal" rows="4"><?= e(setting('license_personal')) ?></textarea></label>
    <label>File license: commercial OK <textarea name="license_commercial" rows="4"><?= e(setting('license_commercial')) ?></textarea></label>
  <?php endif; ?>

  <button class="a-btn">Save</button>
</form>

<?php if ($section === 'email'): ?>
<form method="post" action="/admin/test-email" class="a-card a-form">
  <?= csrf_field() ?>
  <p class="a-hint">After saving, send yourself a test<?= setting('contact_email') ? ' (to ' . e(setting('contact_email')) . ')' : '' ?>.</p>
  <button class="a-btn a-btn-outline">Send test email</button>
</form>
<?php endif; ?>

<?php elseif ($section === 'backup'): ?>
<section class="a-card a-form">
  <?php $bk = glob(DATA_DIR . '/backups/backup-*.zip') ?: []; rsort($bk); ?>
  <p class="a-hint">The site saves a backup of your pages, links, settings and photos once a day and keeps the last <?= BACKUPS_KEEP ?>.
    <?= $bk ? 'Last one: ' . e(date('M j, g:ia', filemtime($bk[0]))) . '.' : 'None yet.' ?></p>
  <p class="a-hint">Once a month, download one and save it to iCloud, so a copy lives off Hostinger.</p>
  <a class="a-btn" href="/admin/backup">Download backup now</a>
</section>

<?php elseif ($section === 'password'): ?>
<form method="post" action="/admin/password" class="a-card a-form">
  <?= csrf_field() ?>
  <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
  <label>New password <small>(12+ characters)</small> <input type="password" name="new" required minlength="12" autocomplete="new-password"></label>
  <button class="a-btn">Change password</button>
</form>
<?php endif; ?>

<?php if ($section === 'uploads'): $newKey = $_SESSION['new_api_key'] ?? null; unset($_SESSION['new_api_key']); ?>
<section class="a-card a-form">
  <p class="a-status <?= setting('api_key_hash') !== '' ? 'is-live' : '' ?>"><?= setting('api_key_hash') !== '' ? '● On: Claude can add files to your site as drafts' : '○ Off' ?></p>
  <p class="a-hint">The "post to my site" skill uses a secret key to send new files, photos and 3D pages here. Everything new arrives as a <b>draft</b>; nothing goes public until you tap Publish.</p>
  <?php if ($newKey): ?>
    <label>Your new key <small>(shown once: copy it into the skill)</small> <input readonly value="<?= e($newKey) ?>" onfocus="this.select()"></label>
    <button type="button" class="a-btn" data-copy="<?= e($newKey) ?>">Copy key</button>
  <?php endif; ?>
  <form method="post" action="/admin/uploads/new-key" data-confirm="Make a new key? The skill stops working until you give it the new one."><?= csrf_field() ?>
    <button class="a-btn a-btn-outline">Make a new key</button></form>
  <?php if (setting('api_key_hash') !== ''): ?>
  <form method="post" action="/admin/uploads/off" data-confirm="Switch uploads from Claude off?"><?= csrf_field() ?>
    <button class="a-btn a-btn-outline">Switch off</button></form>
  <?php endif; ?>
  <p class="a-hint">Only make a new key if the old one leaked. Then tell Claude the new key so it can update the skill.</p>
</section>
<?php endif; ?>
