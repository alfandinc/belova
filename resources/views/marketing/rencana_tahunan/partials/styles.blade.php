/* rows shown (toolbar) */
.rt-rows { margin-left: auto; }
.rt-rows .btn i { font-size: 9px; margin-left: 6px; }
.rt-att .btn-link { color: var(--wf-accent); }
.rt-rows-menu { min-width: 230px; padding: 8px 14px; }
.rt-rows-menu .custom-control { padding-top: 5px; padding-bottom: 5px; }
.rt-rows-menu .custom-control-label { display: block; cursor: pointer; font-weight: 500; font-size: 13px; text-transform: none; letter-spacing: 0; color: var(--wf-text); }
.rt-rows-menu .custom-control-label i { width: 20px; color: var(--wf-muted); font-size: 12px; }

/* timeline: name of the row on the left, its items on the right */
.rt-scroll { position: relative; overflow-x: auto; border: 1px solid var(--wf-border); border-radius: 4px; background: var(--wf-surface-solid); }
.rt-grid { min-width: 1000px; }
.rt-row { display: flex; border-bottom: 1px solid var(--wf-border); }
.rt-row:last-child { border-bottom: 0; }
.rt-label { flex: 0 0 180px; display: flex; align-items: baseline; gap: 8px; padding: 10px 14px; border-right: 1px solid var(--wf-border); position: sticky; left: 0; z-index: 4; background: var(--wf-surface-solid);
    font-size: 13px; line-height: 20px; color: var(--wf-text); }
