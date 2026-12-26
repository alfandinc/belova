/**
 * Reads the figures of a TikTok LIVE report picture in the browser (Tesseract, free; the picture is not sent anywhere).
 * 1. read the whole picture to find the column names, 2. cut out the figure next to or below each name, keep only its own
 * white (or black) ink, 3. read it several times: a figure counts only when the readings agree, otherwise it stays empty.
 */
window.LiveOcr = (function () {
    var worker = null, antre = Promise.resolve(), base = '', CARA = [[48, 10, '7'], [36, 8, '7'], [48, 12, '8'], [60, 16, '13'], [42, 14, '7'], [30, 8, '8'], [54, 8, '13']]; // per reading: height and spacing of the digits, Tesseract page mode

    function engine() {
        if (!worker) {
            worker = Tesseract.createWorker('eng', 1, { workerPath: base + '/worker.min.js', corePath: base, langPath: base, workerBlobURL: false });
            worker.catch(function () { worker = null; }); // a failed download can be tried again
        }
        return worker;
    }
    function canvas(w, h) { var c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
    function lumOf(d, i) { return 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]; }

    /** Black text on white: every pixel against the mean around it, so a coloured background does not matter. */
    function flatten(src, terang) {
        var w = src.width, h = src.height, im = src.getContext('2d').getImageData(0, 0, w, h), d = im.data, L = new Float32Array(w * h), S = new Float64Array((w + 1) * (h + 1)), r = Math.round(w / 60), x, y, i;
        for (i = 0; i < w * h; i++) L[i] = lumOf(d, i * 4);
        for (y = 0; y < h; y++) { var row = 0; for (x = 0; x < w; x++) { row += L[y * w + x]; S[(y + 1) * (w + 1) + x + 1] = S[y * (w + 1) + x + 1] + row; } }
        for (y = 0; y < h; y++) for (x = 0; x < w; x++) {
            var x0 = Math.max(0, x - r), x1 = Math.min(w, x + r + 1), y0 = Math.max(0, y - r), y1 = Math.min(h, y + r + 1);
            var mean = (S[y1 * (w + 1) + x1] - S[y0 * (w + 1) + x1] - S[y1 * (w + 1) + x0] + S[y0 * (w + 1) + x0]) / ((x1 - x0) * (y1 - y0));
            i = y * w + x;
            d[i * 4] = d[i * 4 + 1] = d[i * 4 + 2] = Math.max(0, Math.min(255, 255 - Math.max(0, (terang ? L[i] - mean : mean - L[i])) * 2.4));
        }
        var c = canvas(w, h); c.getContext('2d').putImageData(im, 0, 0); return c;
    }

    function tengah(a) { a = a.slice().sort(function (x, y) { return x - y; }); return a[a.length >> 1]; }

    // ---------- names
    function huruf(s) { return String(s).toLowerCase().replace(/[^a-z0-9>]/g, ''); }
    function mirip(a, b) { // 1 = the same, 0 = nothing alike (Levenshtein)
        var p = [], i, j; for (j = 0; j <= b.length; j++) p[j] = j;
        for (i = 1; i <= a.length; i++) { var last = p[0]; p[0] = i; for (j = 1; j <= b.length; j++) { var t = p[j]; p[j] = Math.min(p[j] + 1, p[j - 1] + 1, last + (a[i - 1] === b[j - 1] ? 0 : 1)); last = t; } }
        return 1 - p[b.length] / Math.max(a.length, b.length, 1);
    }
    function findNames(words, names, batas) {
        var ws = words.filter(function (w) { return huruf(w.text); }).map(function (w) { var b = w.bbox; return { t: huruf(w.text), raw: w.text, x0: b.x0, x1: b.x1, y0: b.y0, y1: b.y1, cy: (b.y0 + b.y1) / 2, h: b.y1 - b.y0 }; });
        var rows = []; // words on one line, left to right
        ws.sort(function (a, b) { return a.cy - b.cy; }).forEach(function (w) {
            var r = rows.filter(function (r) { return Math.abs(r.cy - w.cy) < Math.max(r.h, w.h) * 0.6; }).pop();
            if (r) r.ws.push(w); else rows.push({ cy: w.cy, h: w.h, ws: [w] });
        });
        rows.forEach(function (r) { r.ws.sort(function (a, b) { return a.x0 - b.x0; }); });
        var hits = [];
        names.forEach(function (n) {
            var want = huruf(n.label);
            rows.forEach(function (r) {
                for (var i = 0; i < r.ws.length; i++) for (var j = i, s = ''; j < r.ws.length && s.length < want.length + 4; j++) {
                    if (j > i && r.ws[j].x0 - r.ws[j - 1].x1 > 1.5 * r.h) break; // the next column
                    s += r.ws[j].t;
                    var m = mirip(s, want);
                    if (m >= (batas || 0.78)) hits.push({ key: n.key, m: m, len: want.length, ws: r.ws.slice(i, j + 1), prev: r.ws[i - 1], next: r.ws[j + 1] });
                }
            });
        });
        hits.sort(function (a, b) { return b.m * 100 + b.len - (a.m * 100 + a.len); }); // "Impresi per jam" goes before "Impresi"
        var used = [], out = {};
        hits.forEach(function (k) {
            if (out[k.key] || k.ws.some(function (w) { return used.indexOf(w) >= 0; })) return;
            var a = k.ws[0], z = k.ws[k.ws.length - 1], h = Math.max.apply(null, k.ws.map(function (w) { return w.h; }));
            var teks = function (w) { return w && ((/[a-z]{2,}/.test(w.t) && !/^r?p?$/.test(w.t)) || /[>»]/.test(w.raw)); };
            if ((teks(k.next) && k.next.x0 - z.x1 < h * 0.9) || (teks(k.prev) && /[a-z]{3,}/.test(k.prev.t) && a.x0 - k.prev.x1 < h * 0.9)) return; // only a part of a longer name
            k.ws.forEach(function (w) { used.push(w); });
            var got = k.ws.reduce(function (n, w) { return n + w.t.length; }, 0), y0 = tengah(k.ws.map(function (w) { return w.y0; })), y1 = tengah(k.ws.map(function (w) { return w.y1; }));
            out[k.key] = { x0: a.x0, x1: z.x1, y0: y0, y1: y1, kiri: Math.max(0, k.len - got) * (z.x1 - a.x0) / got }; // kiri: how far the unread first letters may reach
        });
        return out;
    }

    // ---------- figures
    /** Ink of the figure in a box: near the strongest contrast and without colour (the red / green change figures are left out). */
    function ink(ctx, box, terang, batas, kuat) {
        var x0 = Math.max(0, Math.round(box.x0)), y0 = Math.max(0, Math.round(box.y0)), w = Math.min(ctx.canvas.width, Math.round(box.x1)) - x0, h = Math.min(ctx.canvas.height, Math.round(box.y1)) - y0;
        if (w < 4 || h < 4) return null;
        var d = ctx.getImageData(x0, y0, w, h).data, L = new Float32Array(w * h), s = [], i;
        for (i = 0; i < w * h; i++) { L[i] = lumOf(d, i * 4); s.push(L[i]); }
        s.sort(function (a, b) { return a - b; });
        var tepi = []; for (i = 0; !kuat && i < w * h; i++) if (i < w * 2 || i >= w * (h - 2) || i % w < 2 || i % w >= w - 2) tepi.push(L[i]);
        var bg = kuat ? s[s.length >> 1] : tengah(tepi), puncak = terang ? s[s.length - 1] - bg : bg - s[0], m = new Uint8Array(w * h);
        if (puncak < 70 || (kuat && (terang ? s[s.length - 1] < 215 : s[0] > 85))) return null;
        for (i = 0; i < w * h; i++) {
            var mx = Math.max(d[i * 4], d[i * 4 + 1], d[i * 4 + 2]), mn = Math.min(d[i * 4], d[i * 4 + 1], d[i * 4 + 2]);
            m[i] = (terang ? L[i] - bg : bg - L[i]) > puncak * batas && (terang ? mx - mn < mx * 0.35 : mx - mn < 70) ? 1 : 0;
        }
        return { m: m, w: w, h: h, x0: x0, y0: y0 };
    }
    /** First line of ink in the mask, cut into groups with a wide gap between them. */
    function groups(k, minH, y0Bebas) {
        var rows = [], x, y; for (y = 0; y < k.h; y++) { var n = 0; for (x = 0; x < k.w; x++) n += k.m[y * k.w + x]; rows.push(n); }
        var a = -1, out = [];
        for (y = 0; y <= k.h; y++) {
            if (y < k.h && rows[y] > 0) { if (a < 0) a = y; continue; }
            if (a >= 0 && y === k.h && y0Bebas) return [];
            if (a >= 0 && y - a >= minH) {
                var h = y - a, c0 = -1, last = -1;
                for (x = 0; x <= k.w; x++) {
                    var on = 0; if (x < k.w) for (var q = a; q < y; q++) if (k.m[q * k.w + x]) { on = 1; break; }
                    if (on) { if (c0 < 0) c0 = x; last = x; } else if (c0 >= 0 && (x - last > h * 0.7 || x === k.w)) { out.push({ x0: c0, x1: last + 1, y0: a, y1: y }); c0 = -1; }
                }
                return out;
            }
            a = -1;
        }
        return out;
    }
    function place(ctx, L, terang) { // where the figure of this name is: beside it (the pills) or below it
        var h = L.y1 - L.y0, w = L.x1 - L.x0;
        var k = ink(ctx, { x0: L.x1 + h * 0.15, x1: L.x1 + h * 14, y0: L.y0 - h * 0.6, y1: L.y1 + h * 0.6 }, terang, 0.6, true), g = k ? groups(k, h * 0.9)[0] : null;
        if (g && g.x0 < h * 2) return { x0: k.x0 + g.x0, x1: k.x0 + g.x1, y0: k.y0 + g.y0, y1: k.y0 + g.y1 };
        k = ink(ctx, { x0: L.x0 - Math.max(w, h * 8), x1: L.x1 + Math.max(w, h * 8), y0: L.y1 + h * 0.12, y1: L.y1 + h * 9 }, terang, 0.6, true);
        if (!k) return null;
        var cx = (L.x0 + L.x1) / 2, best = null;
        var gs = groups(k, h * 0.7, true);
        gs.forEach(function (g, n) {
            var gx0 = k.x0 + g.x0, gx1 = k.x0 + g.x1;
            if (g.y0 > h * 1.9 || [gs[n - 1], gs[n + 1]].some(function (o) { return o && Math.max(o.x0 - g.x1, g.x0 - o.x1) < (g.y1 - g.y0) * 1.3; })) return;
            if ((gx0 > L.x0 - L.kiri - h * 0.9 && gx0 < L.x0 + h * 0.9) || Math.abs((gx0 + gx1) / 2 - cx) < h * 2.5) best = best || { x0: gx0, x1: gx1, y0: k.y0 + g.y0, y1: k.y0 + g.y1 };
        });
        return best;
    }
    /** The figure cut into its signs, left to right: digits, separators, the "%" (its three parts are one sign). */
    function signs(ctx, b, terang, type) {
        var H = b.y1 - b.y0, k = ink(ctx, { x0: b.x0 - 4, x1: b.x1 + 4, y0: b.y0 - 4, y1: b.y1 + H * 0.3 }, terang, 0.5);
        if (!k) return null;
        var seen = new Uint8Array(k.m.length), parts = [], p, q;
        for (p = 0; p < k.m.length; p++) {
            if (!k.m[p] || seen[p]) continue;
            var st = [p], c = { x0: k.w, x1: 0, y0: k.h, y1: 0, n: 0 }; seen[p] = 1;
            while (st.length) {
                q = st.pop(); var x = q % k.w, y = (q - x) / k.w; c.n++;
                c.x0 = Math.min(c.x0, x); c.x1 = Math.max(c.x1, x + 1); c.y0 = Math.min(c.y0, y); c.y1 = Math.max(c.y1, y + 1);
                for (var dy = -1; dy <= 1; dy++) for (var dx = -1; dx <= 1; dx++) { var X = x + dx, Y = y + dy, z = Y * k.w + X; if (X >= 0 && X < k.w && Y >= 0 && Y < k.h && k.m[z] && !seen[z]) { seen[z] = 1; st.push(z); } }
            }
            if (c.n > H * H * 0.004 && c.y0 < H + 4) parts.push(c);
        }
        parts.sort(function (a, b) { return a.x0 - b.x0; });
        var out = [];
        parts.forEach(function (c) {
            var l = out[out.length - 1];
            if (l && Math.min(l.x1, c.x1) - c.x0 > Math.min(l.x1 - l.x0, c.x1 - c.x0) * 0.55) { l.x1 = Math.max(l.x1, c.x1); l.y0 = Math.min(l.y0, c.y0); l.y1 = Math.max(l.y1, c.y1); l.bagian++; }
            else out.push({ x0: c.x0, x1: c.x1, y0: c.y0, y1: c.y1, bagian: 1 });
        });
        for (var n = 0; n < out.length; n++) { // two signs that touch: cut where the ink is thinnest
            var g = out[n], gw = g.x1 - g.x0, gh = g.y1 - g.y0, at = 0, min = 1e9;
            if (g.bagian > 2 || gw <= gh * 1.28 || gh < H * (type === 'detik' ? 0.7 : 0.35)) continue;
            for (var cx = Math.round(g.x0 + Math.min(gw * 0.3, gh * 0.35)); cx <= g.x1 - Math.min(gw * 0.3, gh * 0.35); cx++) {
                var isi = 0; for (var cy = g.y0; cy < g.y1; cy++) isi += k.m[cy * k.w + cx];
                if (isi < min) { min = isi; at = cx; }
            }
            var kotak = function (a, b) { var r = { x0: a, x1: b, y0: g.y1, y1: g.y0, bagian: 1 }; for (var y = g.y0; y < g.y1; y++) for (var x = a; x < b; x++) if (k.m[y * k.w + x]) { r.y0 = Math.min(r.y0, y); r.y1 = Math.max(r.y1, y + 1); } return r; };
            var ka = kotak(g.x0, at), kb = kotak(at, g.x1); ka.utuh = kb.utuh = { w: gw, h: gh }; out.splice(n, 1, ka, kb); n--;
        }
        out.forEach(function (g) { g.w = g.x1 - g.x0; g.h = g.y1 - g.y0; g.x0 += k.x0; g.x1 += k.x0; g.y0 += k.y0; g.y1 += k.y0; });
        return out;
    }
    /** What each sign is, by its size and place: '9' digit, ',' separator, 's' / 'm' unit of time. Null: not a figure of this type. */
    function pola(g, type) {
        if (!g || !g.length) return null;
        var H = Math.max.apply(null, g.map(function (x) { return x.h; })), base = Math.max.apply(null, g.map(function (x) { return x.y1; })), a = g.slice(), t = '';
        if (type === 'persen') {
            // the "%" must be there; its circles and stroke can be one sign or up to three
            var z = a.pop(), l = a[a.length - 1], persen = z.w >= z.h * 0.85 && z.w <= z.h * 1.35 && z.h > H * 0.42;
            if (l && z.h < H * 0.5 && z.h <= l.h * 0.8 && z.y1 > l.y1 - l.h * 0.2 && z.y0 > l.y0 + l.h * 0.3) { z = a.pop(); persen = z.w >= z.h * 0.7; l = a[a.length - 1]; } // lower circle, then the stroke
            if (l && l.h <= z.h * 0.8 && l.y0 < z.y0 + z.h * 0.2 && l.y1 < z.y1 - z.h * 0.3) { a.pop(); persen = true; } // upper circle
            if (!persen && l && z.utuh && z.utuh === l.utuh && Math.abs(z.h - l.h) < z.h * 0.12 && z.utuh.w < z.utuh.h * 1.6) { a.pop(); persen = true; } // a wide "%" that was cut in two
            if (!persen || !a.length) return null;
        }
        a.forEach(function (x) {
            if (x.bagian > 1) t += '?';
            else if (type === 'detik' && x.h < H * 0.66) t += x.h < H * 0.3 ? '?' : x.w > x.h * 1.15 ? 'm' : 's';
            else if (x.h < H * 0.42) t += x.y1 > base - H * 0.35 && x.w < H * 0.4 ? ',' : '?';
            else if (x.w > x.h) t += '?'; // two digits that touch
            else t += x.h > H * 0.9 ? '9' : x.h > H * 0.5 ? 'd' : '?'; // d: smaller, only behind the decimal sign
        });
        var ok = { persen: /^(9{1,3}(,999)*|9+)(,(9{1,2}|d{1,2}))?$/, detik: /^(9{1,2}m)?(9{1,2}s)?$/ }[type] || /^(9{1,3}(,999)+|9+)$/;
        return t && ok.test(t) ? { teks: t.replace(/d/g, '9'), digit: a.filter(function (x, i) { return /[9d]/.test(t[i]); }) } : null;
    }
    /** The digits alone, all as high as each other and evenly spaced: what Tesseract reads best. */
    function deret(ctx, g, terang, tinggi, jarak) {
        var lebar = g.reduce(function (n, x) { return n + (x.x1 - x.x0) * tinggi / (x.y1 - x.y0) + jarak; }, 60), c = canvas(Math.ceil(lebar), tinggi + 50), t = c.getContext('2d'), at = 30;
        t.fillStyle = '#fff'; t.fillRect(0, 0, c.width, c.height); t.imageSmoothingQuality = 'high';
        g.forEach(function (x) {
            var w = x.x1 - x.x0 + 2, h = x.y1 - x.y0 + 2, im = ctx.getImageData(x.x0 - 1, x.y0 - 1, w, h), d = im.data, L = [], i;
            for (i = 0; i < w * h; i++) L.push(lumOf(d, i * 4));
            var s = L.slice().sort(function (a, b) { return a - b; }), lo = s[Math.floor(s.length * 0.04)], hi = s[Math.floor(s.length * 0.96)];
            for (i = 0; i < w * h; i++) { var v = Math.max(0, Math.min(1, ((L[i] - lo) / (hi - lo || 1) - 0.2) / 0.6)); d[i * 4] = d[i * 4 + 1] = d[i * 4 + 2] = Math.round(255 * (terang ? 1 - v : v)); d[i * 4 + 3] = 255; }
            var a = canvas(w, h); a.getContext('2d').putImageData(im, 0, 0);
            var f = tinggi / (h - 2); t.drawImage(a, at, 25 - f, w * f, h * f); at += (w - 2) * f + jarak;
        });
        return c;
    }
    /** The text the form accepts: the digits read, put back in the pattern. */
    function susun(teks, digit, type) {
        var n = 0, s = teks.replace(/9/g, function () { return digit[n++]; });
        if (type === 'detik') { var m = s.match(/^(?:(\d+)m)?(?:(\d+)s)?$/); return String((m[1] || 0) * 60 + Number(m[2] || 0)); }
        if (type !== 'persen') return String(Number(s.replace(/,/g, '')));
        var d = s.match(/^(.*?)(?:,(\d{1,2}))?$/);
        return String(Number(d[1].replace(/,/g, ''))) + (d[2] && Number(d[2]) ? ',' + d[2].replace(/0$/, '') : '');
    }

    /** The names stand in columns and rows: read every empty crossing again, enlarged. */
    async function sel(w, c, terang, names, kurang) {
        var ada = Object.keys(names).map(function (k) { return names[k]; }), h = tengah(ada.map(function (b) { return b.y1 - b.y0; })), X = [], Y = [];
        if (!kurang.length || ada.length < 4) return;
        ada.forEach(function (b) { if (!X.some(function (x) { return Math.abs(x - b.x0) < h; })) X.push(b.x0); if (!Y.some(function (y) { return Math.abs(y - b.y0) < h; })) Y.push(b.y0); });
        X.sort(function (a, b) { return a - b; });
        await w.setParameters({ tessedit_pageseg_mode: '7' });
        for (var i = 0; i < X.length; i++) for (var j = 0; j < Y.length; j++) {
            var x0 = Math.max(0, X[i] - h * 0.6), x1 = Math.min(c.width, (X[i + 1] || X[i] + h * 20) - h * 0.6), y0 = Math.max(0, Y[j] - h * 0.35), f = 34 / h;
            if (x1 - x0 < h * 4 || ada.some(function (b) { return b.x0 < x1 && x0 < b.x1 && Math.abs(b.y0 - Y[j]) < h; })) continue;
            var p = canvas(Math.round((x1 - x0) * f), Math.round(h * 1.6 * f)), t = p.getContext('2d'); t.imageSmoothingQuality = 'high'; t.drawImage(c, x0, y0, x1 - x0, h * 1.6, 0, 0, p.width, p.height);
            var r = findNames((await w.recognize(flatten(p, terang))).data.words, kurang.filter(function (k) { return !names[k.key]; }), 0.65);
            Object.keys(r).forEach(function (k) { var b = r[k]; names[k] = { x0: x0 + b.x0 / f, x1: x0 + b.x1 / f, y0: y0 + b.y0 / f, y1: y0 + b.y1 / f, kiri: b.kiri / f }; });
        }
    }

    /** kolom: [{key, label, type}]; langkah(0..1) reports progress and stops the reading by returning false.
     *  Gives {nilai: {key: text}, ragu: [keys seen but not read for sure], nama: [names found]}, null when stopped. */
    function read(file, kolom, langkah) {
        var ini = antre.then(function () { return baca(file, kolom, langkah || function () {}); }); // one at a time: they share the reader and its settings
        antre = ini.catch(function () {});
        return ini;
    }
    async function baca(file, kolom, langkah) {
        if (langkah(0) === false) return null;
        var w = await engine(), bmp = await createImageBitmap(file), f = Math.min(3, Math.max(1, 2600 / bmp.width)), c = canvas(Math.round(bmp.width * f), Math.round(bmp.height * f)), ctx = c.getContext('2d', { willReadFrequently: true });
        if (c.width * c.height > 24e6) { f *= Math.sqrt(24e6 / (c.width * c.height)); c.width = Math.round(bmp.width * f); c.height = Math.round(bmp.height * f); }
        ctx.imageSmoothingQuality = 'high'; ctx.drawImage(bmp, 0, 0, c.width, c.height);
        var d = ctx.getImageData(0, 0, c.width, c.height).data, s = 0, n = 0; for (var i = 0; i < d.length; i += 400) { s += lumOf(d, i); n++; }
        var terang = s / n < 140; // light text on a dark report
        await w.setParameters({ tessedit_pageseg_mode: '11', tessedit_char_whitelist: '' });
        var names = findNames((await w.recognize(flatten(c, terang))).data.words, kolom), kurang = function () { return kolom.filter(function (k) { return !names[k.key]; }); };
        if (!Object.keys(names).length) return { nilai: {}, ragu: [], nama: [] };
        if (kurang().length) { // some names are read better from the untouched picture
            var lagi = findNames((await w.recognize(c)).data.words, kolom), pakai = Object.keys(names).map(function (k) { return names[k]; });
            kurang().forEach(function (k) { var b = lagi[k.key]; if (b && !pakai.some(function (u) { return b.x0 < u.x1 && u.x0 < b.x1 && b.y0 < u.y1 && u.y0 < b.y1; })) names[k.key] = b; });
        }
        if (langkah(0.2) === false) return null;
        var wajar = tengah(Object.keys(names).map(function (k) { return names[k].y1 - names[k].y0; }));
        Object.keys(names).forEach(function (k) { var b = names[k], lebih = b.y1 - b.y0 - wajar; if (lebih > wajar * 0.35) { b.y0 += lebih / 2; b.y1 -= lebih / 2; } }); // an icon beside it made the box too high
        await sel(w, c, terang, names, kurang());
        var out = { nilai: {}, ragu: [], nama: Object.keys(names) };
        for (var q = 0; q < kolom.length; q++) {
            var k = kolom[q], L = names[k.key], b = L && place(ctx, L, terang);
            if (langkah(0.3 + 0.7 * q / kolom.length) === false) return null;
            if (!L) continue;
            var g = b && signs(ctx, b, terang, k.type), p = pola(g, k.type), suara = {}, menang = null;
            for (var v = 0; p && v < CARA.length && menang === null; v++) {
                await w.setParameters({ tessedit_pageseg_mode: CARA[v][2], tessedit_char_whitelist: '0123456789KMB' });
                var t = (await w.recognize(deret(ctx, p.digit, terang, CARA[v][0], CARA[v][1]))).data.text.replace(/\s/g, '');
                if (!/^\d+$/.test(t) || t.length !== p.digit.length) continue;
                suara[t] = (suara[t] || 0) + 1;
                if ((suara[t] === 2 && Object.keys(suara).length === 1) || suara[t] === 4) menang = t;
            }
            if (menang === null) out.ragu.push(k.key); else out.nilai[k.key] = susun(p.teks, menang, k.type);
        }
        return out;
    }
    return { base: function (u) { base = u; }, read: read };
})();
