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
- Version (footer) = when the code last changed, made automatically from file times on deploy. `/version` returns it; `assets/js/version.js` reloads open pages when it changes (asks instead if they've typed in a form).
- `.htaccess` blocks app, views, viewers, variants, and .md/.json/.sqlite from the web.

## Posting files
- `POST /api/upload` with an API key header. New items are drafts unless `status=published`; `status=draft` takes one down. `GET /api/stats?days=30` returns the stats numbers.
- The key is never stored in this repo. Never commit it.

## Uploads from other Claude sessions
Other sessions (David's post-to-drmadeit skill) upload work as drafts and message this session, or David pastes their note here. Give each one a final run-through before publishing:
- files open and fit the sheet (read the DXFs back); for plywood builds, run the assembly audit on both sheet sizes and the thickness range offered
- the 3D page loads with no errors, phone and laptop
- cover, title and description are right; the download works
Then publish with `status=published` and tell David what was checked and anything left out.
- `GET /api/review` lists what's waiting. A failed upload: leave it a draft and send `review=done`.
- Live files refuse changes unless `live_edit=1` (only this session sends it). Other sessions send changes to a live file as a draft named `<slug>-update` with notes; apply it to the live file after the check, then delete or keep the draft as David prefers.

## State as of 2026-12-03
- Dry rack made-to-measure is live: /files/single-sheet-modular-dry-rack
- Shop Sheet Series: 11 designs from the designer's generator v1.4.1 (variants/shop-<design>/), currently drafts. David publishes each one only after he has built it (built so far: dry rack, paper towel drawer). Sawhorses and Folding start at 45/64" (thinner is skipped; load-bearing). Router Cabinet offers every thickness (v1.4.1 fixed the mid shelf at 25/32"+). Hoods: every thickness, 1/4" bit only; their zips add the cleat NC, air check and skin patterns. Router Table 4x8 fits 5 of 6 trays (6th from scrap, by design).
- Toolbox has Compound Angles (hoods/hoppers, /calc/hood, `assets/js/hood.js`): sloped-side panels as true 3D slabs (outside sizes, thickness, miter or butt), bevels/rail angles/long points, and a sheet nest (kerf, trim, grain). Math checked against the classic 45° hopper (35.26° / 30°).
- Stats: taps on Amazon links are counted, visible at /admin/stats (Link taps). Read them with `GET /api/stats`.