.rt-label i { flex: 0 0 16px; text-align: center; font-size: 12px; color: var(--wf-muted); }
.rt-label-name { flex: 1 1 auto; min-width: 0; font-weight: 600; }
.rt-label-n { color: var(--wf-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
.rt-track { position: relative; flex: 1 1 auto; min-width: 0; }
.rt-pick { cursor: pointer; }

/* what the colours mean + how it works */
.rt-legend { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 18px; padding: 10px 2px 0; font-size: 12.5px; color: var(--wf-muted); }
.rt-legend > span { display: inline-flex; align-items: center; gap: 7px; }
.rt-legend > span i { width: 14px; height: 10px; border-radius: 2px; }
.rt-legend > span i.is-draft { border: 1px dashed var(--wf-muted); }
.rt-help { margin-left: auto; }
.rt-help summary { cursor: pointer; color: var(--wf-accent); }
.rt-help[open] { flex: 1 0 100%; margin-left: 0; }
.rt-help ul { margin: 8px 0 0; padding-left: 18px; line-height: 1.7; }

/* perlu perhatian */
.rt-att { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 12px; margin-top: 24px; align-items: start; }
.rt-att-card { border: 1px solid var(--wf-border); border-radius: 4px; padding: 12px 16px; background: var(--wf-surface); }
.rt-att-title { display: flex; justify-content: space-between; font-size: 14px; font-weight: 700; margin-bottom: 6px; color: var(--wf-text); }
.rt-att-title span { font-weight: 500; color: var(--wf-muted); }
.rt-att-row { display: flex; align-items: baseline; gap: 12px; padding: 7px 0; cursor: pointer; border: 0; border-top: 1px solid var(--wf-border); background: none; width: 100%; text-align: left; color: var(--wf-text); font-size: 13px; }
.rt-att-row[hidden] { display: none; }
.rt-att-row:hover .rt-att-name { color: var(--wf-accent); text-decoration: underline; }
.rt-att-name { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rt-att-when { flex: 0 0 auto; font-size: 12px; color: var(--wf-muted); font-variant-numeric: tabular-nums; }
.rt-att-more { font-size: 12.5px; margin-top: 4px; }
.rt-att-months { display: flex; flex-wrap: wrap; gap: 6px; padding-top: 6px; }

.rt-blogo { width: 16px; height: 16px; object-fit: contain; border-radius: 3px; background: #fff; padding: 1px; flex: 0 0 auto; vertical-align: -3px; }
.rt-bar:not(.rt-out):not(.rt-out-left) .rt-lbl > .rt-blogo { margin-right: 5px; }
/* day menu */
.rt-menu { position: absolute; z-index: 1060; width: 250px; background: var(--wf-surface-solid); border: 1px solid var(--wf-border); border-radius: 4px;
    box-shadow: 0 8px 24px rgba(0,0,0,.16); padding: 6px; }
.rt-menu-head { font-weight: 700; font-size: .88rem; padding: 6px 8px; color: var(--wf-text); }
.rt-menu-sub { font-size: .72rem; color: var(--wf-muted); padding: 4px 8px 2px; }
.rt-menu-sep { height: 1px; background: var(--wf-border); margin: 4px 2px; }
.rt-menu-btn { display: flex; align-items: center; gap: 8px; width: 100%; border: 0; background: none; text-align: left; padding: 6px 8px; border-radius: 4px;
    font-size: .85rem; font-weight: 500; color: var(--wf-text); min-width: 0; }
.rt-menu-btn:hover, .rt-menu-btn:focus { background: var(--wf-surface-2); color: var(--wf-text); text-decoration: none; outline: none; }
.rt-menu-btn i { width: 24px; height: 24px; flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; font-size: .75rem; }
.rt-menu-sw { width: 10px; height: 18px; border-radius: 3px; flex: 0 0 auto; margin: 0 7px; }
/* months / days */
.rt-head .rt-track { height: 46px; }
.rt-head.is-year .rt-track { height: 38px; }
.rt-tick { position: absolute; top: 0; bottom: 0; border: 0; border-left: 1px solid var(--wf-border); padding: 0 8px; box-sizing: border-box; overflow: hidden; background: transparent; color: var(--wf-text); text-align: left; cursor: zoom-in; }
.rt-tick b { font-size: 13px; font-weight: 600; }
.rt-tick small { font-size: 11px; color: var(--wf-muted); margin-left: 6px; }
.rt-tick:hover b { color: var(--wf-accent); }
.rt-tick.is-day { padding: 5px 0; text-align: center; cursor: pointer; }
.rt-tick.is-day b { display: inline-block; line-height: 18px; padding: 0 5px; border-radius: 4px; }
.rt-tick.is-day small { display: block; margin: 0; }
.rt-tick.is-red b, .rt-tick.is-red small { color: var(--wf-danger); }
.rt-tick.is-today b { color: var(--wf-accent); }
.rt-tick.is-day.is-today b { background: var(--wf-accent); color: var(--wf-surface-solid); }
.rt-tick.is-weekend, .rt-bg.is-weekend { background: var(--wf-surface-2); }
.rt-bg { position: absolute; top: 0; bottom: 0; border-left: 1px solid var(--wf-border); opacity: .55; }
.rt-tick.q-start, .rt-bg.q-start { border-left-color: rgba(100,116,139,.28); opacity: 1; }
.rt-tick:first-child, .rt-bg:first-child { border-left: 0; }
.rt-today { position: absolute; top: 0; bottom: 0; width: 2px; margin-left: -1px; background: var(--wf-accent); opacity: .55; z-index: 2; pointer-events: none; }
.rt-today-dot { position: absolute; bottom: -4px; width: 8px; height: 8px; margin-left: -4px; border-radius: 50%; background: var(--wf-accent); z-index: 5; }
.rt-season { position: absolute; top: 0; bottom: 0; z-index: 0; pointer-events: none; border-left: 1px solid; border-right: 1px solid; }
.rt-empty-lane { position: absolute; left: 10px; top: 10px; font-size: 12.5px; line-height: 20px; color: var(--wf-muted); pointer-events: none; }

.rt-item { position: absolute; height: 22px; display: flex; align-items: center; gap: 6px; padding: 0; margin: 0; border: 0; background: none;
    font-size: 12.5px; font-weight: 500; line-height: 1; color: var(--wf-text); white-space: nowrap; cursor: pointer; z-index: 3; box-sizing: border-box; }
.rt-item:focus { outline: none; }
.rt-item:focus-visible { box-shadow: 0 0 0 3px rgba(23,97,253,.35); }
.rt-item:hover { filter: brightness(.95); }
:root.theme-dark .rt-item:hover { filter: brightness(1.2); }
.rt-lbl { display: inline-flex; align-items: center; gap: 5px; }
/* every item is a soft box in its unit's colour, with a solid edge where it starts; dashed = not approved yet */
.rt-bar { --t: var(--cl); border-radius: 3px; padding: 0 8px 0 9px; background: linear-gradient(90deg, var(--c) 3px, transparent 3px), linear-gradient(var(--t), var(--t)), var(--wf-surface-solid); }
:root.theme-dark .rt-bar { --t: var(--cd); }
.rt-bar .rt-lbl { overflow: hidden; text-overflow: ellipsis; min-width: 0; display: block; }
.rt-bar.rt-out, .rt-bar.rt-out-left { padding: 0; }
.rt-bar.rt-out .rt-lbl { position: absolute; left: calc(100% + 6px); overflow: visible; display: inline-flex; }
.rt-bar.rt-out-left .rt-lbl { position: absolute; right: calc(100% + 6px); overflow: visible; display: inline-flex; }
/* goes on outside this period: square end, no starting edge */
.rt-bar.cut-l { border-top-left-radius: 0; border-bottom-left-radius: 0; background: linear-gradient(var(--t), var(--t)), var(--wf-surface-solid); }
.rt-bar.cut-r { border-top-right-radius: 0; border-bottom-right-radius: 0; }
.rt-bar.rt-sq { height: 14px; margin-top: 4px; border-radius: 2px; background: var(--c); opacity: .6; }
.rt-bar.rt-sq:hover { opacity: 1; }
/* a name beside its bar hides the month line behind it */
.is-year .rt-bar:is(.rt-out, .rt-out-left) .rt-lbl { background: var(--wf-surface-solid); }
.rt-track:has(.rt-season) .rt-bar .rt-lbl { background: none; }
.rt-tag { margin-left: 7px; font-size: 11.5px; font-weight: 400; color: var(--wf-muted); }
:root.theme-dark .rt-bar:not(.rt-out):not(.rt-out-left) .rt-tag { color: #c3cad5; }
.rt-code { font-size: 10px; font-weight: 700; padding: 1px 4px; border-radius: 3px; background: rgba(0,0,0,.08); }
.rt-bar.rt-tentative { background: var(--wf-surface-solid); border: 1px dashed var(--c); }
:root.theme-dark .rt-code { background: rgba(255,255,255,.14); }
.rt-kcell { position: absolute; top: 6px; bottom: 6px; margin: 0 2px; padding: 0; border: 1px solid transparent; border-radius: 4px; background: transparent; display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 600; color: var(--wf-text); cursor: pointer; z-index: 3; }
.rt-kcell:hover, .rt-kcell:focus-visible { border-color: var(--wf-accent); outline: none; }
/* konten list modal */
.rt-ksum { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 8px; margin-bottom: 14px; }
.rt-ksum div { border: 1px solid var(--wf-border); border-radius: 4px; padding: 8px 10px; }
.rt-ksum b { display: block; font-size: 1.15rem; }
.rt-ksum small { color: var(--wf-muted); font-size: .74rem; }
.rt-ktable { width: 100%; font-size: .84rem; }
.rt-ktable th { font-size: .72rem; color: var(--wf-muted); font-weight: 700; padding: 6px; border-bottom: 1px solid var(--wf-border); white-space: nowrap; position: sticky; top: 0; background: var(--wf-surface-solid); cursor: pointer; }
.rt-ktable td { padding: 6px; border-bottom: 1px solid var(--wf-border); vertical-align: middle; }
.rt-ktable .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.rt-ktable .rt-kt-title { font-weight: 600; }
.rt-kwrap { max-height: 60vh; overflow: auto; }
.rt-plat { font-size: 1rem; margin-left: 5px; vertical-align: -2px; }


/* modal */
.rt-kat-pick { display: flex; flex-wrap: wrap; gap: 8px; }
.rt-kat { margin: 0; cursor: pointer; }
.rt-kat input { position: absolute; opacity: 0; pointer-events: none; }
.rt-kat span { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 4px; border: 1px solid transparent;
    background: var(--kt); color: var(--wf-text); font-weight: 600; font-size: .85rem; }
.rt-kat:hover span { border-color: var(--k); }
.rt-kat input:checked + span { background: var(--k); border-color: var(--k); color: #fff; }
.rt-kat input:focus-visible + span { box-shadow: 0 0 0 3px rgba(23,97,253,.25); }
.rt-desc { white-space: pre-wrap; word-break: break-word; }
@media (max-width: 767.98px) {
    .rt-rows { margin-left: 0; }
    .rt-label { flex-basis: 116px; padding: 10px; }
    .rt-label i { display: none; }
    .rt-help { margin-left: 0; }
}
