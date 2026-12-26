{{-- Column + card of Content Plan and Request Desain (inside a <style>): one source, so both pages stay the same --}}
:root { --cp-col: #f1f4f9; }
:root.theme-dark { --cp-col: #262a3f; } /* solid: cards slide under the day header */
.cp-day { min-width: 0; display: flex; flex-direction: column; border: 1px solid var(--wf-border); border-radius: 4px; background: var(--cp-col); scroll-snap-align: start; }
.cp-day-head { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: 8px; min-height: 48px; padding: 6px 8px 4px 14px; border-radius: 4px 4px 0 0; background: var(--cp-col); }
.cp-day-date { min-width: 0; font-size: .95rem; color: var(--wf-text); white-space: nowrap; }
.cp-day-date strong { margin-right: 3px; }
.cp-day-date span { color: var(--wf-muted); }
.cp-day.is-today .cp-day-date strong { color: var(--wf-accent); }
.cp-day-stat { margin-left: auto; font-size: .8rem; color: var(--wf-muted); font-variant-numeric: tabular-nums; }
.cp-day-list { flex: 1 1 auto; min-height: 90px; padding: 0 8px 10px; }
.cp-day-empty { padding: 18px 0; text-align: center; font-size: .82rem; color: var(--wf-muted); }

/* ---------- card: header in the klinik colour (logo · time · status), picture + title, PIC + platforms.
   No buttons: a click opens the content with its next step. Red text = something is wrong. ---------- */
.cp-item, .cp-rt-line { background: var(--wf-surface-solid); color: var(--wf-text); cursor: pointer; border: 1px solid var(--wf-border); border-radius: 4px; transition: border-color .15s ease; }
.cp-item { margin-bottom: 8px; overflow: hidden; }
.cp-item:hover, .cp-rt-line:hover { border-color: var(--wf-accent); }
.cp-item:focus, .cp-rt-line:focus { outline: none; }
.cp-item:focus-visible, .cp-rt-line:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 1px; }
.cp-item-top { display: flex; align-items: center; gap: 8px; padding: 7px 10px 7px 12px; background: color-mix(in srgb, var(--brand, #6b7280) 11%, var(--wf-surface-solid)); }
:root.theme-dark .cp-item-top { background: color-mix(in srgb, var(--brand, #6b7280) 26%, var(--wf-surface-solid)); }
.cp-item-time { font-weight: 700; font-size: .9rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
.cp-item-top .wf-pill { margin-left: auto; padding: 1px 8px; border-radius: 4px; font-size: .74rem; font-weight: 400; }
.cp-item-top .wf-pill i { font-size: .62rem; }
.cp-item-body { padding: 10px 12px 11px; }
.cp-item-main { display: flex; gap: 11px; }
.cp-item-text { flex: 1 1 auto; min-width: 0; }
.cp-item-title { font-weight: 700; font-size: .93rem; line-height: 1.38; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.cp-item-meta { margin-top: 2px; font-size: .8rem; color: var(--wf-muted); }
.cp-item-note { margin-top: 2px; font-size: .8rem; line-height: 1.4; color: var(--wf-muted); }
.cp-item-note.is-alert { color: var(--wf-danger); font-weight: 700; }
.cp-thumb { flex: 0 0 auto; width: 64px; height: 64px; border-radius: 4px; overflow: hidden; display: block; background: var(--wf-surface-2); }
.cp-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.cp-item-foot { display: flex; align-items: center; gap: 10px; min-height: 24px; margin-top: 10px; font-size: .8rem; color: var(--wf-muted); }
.cp-item-foot .pic { flex: 1 1 auto; min-width: 0; display: flex; align-items: center; gap: 7px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cp-item-foot .pic i { flex: 0 0 auto; font-size: .8rem; color: var(--wf-muted); }
.cp-item-foot .views { flex: 0 0 auto; }
.cp-item .cp-logo, .cp-rt-line .cp-logo { box-shadow: 0 0 0 1px var(--wf-border); }
.cp-item.is-cancelled { opacity: .6; }

/* clinic logos (brand) in the card's top row and in idea cards / brand pickers */
.cp-logos { display: inline-flex; align-items: center; }
.cp-logos .cp-logo + .cp-logo { margin-left: -6px; }
.cp-logo {
    width: 22px; height: 22px; border-radius: 50%; flex: 0 0 auto; overflow: hidden; background: #fff;
    display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 0 0 2px var(--wf-surface-solid), 0 0 0 3px var(--wf-border);
}
.cp-logo img { width: 100%; height: 100%; object-fit: contain; }
.cp-logo.has-bg img { padding: 3px; }
.cp-logo.is-text { color: #fff; font-size: .55rem; font-weight: 700; }
