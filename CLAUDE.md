# drmadeit.com project notes

Link hub, free/paid CNC file shop, private admin. PHP 8 front controller + SQLite, no build step.

## Working rules
- Keep answers short and plain.
- Check both phone (iPhone) and laptop (1440 wide) before shipping.

## Deploy
- Push to `main` -> Hostinger auto-deploys to drmadeit.com in about a minute.
- If a push doesn't show up after a few minutes, Hostinger missed the webhook: push another real commit, or press Deploy in Hostinger -> Advanced -> Git.
- Site data (SQLite, uploads, download files) lives outside the repo in `drmadeit-data/`. A deploy can't overwrite it.

## Layout
- `index.php` routes; `app/` logic (`shop.php` downloads, `api.php` upload API, `db.php` migrations, `variants.php`, `emaillist.php`, `stats.php`); `views/` templates; `assets/` css/js.
- `viewers/<name>/index.html`: 3D viewer pages, served at `/files/<slug>/3d/`. A file's viewer may be `name#design` (e.g. `shop-sheet#router-table-4x8`).
- `variants/<set>/`: made-to-measure sizes of one file. The dry rack has 187 (plywood x bit x rack width); combos that don't nest on a 4x8 are left out and greyed out in the pickers.
- `.htaccess` blocks app, views, viewers, variants, and .md/.json/.sqlite from the web.

## Posting files
- `POST /api/upload` with an API key header. New items are drafts unless `status=published`; `status=draft` takes one down. `GET /api/stats?days=30` returns the stats numbers.
- The key is never stored in this repo. Never commit it.

## State as of 2026-11-30
- Dry rack made-to-measure is live: /files/single-sheet-modular-dry-rack
- Shop Sheet Series: 11 designs, made-to-measure from the designer's generator v1.2 (variants/shop-<design>/), currently drafts. Sawhorses skip ply under 11/16" (load-bearing); Router Cabinet skips 25/32" and up (mid shelf hits the tray cleats, found by the assembly audit).
- Stats: taps on Amazon links are counted, visible at /admin/stats (Link taps). Read them with `GET /api/stats`.
