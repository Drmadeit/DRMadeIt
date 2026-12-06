// Hood & Hopper: a box with sloped sides (range hood, hopper, planter, dust chute).
// Each panel is a real slab of the material: its outside face lies on the outside of the box,
// its inside face one thickness in. Every cut is a plane, so the sizes, bevels and rail angles
// all come from intersecting planes, the same way for mitered and butt corners.
// Nothing here touches the page except render(); build() and nest() are plain math.
(function () {
  const R2D = 180 / Math.PI;
  const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
  const add = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]];
  const mul = (a, k) => [a[0] * k, a[1] * k, a[2] * k];
  const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
  const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
  const len = (a) => Math.hypot(a[0], a[1], a[2]);
  const unit = (a) => mul(a, 1 / len(a));
  // A plane: points p with n·p = d, n pointing out of the solid it bounds.
  const plane = (n, d) => { const l = len(n); return { n: mul(n, 1 / l), d: d / l }; };
  const flip = (P) => ({ n: mul(P.n, -1), d: -P.d });
  const shift = (P, by) => ({ n: P.n, d: P.d + by });
  function meet(A, B, C) { // the point on three planes
    const det = dot(A.n, cross(B.n, C.n));
    if (Math.abs(det) < 1e-12) return null;
    return mul(add(add(mul(cross(B.n, C.n), A.d), mul(cross(C.n, A.n), B.d)), mul(cross(A.n, B.n), C.d)), 1 / det);
  }

  /**
   * in: { H, Wb, Db, Wt, Dt, t, sides: 3|4, joint: 'miter'|'butt', through: 'front'|'sides' }
   * Sizes are the OUTSIDE of the box. With 3 sides the back is the wall (y = 0) and the depths are from the wall.
   */
  function build(i) {
    const { H, Wb, Db, Wt, Dt, t } = i;
    const four = i.sides === 4;
    if (!(H > 0 && Wb > 0 && Db > 0 && Wt > 0 && Dt > 0)) return { error: 'Fill in the height and both sizes.' };
    if (!(t > 0)) return { error: 'Fill in the material thickness.' };
    if (Math.min(Wb, Wt) <= 2 * t || Math.min(Db, Dt) <= (four ? 2 : 1) * t) return { error: 'The box is too small for that thickness.' };

    const yb = four ? [-Db / 2, Db / 2] : [0, Db]; // back, front at the bottom
    const yt = four ? [-Dt / 2, Dt / 2] : [0, Dt];
    // Outside planes: each passes through its bottom edge (z = 0) and its top edge (z = H)
    const outer = {
      front: plane([0, H, yb[1] - yt[1]], H * yb[1]),
      left: plane([H, 0, (Wb - Wt) / 2], H * Wb / 2), // +x: the left side when you stand in front of the hood
      right: plane([-H, 0, (Wb - Wt) / 2], H * Wb / 2),
      back: plane([0, -H, -(yb[0] - yt[0])], -H * yb[0]),
    };
    const inner = (k) => shift(outer[k], -t);
    const bottom = plane([0, 0, -1], 0);
    const top = plane([0, 0, 1], H);
    const wall = plane([0, -1, 0], 0);
    // Seen from outside each panel: which panel is on its left and on its right
    const around = { front: ['left', 'right'], right: ['front', 'back'], back: ['right', 'left'], left: ['back', 'front'] };
    const names = four ? ['front', 'back', 'left', 'right'] : ['front', 'left', 'right'];
    const throughSet = i.joint === 'butt' ? (i.through === 'sides' ? ['left', 'right'] : ['front', 'back']) : [];

    function edgePlane(k, nb) {
      if (!names.includes(nb)) return { P: wall, kind: 'wall' };
      if (i.joint !== 'butt') { // miter: the plane halfway between the two panels
        const A = outer[k];
        const B = outer[nb];
        return { P: plane(sub(A.n, B.n), A.d - B.d), kind: 'miter' };
      }
      return throughSet.includes(k) ? { P: outer[nb], kind: 'through' } : { P: inner(nb), kind: 'between' };
    }

    const panels = names.map((k) => {
      const O = outer[k];
      const I = inner(k);
      const [lnb, rnb] = around[k];
      const L = edgePlane(k, lnb);
      const Rr = edgePlane(k, rnb);
      // Bound the slab: the edge planes face out of the panel
      const Lp = orient(L.P, O, I, Rr.P);
      const Rp = orient(Rr.P, O, I, L.P);
      const face = (F) => [meet(F, bottom, Lp), meet(F, bottom, Rp), meet(F, top, Rp), meet(F, top, Lp)];
      const of = face(O);
      const inf = face(I);
      if (of.some((p) => !p) || inf.some((p) => !p)) return null;
      // Flat layout of the panel: u to your right and v up the slope, seen from outside, on the outside face
      const u = unit(cross([0, 0, 1], O.n));
      const v = cross(O.n, u);
      const o = of[0];
      const flat = (p) => { const q = sub(p, mul(O.n, dot(O.n, p) - O.d)); return [dot(sub(q, o), u), dot(sub(q, o), v)]; };
      const out2 = of.map(flat);
      const in2 = inf.map(flat);
      const lean = Math.asin(Math.min(1, Math.abs(O.n[2]))) * R2D; // tilt from straight up
      const edge = (P, idxO, idxI, side, nb, kind) => {
        const a = out2[idxO[0]]; const b = out2[idxO[1]];
        const rail = Math.atan2(Math.abs(b[0] - a[0]), Math.abs(b[1] - a[1])) * R2D; // off square from the bottom edge
        // Compare the two faces' edges at the same height up the panel
        const at = (p, q, y) => p[0] + (q[0] - p[0]) * (y - p[1]) / (q[1] - p[1]);
        const yMid = (a[1] + b[1]) / 2;
        const midO = at(a, b, yMid);
        const midI = at(in2[idxI[0]], in2[idxI[1]], yMid);
        const outsideLong = side === 'left' ? midO <= midI + 1e-9 : midO >= midI - 1e-9;
        return { side, nb, kind, rail, bevel: Math.asin(Math.min(1, Math.abs(dot(P.n, O.n)))) * R2D, long: outsideLong ? 'outside' : 'inside', leansIn: side === 'left' ? b[0] > a[0] : b[0] < a[0] };
      };
      return {
        key: k,
        qty: 1,
        outer: out2,
        inner: in2,
        hull: hull(out2.concat(in2)),
        bottomLen: out2[1][0] - out2[0][0],
        topLen: out2[2][0] - out2[3][0],
        height: (out2[2][1] + out2[3][1]) / 2,
        insetL: out2[3][0] - out2[0][0],
        insetR: out2[1][0] - out2[2][0],
        lean,
        edges: [edge(Lp, [0, 3], [0, 3], 'left', lnb, L.kind), edge(Rp, [1, 2], [1, 2], 'right', rnb, Rr.kind)],
        bottomEdge: { bevel: lean, long: in2[0][1] < out2[0][1] ? 'inside' : 'outside' },
        topEdge: { bevel: lean, long: in2[3][1] > out2[3][1] ? 'inside' : 'outside' },
      };
    });
    if (panels.some((p) => !p)) return { error: 'Those sizes don\'t make a box. Check the numbers.' };
    return { panels: group(panels), all: panels };
  }

  // Point the edge plane away from the panel's middle
  function orient(P, O, I, other) {
    const mid = meet(O, plane([0, 0, 1], 0.001), other);
    if (!mid) return P;
    return dot(P.n, mid) - P.d > 0 ? flip(P) : P;
  }

  // The two sides (and front/back with 4 sides) are mirror images: show each shape once with a count
  function group(panels) {
    const out = [];
    for (const p of panels) {
      const twin = out.find((q) => Math.abs(q.bottomLen - p.bottomLen) < 1e-6 && Math.abs(q.topLen - p.topLen) < 1e-6 && Math.abs(q.height - p.height) < 1e-6
        && Math.abs(Math.abs(q.insetL - q.insetR) - Math.abs(p.insetL - p.insetR)) < 1e-6
        && Math.abs(Math.min(q.insetL, q.insetR) - Math.min(p.insetL, p.insetR)) < 1e-6);
      if (twin) { twin.qty++; twin.keys.push(p.key); } else out.push({ ...p, keys: [p.key] });
    }
    return out;
  }

  function hull(pts) {
    const p = pts.map((q) => [q[0], q[1]]).sort((a, b) => a[0] - b[0] || a[1] - b[1]);
    const cr = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    const lo = []; const hi = [];
    for (const q of p) { while (lo.length >= 2 && cr(lo[lo.length - 2], lo[lo.length - 1], q) <= 1e-12) lo.pop(); lo.push(q); }
    for (const q of p.slice().reverse()) { while (hi.length >= 2 && cr(hi[hi.length - 2], hi[hi.length - 1], q) <= 1e-12) hi.pop(); hi.push(q); }
    return lo.slice(0, -1).concat(hi.slice(0, -1)); // counterclockwise
  }

  // ---------- Nesting ----------
  // Each piece goes into the lowest spot it fits (then the leftmost), on the first sheet with room.
  // Pieces can turn upside down (and sideways if the grain doesn't matter), so trapezoids interlock.
  // A piece's outline is grown by half a kerf, so neighbors end up one kerf apart.
  const area = (poly) => Math.abs(poly.reduce((s, p, k) => { const q = poly[(k + 1) % poly.length]; return s + p[0] * q[1] - q[0] * p[1]; }, 0)) / 2;
  const bbox = (poly) => poly.reduce((b, p) => [Math.min(b[0], p[0]), Math.min(b[1], p[1]), Math.max(b[2], p[0]), Math.max(b[3], p[1])], [Infinity, Infinity, -Infinity, -Infinity]);
  const move = (poly, dx, dy) => poly.map((p) => [p[0] + dx, p[1] + dy]);
  const rot = (poly, q) => poly.map(([x, y]) => (q === 1 ? [-y, x] : q === 2 ? [-x, -y] : q === 3 ? [y, -x] : [x, y])); // quarter turns, still counterclockwise

  function grow(poly, r) { // push every edge out by r (convex, counterclockwise)
    if (r <= 0) return poly;
    const n = poly.length;
    const lines = poly.map((p, k) => {
      const q = poly[(k + 1) % n];
      const dx = q[0] - p[0]; const dy = q[1] - p[1]; const l = Math.hypot(dx, dy) || 1;
      return { p: [p[0] + (dy / l) * r, p[1] - (dx / l) * r], d: [dx, dy] };
    });
    return lines.map((a, k) => {
      const b = lines[(k + n - 1) % n];
      const den = b.d[0] * a.d[1] - b.d[1] * a.d[0];
      if (Math.abs(den) < 1e-12) return a.p;
      const s = ((a.p[0] - b.p[0]) * a.d[1] - (a.p[1] - b.p[1]) * a.d[0]) / den;
      return [b.p[0] + b.d[0] * s, b.p[1] + b.d[1] * s];
    });
  }
  function spanAt(poly, y) { // [xmin, xmax] where the line at height y crosses the polygon
    let lo = Infinity; let hi = -Infinity;
    for (let k = 0; k < poly.length; k++) {
      const a = poly[k]; const b = poly[(k + 1) % poly.length];
      if (y < Math.min(a[1], b[1]) - 1e-9 || y > Math.max(a[1], b[1]) + 1e-9) continue;
      if (Math.abs(b[1] - a[1]) < 1e-12) { lo = Math.min(lo, a[0], b[0]); hi = Math.max(hi, a[0], b[0]); continue; }
      const x = a[0] + (b[0] - a[0]) * (y - a[1]) / (b[1] - a[1]);
      lo = Math.min(lo, x); hi = Math.max(hi, x);
    }
    return lo <= hi ? [lo, hi] : null;
  }
  // The shifts dx that would make q (raised by dy) overlap placed piece p: one open interval, or null
  function blocked(p, pb, q, qb, dy) {
    const y0 = Math.max(pb[1], qb[1] + dy); const y1 = Math.min(pb[3], qb[3] + dy);
    if (y0 >= y1 - 1e-9) return null;
    let lo = Infinity; let hi = -Infinity;
    const ys = [y0, y1];
    for (const v of p) if (v[1] > y0 && v[1] < y1) ys.push(v[1]);
    for (const v of q) if (v[1] + dy > y0 && v[1] + dy < y1) ys.push(v[1] + dy);
    for (const y of ys) {
      const a = spanAt(p, y); const b = spanAt(q, y - dy);
      if (!a || !b) continue;
      lo = Math.min(lo, a[0] - b[1]); hi = Math.max(hi, a[1] - b[0]);
    }
    return lo < hi ? [lo, hi] : null;
  }
  function spot(placed, f, W, L, step) { // lowest, then leftmost, place for form f on one sheet
    for (let dy = 0; dy + f.h <= L + 1e-9; dy += step) {
      const bad = [];
      for (const pl of placed) { const iv = blocked(pl.g, pl.b, f.g, f.b, dy); if (iv) bad.push(iv); }
      bad.sort((a, b) => a[0] - b[0]);
      let x = 0;
      for (const iv of bad) { if (x <= iv[0] + 1e-9) break; if (x < iv[1]) x = iv[1]; }
      // x is the leftmost spot not inside any blocked interval that starts before it; check the rest
      let moved = true;
      while (moved) { moved = false; for (const iv of bad) if (x > iv[0] + 1e-9 && x < iv[1] - 1e-9) { x = iv[1]; moved = true; } }
      if (x + f.w <= W + 1e-9) return { x, y: dy };
    }
    return null;
  }

  /** pieces: [{ id, label, poly, qty }] in inches, up = along the sheet's length. sheet: { W, L }. grain: keep pieces upright or upside down only. */
  function nest(pieces, sheet, kerf, margin, grain) {
    const r = kerf / 2;
    const W = sheet.W - 2 * margin + kerf;
    const L = sheet.L - 2 * margin + kerf;
    const turns = grain ? [0, 2] : [0, 2, 1, 3];
    const list = [];
    for (const pc of pieces) for (let n = 0; n < pc.qty; n++) list.push(pc);
    const shapes = list.map((pc) => ({ pc, a: area(pc.poly), forms: turns.map((q) => {
      const poly = rot(pc.poly, q); const g = grow(poly, r); const b = bbox(g);
      const g0 = move(g, -b[0], -b[1]);
      return { q, poly: move(poly, -b[0], -b[1]), g: g0, b: bbox(g0), w: b[2] - b[0], h: b[3] - b[1] };
    }).filter((f) => f.w <= W + 1e-9 && f.h <= L + 1e-9) }));
    if (shapes.some((s) => !s.forms.length)) return { error: 'A panel is bigger than the sheet.', sheets: [] };
    shapes.sort((a, b) => Math.max(...b.forms.map((f) => Math.min(f.w, f.h))) - Math.max(...a.forms.map((f) => Math.min(f.w, f.h))) || b.a - a.a);
    const step = Math.max(0.25, Math.min(1, L / 200));
    const sheets = [];
    for (const s of shapes) {
      let put = null;
      for (const sh of sheets) {
        for (const f of s.forms) {
          const at = spot(sh.placed, f, W, L, step);
          if (at && (!put || at.y < put.at.y - 1e-9 || (Math.abs(at.y - put.at.y) < 1e-9 && at.x < put.at.x))) put = { sh, f, at };
        }
        if (put) break;
      }
      if (!put) { const sh = { placed: [] }; sheets.push(sh); put = { sh, f: s.forms[0], at: { x: 0, y: 0 } }; }
      const { f, at } = put;
      const g = move(f.g, at.x, at.y);
      put.sh.placed.push({ pc: s.pc, g, b: bbox(g), poly: move(f.poly, at.x + margin - r, at.y + margin - r) });
    }
    const total = pieces.reduce((t, pc) => t + area(pc.poly) * pc.qty, 0);
    return {
      W: sheet.W, L: sheet.L,
      sheets: sheets.map((sh) => ({ items: sh.placed.map((p) => ({ id: p.pc.id, label: p.pc.label, poly: p.poly })) })),
      fill: total / (sheets.length * sheet.W * sheet.L),
    };
  }

  // ---------- The page ----------
  const NAMES = { front: 'Front', back: 'Back', left: 'Left side', right: 'Right side' };
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const deg = (x) => (+x.toFixed(1)) + '°';

  function edgeName(nb, kind) {
    if (kind === 'wall') return 'Back edge (on the wall)';
    return 'Edge at the ' + (nb === 'front' ? 'front' : nb === 'back' ? 'back' : 'side');
  }
  function edgeLine(e) {
    if (e.bevel < 0.05 && e.rail < 0.05) return 'square cut';
    const parts = [];
    parts.push(e.rail < 0.05 ? 'square to the bottom' : `rail ${deg(e.rail)} off square`);
    parts.push(e.bevel < 0.05 ? 'no bevel' : `bevel ${deg(e.bevel)}, long point ${e.long}`);
    return parts.join(' · ');
  }

  function panelSvg(p, fmt) {
    const pts = p.outer;
    const b = bbox(pts);
    const w = b[2] - b[0]; const h = b[3] - b[1];
    const s = Math.min(220 / w, 150 / h);
    const ox = 50 - b[0] * s + (220 - w * s) / 2; const oy = 180;
    const P = (q) => [ox + q[0] * s, oy - q[1] * s];
    const d = pts.map((q, k) => (k ? 'L' : 'M') + P(q).map((v) => v.toFixed(1)).join(' ')).join('') + 'Z';
    const di = p.inner.map((q, k) => (k ? 'L' : 'M') + P(q).map((v) => v.toFixed(1)).join(' ')).join('') + 'Z';
    const [b0, b1, t1, t0] = pts.map(P);
    const hx = Math.max(b1[0], t1[0]) + 14;
    return `<svg class="hood-svg" viewBox="0 0 320 214" role="img" aria-label="${esc(NAMES[p.key])} panel">`
      + `<path d="${di}" class="hp-in"/><path d="${d}" class="hp-out"/>`
      + `<text x="${(b0[0] + b1[0]) / 2}" y="${oy + 20}" text-anchor="middle">${esc(fmt(p.bottomLen))}</text>`
      + `<text x="${(t0[0] + t1[0]) / 2}" y="${t0[1] - 8}" text-anchor="middle">${esc(fmt(p.topLen))}</text>`
      + `<path d="M${hx} ${oy}V${t1[1]}" class="hp-dim"/><path d="M${hx - 4} ${oy}h8M${hx - 4} ${t1[1]}h8" class="hp-dim"/>`
      + `<text x="${hx + 6}" y="${(oy + t1[1]) / 2 + 4}">${esc(fmt(p.height))}</text>`
      + '</svg>';
  }

  function panelCard(p, fmt) {
    const mirror = p.qty > 1 && p.keys.some((k) => k === 'left' || k === 'right');
    const title = p.keys.length > 1 ? (mirror ? 'Sides' : p.keys.map((k) => NAMES[k]).join(' & ')) : NAMES[p.key];
    const blank = bbox(p.hull);
    const rows = [
      ['Outside face', `bottom ${fmt(p.bottomLen)} · top ${fmt(p.topLen)} · height ${fmt(p.height)}`],
      ['Top corners in from the bottom corners', `left ${fmt(p.insetL)} · right ${fmt(p.insetR)}`],
      ...p.edges.map((e) => [edgeName(e.nb, e.kind), edgeLine(e)]),
      ['Bottom edge', p.bottomEdge.bevel < 0.05 ? 'square cut' : `bevel ${deg(p.bottomEdge.bevel)}, long point ${p.bottomEdge.long}`],
      ['Top edge', p.topEdge.bevel < 0.05 ? 'square cut' : `bevel ${deg(p.topEdge.bevel)}, long point ${p.topEdge.long}`],
      ['Cut it from', `${fmt(blank[2] - blank[0])} × ${fmt(blank[3] - blank[1])}`],
    ];
    return `<article class="hp"><h3>${esc(title)} <span>×${p.qty}</span></h3>`
      + (mirror ? '<p class="hp-note">A mirror pair: shown as the left side, seen from outside. Make the right side the opposite hand.</p>' : '')
      + panelSvg(p, fmt)
      + '<dl>' + rows.map(([k, v]) => `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join('') + '</dl></article>';
  }

  function nestSvg(n, sheetNo, count) {
    // Drawn sideways (sheet length across the screen), so "up the panel" points right
    const s = n.sheets[sheetNo];
    const W = n.W; const L = n.L;
    const P = (q) => [q[1], W - q[0]];
    const parts = s.items.map((it) => {
      const pts = it.poly.map(P);
      const c = pts.reduce((a, q) => [a[0] + q[0] / pts.length, a[1] + q[1] / pts.length], [0, 0]);
      const lb = it.box ? '' : (NAMES[it.label] || it.label).replace(' side', '');
      return `<path d="${pts.map((q, k) => (k ? 'L' : 'M') + q[0].toFixed(2) + ' ' + q[1].toFixed(2)).join('')}Z" class="nz-part"/>`
        + `<text x="${c[0].toFixed(1)}" y="${(c[1] + 1.6).toFixed(1)}" text-anchor="middle">${esc(lb)}</text>`;
    }).join('');
    return `<figure class="nz"><figcaption>Sheet ${sheetNo + 1} of ${count}</figcaption><svg viewBox="-1 -1 ${L + 2} ${W + 2}" role="img" aria-label="Sheet ${sheetNo + 1} layout">`
      + `<rect x="0" y="0" width="${L}" height="${W}" class="nz-sheet"/>${parts}</svg></figure>`;
  }

  function render(ctx) {
    const { len, num, vals, fmt, out, $ } = ctx;
    const inp = { H: len('h'), Wb: len('wb'), Db: len('db'), Wt: len('wt'), Dt: len('dt'), t: len('t'), sides: vals.sides === '4' ? 4 : 3, joint: vals.joint, through: vals.through };
    $('[data-field="db"] .f-label').textContent = inp.sides === 3 ? 'Bottom depth (from the wall)' : 'Bottom depth';
    $('[data-field="dt"] .f-label').textContent = inp.sides === 3 ? 'Top depth (from the wall)' : 'Top depth';
    const panelsEl = $('[data-out="panels"]');
    const nestEl = $('[data-out="nest"]');
    const r = build(inp);
    if (r.error) {
      ['corner', 'lean-front', 'lean-side', 'sheets', 'fill'].forEach((k) => out(k, '—'));
      out('msg', r.error);
      panelsEl.innerHTML = ''; nestEl.innerHTML = '';
      return;
    }
    const front = r.all.find((p) => p.key === 'front');
    const side = r.all.find((p) => p.key === 'left');
    const corner = front.edges.find((e) => e.kind !== 'wall');
    out('corner', corner.bevel < 0.05 ? '0° (square)' : deg(corner.bevel));
    out('lean-front', deg(front.lean));
    out('lean-side', deg(side.lean));
    out('msg', vals.joint === 'butt' ? `Butt corners: the ${vals.through === 'sides' ? 'sides run' : 'front' + (inp.sides === 4 ? ' and back run' : ' runs')} past.` : '');
    panelsEl.innerHTML = r.panels.map((p) => panelCard(p, fmt)).join('');

    const qty = Math.max(1, Math.min(50, Math.round(num('qty')) || 1));
    let W; let L;
    if (vals.sheet === 'custom') { W = len('sw'); L = len('sl'); } else { [W, L] = String(vals.sheet).split('x').map(Number); }
    if (!(W > 0 && L > 0)) { out('sheets', '—'); out('fill', '—'); nestEl.innerHTML = ''; return; }
    if (W > L) [W, L] = [L, W];
    const kerf = vals.kerf === '' ? 0 : len('kerf');
    const margin = vals.margin === '' ? 0 : len('margin');
    const n = nest(r.all.map((p, k) => ({ id: k, label: p.key, poly: p.hull, qty })), { W, L }, Math.max(0, kerf || 0), Math.max(0, margin || 0), vals.grain !== '0');
    if (n.error) { out('sheets', '—'); out('fill', '—'); nestEl.innerHTML = `<p class="note">${esc(n.error)}</p>`; return; }
    out('sheets', String(n.sheets.length));
    out('fill', Math.round(n.fill * 100) + '%');
    nestEl.innerHTML = n.sheets.map((_, k) => nestSvg(n, k, n.sheets.length)).join('');
  }

  const api = { build, nest, hull, area, render };
  if (typeof module !== 'undefined') module.exports = api;
  if (typeof window !== 'undefined') window.Hood = api;
})();
