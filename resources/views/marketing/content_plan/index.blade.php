@extends('layouts.marketing.app')

@section('title', 'Content Plan')

@section('navbar')
    @include('layouts.marketing.navbar')
@endsection

@push('styles')
{{-- "Add to Home Screen": opens Content Plan like an app on the team's phones --}}
<link rel="manifest" href="/content-plan.webmanifest">
<meta name="theme-color" content="#7b52ab">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Content Plan">
<link rel="apple-touch-icon" href="/img/pwa/content-plan-192.png">
<link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.css" rel="stylesheet">
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.program.partials.styles')
</style>
@include('marketing.content_analytics.styles')
<style>
/* Same look as Live: header, tabs (.pk-tabs), filter card (.pl-filterbar), figures (.pk-kpis) and cards come from
   workflow_styles + program/partials/styles; below is only what this page adds. */
#cpMainTabs { margin: 0 0 14px; padding: 0; }
#cpMainTabs .wf-count { margin-left: 4px; opacity: 1; }
.cp-act { display: contents; }
.cp-page .wf-pill, .cp-page .cp-tag, .cp-page .wf-chip { border-radius: 4px; }
:root.theme-dark .cp-page .btn-outline-primary:not(.active):not(:hover) { color: var(--wf-accent); border-color: var(--wf-accent); }
:root.theme-dark .cp-page .btn-outline-danger:not(:hover) { color: var(--wf-danger); border-color: var(--wf-danger); }
.cp-page button:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 1px; }

/* ---------- filter card ---------- */
.cp-filterbar .btn { white-space: nowrap; }
.cp-filterbar .btn-outline-secondary.active, .cp-filterbar .btn-outline-secondary.is-on { background: #1761fd !important; border-color: #1761fd !important; color: #fff !important; }
.cp-filterbar .cp-menu.show > .btn { background: var(--wf-surface-2) !important; border-color: var(--wf-muted) !important; color: var(--wf-text) !important; box-shadow: none !important; }
.cp-week-wrap { position: relative; display: flex; align-items: center; }
.cp-week-label { min-width: 150px; }
.cp-week-date { position: absolute; left: 40px; top: 100%; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
.cp-menu { margin-left: auto; }
.cp-menu .dropdown-menu { min-width: 230px; padding: 6px 0; border-radius: 4px; background: var(--wf-surface-solid); border: 1px solid var(--wf-border); }
.cp-menu .dropdown-item { display: flex; align-items: center; gap: 9px; padding: 8px 14px; font-size: 13px; color: var(--wf-text); }
.cp-menu .dropdown-item:hover, .cp-menu .dropdown-item:focus { background: var(--wf-surface-2); color: var(--wf-text); outline: none; }
.cp-menu .dropdown-item[aria-checked=true]::after { content: '\f00c'; font-family: 'Font Awesome 5 Free'; font-weight: 900; font-size: .7rem; margin-left: auto; color: var(--wf-accent); }
.cp-menu .dropdown-item small { margin-left: auto; color: var(--wf-muted); }
.cp-menu .dropdown-divider { border-color: var(--wf-border); margin: 6px 0; }
/* jump to a day; not needed when the 7 days are all on screen */
.cp-day-nav.is-idle { display: none; }
.cp-day-chip.is-today:not(.in-view) { color: var(--wf-accent) !important; }
.cp-day-chip.in-view { background: var(--wf-surface-2) !important; }
.cp-day-chip.in-view.is-today { color: var(--wf-accent) !important; }
@media (max-width: 1599.98px) { .cp-day-chip { min-width: 32px; padding-left: 6px; padding-right: 6px; } .cp-day-chip .d { display: none; } } /* only the dates, so the line stays one line */
@media (min-width: 1200px) { .cp-bar .cp-filterbar { flex-wrap: nowrap; } .cp-bar .cp-week-wrap, .cp-bar .cp-day-nav, #btnMine { flex: 0 0 auto; } .cp-bar .pl-select { min-width: 110px; } }
/* a button group that is too long for a phone scrolls sideways */
.cp-scroll-x { max-width: 100%; overflow-x: auto; scrollbar-width: none; }
.cp-scroll-x::-webkit-scrollbar { display: none; }
.cp-scroll-x > .btn { flex: 0 0 auto; }
/* Jadwalkan ulang in the terlewat list */
.cp-resched { margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--wf-border); cursor: default; }
.cp-resched-row { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.cp-resched-row label { font-size: .75rem; font-weight: 700; color: var(--wf-muted); margin: 0 4px 0 0; }
.cp-resched-row input[type=date] { width: 150px; }
.cp-resched-row input[type=time] { width: 100px; }
/* search: filters this week's board and lists matches of all weeks below the box */
.cp-search { position: relative; flex: 0 1 220px; min-width: 110px; }
.cp-search input.form-control { padding-left: 30px; padding-right: 26px; }
.cp-search.is-active input.form-control { border-color: var(--wf-accent); }
.cp-search input::-webkit-search-cancel-button { display: none; }
.cp-search-ico { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: .75rem; color: var(--wf-muted); pointer-events: none; }
.cp-search-clear {
    position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: none;
    color: var(--wf-muted); font-size: 1.1rem; line-height: 1; padding: 0 4px; cursor: pointer;
}
.cp-search-drop {
    position: absolute; z-index: 1050; top: calc(100% + 6px); right: 0; width: 420px; max-width: calc(100vw - 32px);
    max-height: 60vh; overflow-y: auto; background: var(--wf-surface-solid); border: 1px solid var(--wf-border);
    border-radius: 4px; box-shadow: 0 8px 24px rgba(0,0,0,.14); padding: 6px;
}
.cp-search-head { font-size: 12px; font-weight: 600; color: var(--wf-muted); padding: 6px 8px 4px; }
.cp-search-item { display: block; width: 100%; text-align: left; border: 0; background: none; color: var(--wf-text); border-radius: 4px; padding: 7px 8px; cursor: pointer; }
.cp-search-item:hover, .cp-search-item.is-focus { background: var(--wf-surface-2); }
.cp-search-item .t { font-weight: 600; font-size: .85rem; line-height: 1.35; }
.cp-search-item .t mark { background: rgba(250,204,21,.45); color: inherit; padding: 0; border-radius: 2px; }
.cp-search-item .m { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; font-size: .74rem; color: var(--wf-muted); margin-top: 2px; }
.cp-search-item .m .wf-pill { font-size: .66rem; padding: 0 7px; }
.cp-search-empty { padding: 14px 8px; text-align: center; font-size: .82rem; color: var(--wf-muted); }
@media (max-width: 767.98px) {
    .cp-week-wrap { flex: 1 1 100%; }
    .cp-weeknav { flex: 1 1 auto; }
    .cp-week-label { flex: 1 1 auto; min-width: 0; }
    .cp-weeknav > .btn:not(.cp-week-label) { flex: 0 0 40px; }
    .cp-day-nav { display: none; }
    .cp-filterbar .pl-select { flex: 1 1 40%; min-width: 0; }
    .cp-filterbar .btn, .cp-filterbar .form-control-sm { min-height: 38px; }
    .cp-menu .dropdown-item { padding: 11px 14px; }
    .cp-search { flex: 1 1 40%; }
    .cp-search.is-open, .cp-search.is-active { flex-basis: 100%; }
    .cp-search input.form-control { font-size: 16px; } /* below 16px the iPhone zooms the page in */
    .cp-search-drop { width: 100%; }
}

/* ---------- board: one column per day ----------
   Wide columns that scroll sideways, or the 7 days next to each other (width set by script as --cp-col-w).
   The board is the only thing that scrolls (height set by script); the day headers stay on top.
   Phones: one day under the other, the page scrolls. */
:root { --cp-col: #f1f4f9; }
:root.theme-dark { --cp-col: #262a3f; } /* solid: cards slide under the day header */
/* width 0 + min-width 100%: takes the page width but never widens the page with its 7 days */
.cp-board-wrap { width: 0; min-width: 100%; }
.cp-page { min-width: 0; }
/* a grid (not flex): every column is as tall as the longest day, also when the board scrolls */
.cp-board { position: relative; display: grid; grid-auto-flow: column; grid-auto-columns: var(--cp-col-w, 340px); grid-auto-rows: minmax(100%, auto); gap: 12px; overflow: auto; scroll-snap-type: x proximity; }
.cp-board::-webkit-scrollbar { width: 8px; height: 0; }
.cp-board::-webkit-scrollbar-thumb { background: var(--wf-border); border-radius: 4px; }
.cp-day { min-width: 0; display: flex; flex-direction: column; border: 1px solid var(--wf-border); border-radius: 4px; background: var(--cp-col); scroll-snap-align: start; }
.cp-day-head { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: 8px; min-height: 48px; padding: 6px 8px 4px 14px; border-radius: 4px 4px 0 0; background: var(--cp-col); }
.cp-day-date { min-width: 0; font-size: .95rem; color: var(--wf-text); white-space: nowrap; }
.cp-day-date strong { margin-right: 3px; }
.cp-day-date span { color: var(--wf-muted); }
.cp-day.is-today .cp-day-date strong { color: var(--wf-accent); }
.cp-day-today { padding: 2px 8px; border-radius: 4px; background: var(--wf-accent-fill); color: #fff; font-size: .74rem; white-space: nowrap; }
.cp-day-stat { margin-left: auto; font-size: .8rem; color: var(--wf-muted); font-variant-numeric: tabular-nums; }
.cp-day-add { width: 32px; height: 32px; border: 0; border-radius: 4px; background: none; color: var(--wf-muted); font-size: .8rem; }
.cp-day-add:hover { background: var(--wf-surface-solid); color: var(--wf-accent); }
.cp-day-list { flex: 1 1 auto; min-height: 90px; padding: 0 8px 10px; }
.cp-day-empty { padding: 18px 0; text-align: center; font-size: .82rem; color: var(--wf-muted); }
.cp-hp-list { padding: 0 14px 8px; }
.cp-hp { display: block; max-width: 100%; border: 0; padding: 1px 0; background: none; color: var(--wf-text); font-size: .8rem; text-align: left; }
.cp-hp i { color: var(--hp); font-size: .68rem; margin-right: 5px; }
.cp-hp:hover { text-decoration: underline; }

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
.cp-item.ui-sortable-helper { box-shadow: 0 12px 30px rgba(15,23,42,.28); }
.cp-item-placeholder { height: 64px; margin-bottom: 8px; border-radius: 4px; background: color-mix(in srgb, var(--wf-accent) 14%, transparent); }

/* konten rutin: one-line card, tick it when uploaded ("Lewati" and the links are in its window) */
.cp-rt-box { padding: 0 8px 4px; }
.cp-rt-line { display: flex; align-items: center; gap: 8px; min-height: 40px; margin-bottom: 6px; padding: 6px 8px 6px 12px; font-size: .84rem; line-height: 1.3; }
.cp-rt-line .h { flex: 0 0 auto; font-weight: 700; font-variant-numeric: tabular-nums; }
.cp-rt-line .t { flex: 1 1 0; min-width: 0; word-break: break-word; }
.cp-rt-line.is-late .h { color: var(--wf-danger); }
.cp-rt-line.is-posted, .cp-rt-line.is-skipped { background: color-mix(in srgb, var(--wf-surface-solid) 60%, transparent); }
.cp-rt-line.is-posted .t, .cp-rt-line.is-skipped .t, .cp-rt-line.is-posted .h, .cp-rt-line.is-skipped .h { color: var(--wf-muted); font-weight: 400; }
.cp-rt-line.is-skipped .t { text-decoration: line-through; }
.cp-rt-line .skip { flex: 0 0 auto; font-size: .76rem; color: var(--wf-muted); }
.cp-rt-check { position: relative; flex: 0 0 auto; width: 24px; height: 24px; padding: 0; border: 1.5px solid var(--wf-muted); border-radius: 4px; background: none; color: transparent; font-size: .7rem; display: inline-flex; align-items: center; justify-content: center; }
button.cp-rt-check::after { content: ''; position: absolute; inset: -7px; } /* easier to hit */
button.cp-rt-check:hover, button.cp-rt-check:focus-visible { border-color: var(--wf-success-fill); background: var(--wf-success-fill); color: #fff; }
.cp-rt-line.is-posted .cp-rt-check { border-color: transparent; background: var(--st-green-bg); color: var(--st-green-fg); }
.cp-rt-ico { font-size: .68rem; color: var(--wf-muted); }

/* the 7 days next to each other: the same card without picture and foot */
.cp-day-short { display: none; }
.cp-board.is-week { gap: 8px; }
.cp-board.is-week .cp-thumb, .cp-board.is-week .cp-item-foot, .cp-board.is-week .cp-item-meta, .cp-board.is-week .cp-day-today, .cp-board.is-week .cp-day-long, .cp-board.is-week .cp-rt-line .cp-logos { display: none; }
.cp-board.is-week .cp-day-short { display: inline; }
.cp-board.is-week .cp-day-head { padding-left: 10px; }
.cp-board.is-week .cp-day-list, .cp-board.is-week .cp-rt-box { padding-left: 6px; padding-right: 6px; }
.cp-board.is-week .cp-item { margin-bottom: 7px; }
.cp-board.is-week .cp-item-top { gap: 6px; padding: 5px 7px 5px 9px; }
.cp-board.is-week .cp-item-top .cp-logo { width: 18px; height: 18px; }
.cp-board.is-week .cp-item-top .cp-logo + .cp-logo { margin-left: -10px; }
.cp-board.is-week .cp-item-time { font-size: .82rem; }
.cp-board.is-week .cp-item-top .wf-pill { padding: 0 6px; font-size: .7rem; }
.cp-board.is-week .cp-item-body { padding: 7px 9px 9px; }
.cp-board.is-week .cp-item-title { font-size: .84rem; }
.cp-board.is-week .cp-item-note { font-size: .76rem; }
.cp-board.is-week .cp-rt-line { gap: 6px; padding: 5px 6px 5px 9px; font-size: .8rem; }
.cp-board.is-week .cp-rt-line .skip { display: none; }
.cp-board.is-week .cp-hp-list { padding: 0 10px 6px; }
/* small laptop: the colour of the header already tells the klinik */
.cp-board.is-narrow .cp-item-top .cp-logos.is-one { display: none; }
.cp-board.is-narrow .cp-item-top { flex-wrap: wrap; row-gap: 3px; }

/* platforms: grey, in colour and clickable once the post link is filled in */
.cp-icons { display: inline-flex; align-items: center; gap: 2px; flex: 0 0 auto; }
.cp-plat { width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: .92rem; line-height: 1; }
.cp-plat svg { width: 13px; height: 13px; fill: currentColor; }
.cp-item span.cp-plat > * { color: var(--wf-muted) !important; }
a.cp-plat:hover { text-decoration: none; opacity: .7; }

@media (max-width: 575.98px) {
    .cp-board { display: flex; flex-direction: column; overflow: visible; gap: 10px; }
    .cp-day-add { width: 44px; height: 44px; }
    .cp-day-list { min-height: 0; }
    .cp-day-empty { padding: 4px 0 10px; }
    .cp-rt-line { min-height: 48px; }
    .cp-rt-check { width: 30px; height: 30px; font-size: .8rem; }
}

.cp-chip-opt .cp-logo { width: 22px; height: 22px; box-shadow: 0 0 0 1px var(--wf-border); }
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
.cp-brand-opt { display: inline-flex; align-items: center; gap: 8px; }
.cp-brand-opt .cp-logo { width: 20px; height: 20px; box-shadow: 0 0 0 1px var(--wf-border); }
.cp-tag-brand {
    --c: var(--wf-muted);
    color: var(--c); background: color-mix(in srgb, var(--c) 12%, transparent);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c) 30%, transparent);
}
.cp-tag-brand::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--c); flex: 0 0 auto; }


.cp-tags { display: flex; flex-wrap: wrap; gap: 4px; }

/* ---------- "Konten Baru" chooser ---------- */
.cp-choice {
    display: flex; align-items: center; gap: 14px; width: 100%; text-align: left; border: 1px solid var(--wf-border);
    background: var(--wf-surface-solid); color: var(--wf-text); border-radius: 12px; padding: 14px; margin-bottom: 10px;
    transition: border-color .15s, box-shadow .15s;
}
.cp-choice:last-child { margin-bottom: 0; }
.cp-choice:hover, .cp-choice:focus { border-color: var(--wf-accent); box-shadow: 0 0 0 3px rgba(23,97,253,.12); outline: none; }
.cp-choice-icon { width: 44px; height: 44px; border-radius: 12px; flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; }
.cp-choice-icon.idea { background: var(--st-amber-bg); color: var(--st-amber-fg); }
.cp-choice-icon.plan { background: var(--st-blue-bg); color: var(--st-blue-fg); }
.cp-choice-icon.routine { background: var(--st-green-bg); color: var(--st-green-fg); }

/* ---------- Instagram insight ---------- */
.cp-insight-box { border: 1px solid var(--wf-border); border-radius: 10px; padding: 10px 12px; background: var(--wf-surface-2); }
.cp-insight-table td, .cp-insight-table th { white-space: nowrap; font-size: .8rem; }
.cp-insight-table .up { color: var(--st-green-fg); font-size: .72rem; margin-left: 4px; }
.cp-insight-svg { display: block; max-width: 100%; height: auto; }
.cp-insight-svg .line { fill: none; stroke: var(--wf-accent); stroke-width: 2; }
.cp-insight-svg .area { fill: var(--wf-accent); opacity: .08; }
.cp-insight-svg .dot { fill: var(--wf-accent); }
.cp-insight-svg text { fill: var(--wf-muted); font-size: 10px; }
.cp-besttime { font-size: .8rem; margin: -6px 0 14px; padding: 8px 10px; border-radius: 8px; background: var(--st-amber-bg); color: var(--st-amber-fg); line-height: 1.45; }
.cp-besttime button { border: 0; background: transparent; color: inherit; font-weight: 700; text-decoration: underline; padding: 0; }
.cp-designer-load { font-size: .78rem; margin-top: 6px; color: var(--wf-muted); }
.cp-designer-load:empty { display: none; }
.cp-designer-load.is-sedang { color: var(--st-amber-fg); }
.cp-designer-load.is-padat { color: var(--wf-danger); }

/* ---------- saved content: one part at a time ---------- */
#contentPlanModal.is-section .cp-group-title { display: none; }
.cp-summary { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
.cp-sum-box { border-radius: 12px; padding: 12px 14px; background: var(--wf-surface-2); min-width: 0; }
.cp-sum-head { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-size: .9rem; }
.cp-sum-head > i { color: var(--wf-muted); width: 16px; text-align: center; }
.cp-sum-head .btn { font-size: .76rem; padding: 2px 10px; }
.cp-sum-title { font-weight: 800; font-size: 1rem; line-height: 1.35; margin-bottom: 6px; word-break: break-word; }
.cp-sum-text { font-size: .84rem; line-height: 1.5; color: var(--wf-text); white-space: pre-wrap; word-break: break-word; }
.cp-sum-row { display: grid; grid-template-columns: 120px 1fr; gap: 8px; font-size: .84rem; padding: 4px 0; border-top: 1px dashed var(--wf-border); }
.cp-sum-row:first-of-type { border-top: 0; }
.cp-sum-row > span { color: var(--wf-muted); }
.cp-sum-row > div { min-width: 0; word-break: break-word; }
.cp-sum-row .cp-logo { width: 18px; height: 18px; vertical-align: middle; }
.cp-sum-plat { display: inline-flex; align-items: center; gap: 5px; margin-right: 8px; white-space: nowrap; }
.cp-sum-plat svg { width: 13px; height: 13px; fill: currentColor; }
.cp-sum-tl { font-size: .82rem; padding: 4px 0; border-top: 1px dashed var(--wf-border); }
.cp-sum-tl:first-of-type { border-top: 0; }

.cp-link-check { font-size: .78rem; margin-top: 4px; text-align: left; line-height: 1.4; }
.cp-link-check:empty { display: none; }
.cp-link-check.is-ok { color: var(--st-green-fg); }
.cp-link-check.is-warn { color: var(--st-amber-fg); }
.cp-link-check.is-bad { color: var(--wf-danger); }
.cp-link-check.is-wait { color: var(--wf-muted); }
.cp-ig-account { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.cp-ig-account .meta { flex: 1 1 200px; min-width: 0; font-size: .8rem; }
.cp-rt-row { display: flex; align-items: flex-start; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--wf-border); }
.cp-rt-row:last-child { border-bottom: 0; }
.cp-rt-row-date { width: 86px; flex: 0 0 auto; font-weight: 600; font-size: .82rem; }
.cp-rt-row-body { flex: 1 1 auto; min-width: 0; font-size: .8rem; }
.cp-rt-row-actions { display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end; }
.cp-rt-row-actions .btn { padding: 1px 8px; font-size: .74rem; }
.cp-rt-list-item .cp-plat { width: 22px; height: 22px; font-size: .78rem; }
.cp-choice strong { display: block; font-size: .95rem; }
.cp-choice small { display: block; color: var(--wf-muted); font-size: .8rem; line-height: 1.4; margin-top: 2px; }
.cp-choice .fa-chevron-right { margin-left: auto; color: var(--wf-muted); }

/* Form groups (Dasar / Penugasan / Caption & publikasi) */
.cp-group:not(.is-first) { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--wf-border); }
.cp-stage-hint { margin-top: 16px; padding: 8px 12px; border-radius: 8px; font-size: .8rem; color: var(--wf-muted); background: var(--wf-surface-2); }
.cp-group-title { font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--wf-muted); margin-bottom: 10px; }
.cp-optional { font-weight: 400; letter-spacing: 0; text-transform: none; margin-left: 4px; }
#contentPlanModal.is-wizard .cp-group-title { display: none; }

/* New-content wizard progress */
.cp-wizard { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; }
.cp-wizard-step { display: flex; align-items: center; gap: 8px; flex: 0 0 auto; font-weight: 600; font-size: .88rem; color: var(--wf-muted); line-height: 1.15; }
.cp-wizard-step small { display: block; font-weight: 400; font-size: .7rem; }
.cp-wizard-step .dot {
    width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto;
    border: 2px solid var(--wf-border); background: var(--wf-surface-solid); font-size: .8rem;
}
.cp-wizard-step.is-active { color: var(--wf-text); }
.cp-wizard-step.is-active .dot { background: var(--wf-accent-fill); border-color: var(--wf-accent-fill); color: #fff; }
.cp-wizard-step.is-done .dot { background: var(--st-green-bg); border-color: transparent; color: var(--st-green-fg); }
.cp-wizard-line { flex: 1 1 24px; height: 2px; background: var(--wf-border); min-width: 12px; }
@media (max-width: 575.98px) { .cp-wizard-step small { display: none; } .cp-wizard-step { font-size: .8rem; } }

/* Workflow bar in the modal (bar + steps: workflow_styles) */
.cp-prep-list { display: flex; flex-wrap: wrap; gap: 6px 16px; font-weight: 600; }
.cp-prep { display: inline-flex; align-items: center; gap: 6px; color: var(--wf-muted); }
.cp-prep.is-ok { color: var(--st-green-fg); }
.cp-workflow-note { margin-top: 8px; padding: 8px 10px; border-radius: 8px; font-size: .85rem; background: var(--wf-surface); border: 1px solid var(--wf-border); white-space: pre-wrap; }

/* Image references (drop zone: workflow_styles) */
.cp-ref-grid:empty { display: none; }
.cp-ref-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(96px, 1fr)); gap: 8px; }
.cp-ref { position: relative; border-radius: 8px; overflow: hidden; border: 1px solid var(--wf-border); aspect-ratio: 1 / 1; background: var(--wf-surface-2); }
.cp-ref img { width: 100%; height: 100%; object-fit: cover; cursor: zoom-in; display: block; }
.cp-ref-remove { position: absolute; top: 4px; right: 4px; width: 26px; height: 26px; border: 0; border-radius: 50%; background: rgba(201,42,42,.92); color: #fff; line-height: 1; }

/* Ide Konten cards */
.cp-idea-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
/* an idea is the same card as on the schedule; its buttons are in its window */
.cp-idea { display: flex; flex-direction: column; margin-bottom: 0; }
.cp-idea .cp-item-body { display: flex; flex-direction: column; flex: 1 1 auto; }
.cp-idea .cp-item-foot { margin-top: auto; padding-top: 10px; }
.cp-idea-klinik { font-weight: 700; font-size: .84rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cp-idea .cp-item-note { white-space: pre-line; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
@media (min-width: 1200px) { #ideaTab .cp-filterbar { flex-wrap: nowrap; } #ideaTab .btn-group { flex: 0 0 auto; } #ideaTab .pl-select { min-width: 110px; } }

.cl-preview { position: relative; display: inline-block; }
.cl-preview img { max-width: 220px; max-height: 180px; border-radius: 10px; border: 1px solid var(--wf-border); cursor: zoom-in; }
.cl-preview .cp-ref-remove { top: 6px; right: 6px; }

.note-editor.note-frame { border-color: var(--wf-border); }
.note-editor.note-frame .note-editing-area .note-editable { background: var(--wf-surface-solid); color: var(--wf-text); }
.note-editor.note-frame .note-toolbar { background: var(--wf-surface-2); border-bottom: 1px solid var(--wf-border); }
.note-editor.note-frame .note-statusbar { background: var(--wf-surface-2); border-top-color: var(--wf-border); }
</style>
@endpush

@section('content')
<div class="container-fluid cp-page pk-pane">
    <div class="cp-top">
        <div>
            <h4>Content Plan</h4>
            <p>Kalender konten sosmed, dari ide sampai hasilnya.</p>
        </div>
        <div class="cp-top-actions">
            <span class="cp-act js-schedule-only">
                <button type="button" class="btn btn-outline-danger" id="btnOverdue" style="display:none" title="Lihat konten terlewat"><span id="stat_terlewat">0</span> terlewat</button>
                @if($canManage)
                    <button type="button" class="btn btn-outline-primary" id="btnNoLink" style="display:none" title="Konten Instagram yang sudah Published tapi belum ada link postingannya, jadi insight-nya tidak terlacak"><i class="fas fa-link mr-1"></i> <span id="stat_nolink">0</span> belum ada link IG</button>
                @endif
            </span>
            @if($canManage)
                <span class="cp-act js-not-idea"><button type="button" class="btn btn-outline-primary" id="btnInsightSync" title="Ambil views, likes, komentar dll. konten Instagram yang sudah Published"><i class="fas fa-sync-alt mr-1"></i> Update insight</button></span>
                <button type="button" class="btn btn-primary" id="btnNewContent"><i class="fas fa-plus mr-1"></i> Konten Baru</button>
            @endif
        </div>
    </div>

    {{-- "nav" is what Bootstrap's tabs look for; the look is Live's --}}
    <div class="nav pk-tabs" id="cpMainTabs" role="tablist">
        <button type="button" class="pk-tab active" id="schedule-tab" data-toggle="tab" data-target="#scheduleTab" role="tab" aria-selected="true"><i class="far fa-calendar mr-1" aria-hidden="true"></i>Jadwal</button>
        <button type="button" class="pk-tab" id="idea-tab" data-toggle="tab" data-target="#ideaTab" role="tab" aria-selected="false"><i class="far fa-lightbulb mr-1" aria-hidden="true"></i>Ide Konten <span class="wf-count" id="ideaPendingCount" style="display:none" title="Menunggu approval"></span></button>
        <button type="button" class="pk-tab" id="analytics-tab" data-toggle="tab" data-target="#analyticsTab" role="tab" aria-selected="false"><i class="fas fa-chart-bar mr-1" aria-hidden="true"></i>Analitik</button>
    </div>

    {{-- Jadwal: week · day (when not all 7 fit) · filters · search · one menu --}}
    <div class="card pl-filter-card cp-bar js-schedule-only">
    <div class="card-body pl-filterbar cp-filterbar">
        <div class="cp-week-wrap">
            <div class="btn-group btn-group-sm cp-weeknav" role="group" aria-label="Minggu">
                <button type="button" class="btn btn-outline-secondary" id="btnPrevWeek" aria-label="Minggu sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="btn btn-outline-secondary font-weight-bold cp-week-label" id="btnWeekLabel" title="Pilih tanggal"><span id="cpWeekLabel"></span></button>
                <button type="button" class="btn btn-outline-secondary" id="btnNextWeek" aria-label="Minggu berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <input type="date" class="cp-week-date" id="cpWeekDate" tabindex="-1" aria-label="Pilih minggu">
            <button type="button" class="btn btn-sm btn-link" id="btnThisWeek">Hari ini</button>
        </div>
        <div class="btn-group btn-group-sm cp-day-nav" id="cpDayNav" role="group" aria-label="Lompat ke hari"></div>
        <select class="form-control form-control-sm pl-select" id="cpBrand" aria-label="Klinik">
            <option value="">Semua klinik</option>
            @foreach($brands as $b)<option value="{{ $b['value'] }}">{{ $b['label'] }}</option>@endforeach
        </select>
        <div class="cp-search" id="cpSearch">
            <i class="fas fa-search cp-search-ico"></i>
            <input type="search" class="form-control form-control-sm" id="cpSearchInput" placeholder="Cari konten" autocomplete="off" aria-label="Cari konten" title="Cari judul konten di semua minggu (Ctrl+K)">
            <button type="button" class="cp-search-clear" id="cpSearchClear" aria-label="Hapus pencarian" style="display:none">&times;</button>
            <div class="cp-search-drop" id="cpSearchDrop" style="display:none"></div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnMine" aria-pressed="false" title="Hanya konten dengan PIC saya">Tugas saya</button>
        {{-- how the board looks + things done now and then --}}
        <div class="dropdown cp-menu">
            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" id="cpViewBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span id="cpViewLabel">Atur</span> <i class="fas fa-chevron-down ml-1" style="font-size:.6rem" aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="cpViewBtn">
                <div id="cpMode">
                    <button type="button" class="dropdown-item" role="menuitemradio" data-mode="tanggal_publish" title="Konten per tanggal &amp; jam tayang">Menurut tanggal publish</button>
                    <button type="button" class="dropdown-item" role="menuitemradio" data-mode="tanggal_produksi" title="Konten per deadline produksi (kapan harus jadi)">Menurut deadline produksi</button>
                </div>
                <div id="cpDensity" class="d-none d-sm-block">
                    <div class="dropdown-divider"></div>
                    <button type="button" class="dropdown-item" role="menuitemradio" data-density="full" title="Dengan gambar, PIC, platform dan views">Kartu lengkap</button>
                    <button type="button" class="dropdown-item" role="menuitemradio" data-density="week" title="Kartu kecil tanpa gambar">7 hari sekaligus</button>
                </div>
                <div class="dropdown-divider"></div>
                <button type="button" class="dropdown-item" id="btnRoutines" title="Konten yang diupload rutin (mis. We Are Open)">Konten rutin</button>
                @if($canManage)
                    <button type="button" class="dropdown-item" id="btnIgAccounts">Akun Instagram</button>
                @endif
                <button type="button" class="dropdown-item" id="btnNotif" style="display:none">Aktifkan notifikasi</button>
                <button type="button" class="dropdown-item" id="btnInstallApp" style="display:none">Pasang di HP</button>
            </div>
        </div>
    </div>
    </div>

    <div class="tab-content">
        {{-- JADWAL --}}
        <div class="tab-pane fade show active" id="scheduleTab" role="tabpanel">
            <div class="cp-board-wrap"><div class="cp-board" id="weekBoard"></div></div>
        </div>

        {{-- IDE KONTEN --}}
        <div class="tab-pane fade" id="ideaTab" role="tabpanel">
            <div class="card pl-filter-card"><div class="card-body pl-filterbar cp-filterbar">
                <div class="btn-group btn-group-sm cp-scroll-x" id="ideaStatusChips" role="group" aria-label="Status ide">
                    <button type="button" class="btn btn-outline-primary active" data-status="pending">Menunggu (<span data-count="pending">0</span>)</button>
                    <button type="button" class="btn btn-outline-primary" data-status="approved">Siap dijadwalkan (<span data-count="approved">0</span>)</button>
                    <button type="button" class="btn btn-outline-primary" data-status="scheduled">Dijadwalkan (<span data-count="scheduled">0</span>)</button>
                    <button type="button" class="btn btn-outline-primary" data-status="rejected">Rejected (<span data-count="rejected">0</span>)</button>
                    <button type="button" class="btn btn-outline-primary" data-status="all">Semua</button>
                </div>
                <select class="form-control form-control-sm pl-select" id="ideaBrand" aria-label="Klinik">
                    <option value="">Semua klinik</option>
                    @foreach($brands as $b)<option value="{{ $b['value'] }}">{{ $b['label'] }}</option>@endforeach
                </select>
                <select class="form-control form-control-sm pl-select" id="ideaPic" aria-label="PIC">
                    <option value="">Semua PIC</option>
                    @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
                <input type="search" class="form-control form-control-sm pl-select" id="ideaSearch" placeholder="Cari judul ide" aria-label="Cari judul ide">
            </div></div>
            <div class="cp-idea-grid" id="ideaList"></div>
            <div class="text-center mt-3"><button type="button" class="btn btn-light" id="ideaMore" style="display:none">Muat lagi</button></div>
        </div>

        {{-- ANALITIK --}}
        <div class="tab-pane fade" id="analyticsTab" role="tabpanel">
            @include('marketing.content_analytics.tab')
        </div>
    </div>
</div>

{{-- "Konten Baru": idea (needs approval) or schedule directly --}}
<div class="modal fade" id="newContentModal" tabindex="-1" role="dialog" aria-labelledby="newContentTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="newContentTitle">Konten baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <button type="button" class="cp-choice" data-choice="ready" id="cpReadyIdeas" style="display:none">
                    <span class="cp-choice-icon idea"><i class="fas fa-check"></i></span>
                    <span><strong>Pakai ide yang sudah di-approve</strong><small><span id="cpReadyCount">0</span> ide tinggal dijadwalkan.</small></span>
                    <i class="fas fa-chevron-right"></i>
                </button>
                <button type="button" class="cp-choice" data-choice="idea">
                    <span class="cp-choice-icon idea"><i class="far fa-lightbulb"></i></span>
                    <span><strong>Ajukan ide</strong><small>Belum pasti atau perlu persetujuan. Masuk ke daftar Ide Konten; setelah di-approve, tinggal dijadwalkan.</small></span>
                    <i class="fas fa-chevron-right"></i>
                </button>
                <button type="button" class="cp-choice" data-choice="plan">
                    <span class="cp-choice-icon plan"><i class="far fa-calendar-plus"></i></span>
                    <span><strong>Jadwalkan langsung</strong><small>Sudah pasti tayang (mis. konten mendadak). Langsung masuk kalender, tetap di-review sebelum publish.</small></span>
                    <i class="fas fa-chevron-right"></i>
                </button>
                <button type="button" class="cp-choice" data-choice="routine">
                    <span class="cp-choice-icon routine"><i class="fas fa-redo-alt"></i></span>
                    <span><strong>Konten rutin</strong><small>Dibuat sekali, diupload rutin (mis. <em>We Are Open</em> setiap hari jam 09.00). Muncul otomatis di jadwal, cukup tandai Sudah upload.</small></span>
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

@include('marketing.content_plan.partials.modal')
@include('marketing.content_plan.partials.content_list_modal')
@include('marketing.content_plan.partials.routine_modal')
@if($canManage)
    @include('marketing.content_plan.partials.insight_modal')
@endif

{{-- Konten terlewat --}}
<div class="modal fade wf-modal" id="overdueModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="overdueTitle">Konten terlewat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body"><div id="overdueList" class="d-flex flex-column" style="gap:8px"></div></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    var W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage);
    var STATUS_LABELS = @json($statusLabels);
    var OVERDUE_STATUSES = @json($overdueStatuses);
    var ROUTES = {
        week: @json(route('marketing.content-plan.week')),
        statusList: @json(route('marketing.content-plan.status_list')),
        search: @json(route('marketing.content-plan.search')),
        store: @json(route('marketing.content-plan.store')),
        reportStore: @json(route('marketing.content-report.store')),
        ideaList: @json(route('marketing.content-list.list')),
        ideaStats: @json(route('marketing.content-list.stats')),
        ideaStore: @json(route('marketing.content-list.store')),
        designStore: @json(route('design-request.store')),
        designPage: @json(route('design-request.index'))
    };
    var PLAN_ACTIONS = @json(\App\Http\Controllers\Marketing\ContentPlanController::ACTION_LABELS);
    var IDEA_ACTIONS = @json(\App\Http\Controllers\Marketing\ContentListController::ACTION_LABELS);
    // brand value => {label, title, color, logo, logo_bg}: the clinics (+ BCL) with their logo & color
    // names offered when recording who approved / asked for a revision in the WA group
    var REVIEWERS = @json($reviewers);
    var SELF_APPROVER = @json($selfApprover ?? null);
    var BRAND_LIST = @json($brands), BRAND_META = {};
    (BRAND_LIST || []).forEach(function (b) { BRAND_META[b.value] = b; });
    // drag needs a mouse / touchpad; a laptop that also has a touch screen still counts
    var HAS_MOUSE = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    function isPhoneWidth() { return window.innerWidth < 576; }

    function planPill(status) { return W.pill('plan', status, STATUS_LABELS[status] || status); }

    // =================================================================== BOARD
    var scheduleBy = 'tanggal_publish';
    var onlyMine = false;
    var weekStart = moment().startOf('isoWeek');
    var rowsById = {};
    var boardSeq = 0;

    function weekEnd() { return weekStart.clone().endOf('isoWeek'); }

    // the board filters (Tugas saya, klinik) added to any list request
    var brandFilter = '';
    try { brandFilter = localStorage.getItem('cp_brand') || ''; } catch (e) {}
    function filterParams(p) {
        p = p || {};
        p.mine = onlyMine ? 1 : 0;
        if (brandFilter) p.filter_brand = [brandFilter];
        return p;
    }
    // search text: filters the board of the open week too (not the "perlu perhatian" counters)
    var searchQ = '';
    function boardParams() {
        var p = filterParams({ date_start: weekStart.format('DD/MM/YYYY'), date_end: weekEnd().format('DD/MM/YYYY'), schedule_by: scheduleBy });
        if (searchQ) p.q = searchQ;
        return p;
    }

    // Filter klinik (remembered in this browser)
    $('#cpBrand').val(brandFilter);
    if ($('#cpBrand').val() === null) { brandFilter = ''; $('#cpBrand').val(''); } // a klinik that no longer exists
    function updateMine() { $('#btnMine').toggleClass('active', onlyMine).attr('aria-pressed', onlyMine); }
    $('#cpBrand').on('change', function () {
        brandFilter = $(this).val() || '';
        try { localStorage.setItem('cp_brand', brandFilter); } catch (e) {}
        loadBoard();
    });

    // Same "terlewat" rule as the server (ContentPlanController::OVERDUE_STATUSES)
    function isOverdue(row) {
        if (!row.schedule_date || row.no_deadline || (OVERDUE_STATUSES[scheduleBy] || []).indexOf(row.status) === -1) return false;
        return scheduleBy === 'tanggal_produksi'
            ? moment(row.schedule_date, 'YYYY-MM-DD').isBefore(moment(), 'day')
            : moment(row.schedule_date).isBefore(moment());
    }

    function brandColor(row) {
        var b = (row.brand || [])[0];
        return b ? ((BRAND_META[b] || {}).color || '#6b7280') : null;
    }

    // Round clinic logo (BCL: white logo on its color); brands without a logo get their first letters
    function brandLogo(b) {
        var m = BRAND_META[b] || { label: b, title: b, color: '#6b7280' };
        if (m.logo) {
            return '<span class="cp-logo' + (m.logo_bg ? ' has-bg' : '') + '" style="' + (m.logo_bg ? 'background:' + m.logo_bg : '') + '" title="' + esc(m.title || m.label) + '">'
                + '<img src="' + esc(m.logo) + '" alt="' + esc(m.label) + '"></span>';
        }
        var letters = String(b || '?').replace(/[^A-Za-z ]/g, '').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
        return '<span class="cp-logo is-text" style="background:' + m.color + '" title="' + esc(m.title || b) + '">' + esc(letters || '?') + '</span>';
    }

    var PLATFORM_ICONS = { Instagram: 'fab fa-instagram', TikTok: 'fab fa-tiktok', YouTube: 'fab fa-youtube', Facebook: 'fab fa-facebook', Website: 'fas fa-globe', Other: 'fas fa-ellipsis-h' };

    // platform logo colors (TikTok follows the text color so it shows in light and dark theme)
    var PLATFORM_COLORS = { Instagram: '#E4405F', TikTok: 'var(--wf-text)', YouTube: '#FF0000', Facebook: '#1877F2', Website: '#0d9488', Other: 'var(--wf-muted)' };

    // Font Awesome 5.13 in the app has no TikTok logo: inline SVG instead
    var TIKTOK_SVG = '<svg viewBox="0 0 448 512" aria-hidden="true"><path d="M448 209.9a210.1 210.1 0 0 1-122.8-39.3v178.8A162.6 162.6 0 1 1 185 188.3v89.9a74.6 74.6 0 1 0 52.2 71.2V0h88a121 121 0 0 0 1.9 22.2A122.2 122.2 0 0 0 381 102.4a121.4 121.4 0 0 0 67 20.1z"/></svg>';

    function platformGlyph(name) {
        var color = PLATFORM_COLORS[name] || 'var(--wf-muted)';
        return name === 'TikTok'
            ? '<span style="color:' + color + ';display:inline-flex">' + TIKTOK_SVG + '</span>'
            : '<i class="' + (PLATFORM_ICONS[name] || 'fas fa-circle') + '" style="color:' + color + '"></i>';
    }

    // Before production the card leads through the preparation in order: PIC → brief → mulai produksi
    function prepStep(plan) {
        if (plan.status !== 'Scheduled' && plan.status !== 'Draft') return null;
        if (!plan.assigned_to) return 2;
        if (!plan.has_brief) return 3;
        return null;
    }

    // One line under the title: what is wrong (red), what is missing, or who it waits for
    function noteHtml(row) {
        var line = function (text, alert, title) {
            return '<div class="cp-item-note' + (alert ? ' is-alert' : '') + '"' + (title ? ' title="' + esc(title) + '"' : '') + '>' + esc(text) + '</div>';
        };
        var prep = prepStep(row), open = row.status === 'Scheduled' || row.status === 'Draft';
        var who = row.designer_name ? shortName(row.designer_name) : 'designer';
        if (isOverdue(row)) {
            var h = moment().diff(moment(row.schedule_date), 'hours'), days = Math.floor(h / 24);
            return line((scheduleBy === 'tanggal_produksi' ? 'Lewat deadline ' : 'Terlewat ') + (days ? days + ' hari' : (h ? h + ' jam' : 'barusan')), true);
        }
        if (row.no_deadline) return line('Belum ada deadline', false, 'Ditaruh di hari tayang. Geser atau isi tanggal produksi.');
        // H-1: the production deadline is close / past and the designer has not started
        var urgent = open && row.needs_designer && { tomorrow: 'Deadline besok', today: 'Deadline hari ini', late: 'Lewat deadline' }[row.design_urgency];
        if (urgent) return line(urgent + ', belum diambil ' + who, true);
        if (prep) return line(prep === 2 ? 'Belum ada PIC' : 'Belum ada brief');
        if (row.needs_designer && open) return line(row.designer_name ? 'Menunggu ' + who : 'Menunggu designer', false, 'Produksi mulai otomatis saat designer mengambil job');
        if (row.needs_designer && (row.status === 'Produksi' || row.status === 'Revisi')) return line('Dikerjakan ' + who, false, 'Review otomatis saat designer menandai selesai');
        return '';
    }

    // "Review, 2 hari" / "Revisi ke-2" / "✓ Published", in the colour of the status
    function statePill(row) {
        if (row.status === 'Published') return '<span class="wf-pill st-green"><i class="fas fa-check"></i>Published</span>';
        var label = STATUS_LABELS[row.status] || row.status;
        if (row.status === 'Revisi' && row.revisi_count) label = 'Revisi ke-' + row.revisi_count;
        if (row.status === 'Review' && row.review_since) {
            var d = moment().diff(moment(row.review_since), 'days');
            if (d >= 1) label = 'Review, ' + d + ' hari';
        }
        return W.pill('plan', row.status, label);
    }

    // "M. Alfandi Nurcahyono, Amd. Kom" → "M. Alfandi" (the full name is in the tooltip)
    function shortName(name) {
        return String(name || '').split(',')[0].trim().split(/\s+/).slice(0, 2).join(' ');
    }

    // Card: klinik, time, status / picture, title, pilar and one note / PIC, views, platforms
    function itemHtml(row) {
        var color = (row.brand || []).length ? brandColor(row) : null;
        var time = scheduleBy === 'tanggal_publish'
            ? (row.tanggal_publish ? moment(row.tanggal_publish).format('HH.mm') : '')
            : 'Tayang ' + W.date(row.tanggal_publish, { weekday: false, year: false, short: true });
        var pub = row.status === 'Published' ? row.published : null;
        var names = (row.platforms || []).map(function (p) { return p.name; }).join(', ');
        // everything that is not on the block itself
        var info = [row.judul, (row.brand || []).map(function (b) { return (BRAND_META[b] || {}).title || b; }).join(', '),
            row.assigned_to_name ? 'PIC ' + row.assigned_to_name : 'Belum ada PIC', names, row.konten_pilar,
            pub && pub.at ? 'Tayang ' + W.date(pub.at, { time: true }) + (pub.late_by ? ', telat ' + pub.late_by : '') : ''].filter(Boolean).join('\n');
        var icons = (row.platforms || []).map(function (p) {
            return p.url
                ? '<a class="cp-plat js-stop" href="' + esc(p.url) + '" target="_blank" rel="noopener" title="Lihat postingan ' + esc(p.name) + '">' + platformGlyph(p.name) + '</a>'
                : '<span class="cp-plat" title="' + esc(p.name) + '">' + platformGlyph(p.name) + '</span>';
        }).join('');
        var views = row.status === 'Published' && row.insight && row.insight.views !== null ? row.insight.views : null;
        var cls = row.status === 'Published' ? ' is-published' : (row.status === 'Cancelled' ? ' is-cancelled' : '');
        return '<div class="cp-item' + cls + '" tabindex="0" role="button" data-id="' + row.id + '" title="' + esc(info) + '"' + (color ? ' style="--brand:' + color + '"' : '') + '>'
            + '<div class="cp-item-top">'
            + '<span class="cp-logos' + ((row.brand || []).length === 1 ? ' is-one' : '') + '">' + (row.brand || []).map(brandLogo).join('') + '</span>'
            + (time ? '<span class="cp-item-time">' + esc(time) + '</span>' : '') + statePill(row) + '</div>'
            + '<div class="cp-item-body"><div class="cp-item-main">' + thumbHtml(row) + '<div class="cp-item-text">'
            + '<div class="cp-item-title">' + esc(row.judul) + '</div>'
            + (row.konten_pilar ? '<div class="cp-item-meta">' + esc(row.konten_pilar) + '</div>' : '') + noteHtml(row) + '</div></div>'
            + '<div class="cp-item-foot"><span class="pic">' + (row.assigned_to_name ? '<i class="fas fa-user" aria-hidden="true"></i>' + esc(shortName(row.assigned_to_name)) : '') + '</span>'
            + (views !== null ? '<span class="views">' + fmtNum(views) + ' views</span>' : '')
            + '<span class="cp-icons">' + icons + '</span></div></div></div>';
    }

    // When something went live: the time, with the date only when it was another day than planned
    function liveWhen(at, day) {
        if (!at) return '';
        return day && !moment(at).isSame(moment(day), 'day')
            ? W.date(at, { weekday: false, year: false, short: true, time: true })
            : moment(at).format('HH.mm');
    }

    // Picture: the published Instagram post (click = open it), else the picture of the link referensi or the brief
    function thumbHtml(row) {
        var t = row.thumb;
        if (!t) return '';
        var img = '<img src="' + esc(t.url) + '" alt="" loading="lazy">';
        var ig = t.kind === 'post' && (row.platforms || []).filter(function (p) { return p.name === 'Instagram' && p.url; })[0];
        return ig
            ? '<a class="cp-thumb js-stop" href="' + esc(ig.url) + '" target="_blank" rel="noopener" title="Lihat postingan di Instagram">' + img + '</a>'
            : '<span class="cp-thumb">' + img + '</span>';
    }

    function pilarLabel(p) {
        return p ? '<span title="Pilar konten">' + esc(p) + '</span>' : '';
    }

    // "2/5": done = Published (publish mode) or Review/Siap Publish/Published (production mode).
    // Cancelled and skipped items are not counted.
    function dayStat(rows, routines) {
        var doneSt = scheduleBy === 'tanggal_produksi' ? ['Review', 'Done', 'Published'] : ['Published'];
        var active = rows.filter(function (r) { return r.status !== 'Cancelled'; });
        var rt = (routines || []).filter(function (o) { return o.state !== 'skipped'; });
        var total = active.length + rt.length;
        if (!total) return '<span class="cp-day-stat"></span>';
        var done = active.filter(function (r) { return doneSt.indexOf(r.status) !== -1; }).length
            + rt.filter(function (o) { return o.state === 'posted'; }).length;
        return '<span class="cp-day-stat" title="' + (scheduleBy === 'tanggal_produksi' ? 'Sudah diproduksi / total' : 'Sudah published / total') + '">' + done + '/' + total + '</span>';
    }

    // Content of one day, in order of time (konten rutin has its own checklist above it)
    function dayItems(rows) {
        return rows.map(function (r) {
            return { t: scheduleBy === 'tanggal_publish' && r.tanggal_publish ? moment(r.tanggal_publish).format('HH:mm') : '', html: itemHtml(r) };
        }).sort(function (a, b) { return a.t < b.t ? -1 : (a.t > b.t ? 1 : 0); }).map(function (x) { return x.html; }).join('');
    }

    // hari penting of a day (from the Hari Penting calendar), under the day header
    function hpPills(list, key) {
        if (!list || !list.length) return '';
        return '<div class="cp-hp-list">' + list.map(function (h) {
            return '<button type="button" class="cp-hp" style="--hp:' + esc(h.color) + '" data-date="' + key + '" data-title="' + esc(h.title) + '" title="' + esc((h.kategori ? h.kategori + ' · ' : '') + (CAN_MANAGE ? 'Klik untuk menjadwalkan konten' : 'Hari penting')) + '">'
                + '<i class="fas fa-star"></i>' + esc(h.title) + '</button>';
        }).join('') + '</div>';
    }

    function renderBoard(grouped, routinesByDay, hariPenting) {
        hariPenting = hariPenting || {};
        rowsById = {};
        routineByKey = {};
        routinesByDay = routinesByDay || {};
        var html = '';
        for (var i = 0; i < 7; i++) {
            var d = weekStart.clone().add(i, 'days');
            var key = d.format('YYYY-MM-DD');
            var rows = grouped[key] || [];
            var routines = routinesByDay[key] || [];
            rows.forEach(function (r) { rowsById[r.id] = r; });
            routines.forEach(function (o) { routineByKey[o.key] = o; });
            var rutin = scheduleBy === 'tanggal_publish' ? routineBox(routines) : '';
            var isToday = d.isSame(moment(), 'day');
            var isPast = d.isBefore(moment(), 'day');
            html += '<div class="cp-day' + (isToday ? ' is-today' : '') + (isPast ? ' is-past' : '') + '" data-date="' + key + '">'
                + '<div class="cp-day-head">'
                + '<div class="cp-day-date" title="' + esc(W.dayTitle(d)) + '"><strong><span class="cp-day-long" style="color:inherit">' + W.HARI[d.day()] + '</span><span class="cp-day-short" style="color:inherit">' + W.HARI[d.day()].slice(0, 3) + '</span></strong>'
                + '<span class="cp-day-long">' + d.date() + ' ' + W.BULAN_PANJANG[d.month()] + '</span><span class="cp-day-short">' + d.date() + '</span></div>'
                + (isToday ? '<span class="cp-day-today">Hari ini</span>' : '')
                + dayStat(rows, scheduleBy === 'tanggal_publish' ? routines : [])
                + (CAN_MANAGE ? '<button type="button" class="cp-day-add" data-date="' + key + '" title="Jadwalkan konten di ' + W.dayTitle(d) + '" aria-label="Jadwalkan konten di ' + W.dayTitle(d) + '"><i class="fas fa-plus"></i></button>' : '')
                + '</div>' + hpPills(hariPenting[key], key) + rutin + '<div class="cp-day-list" data-date="' + key + '">'
                + (rows.length ? dayItems(rows) : (rutin ? '' : '<div class="cp-day-empty">Belum ada konten</div>'))
                + '</div></div>';
        }
        $('#weekBoard').html(html);
        enableDrag();
        renderDayNav();
        layoutSlider();
    }

    function scrollBoard(x, y) {
        var b = document.getElementById('weekBoard');
        try { b.scrollTo({ left: x, top: y, behavior: 'instant' }); } catch (e) { b.scrollLeft = x; b.scrollTop = y; }
    }
    // puts a day at the left edge of the slider, without the smooth scroll (nothing slides past on opening a week)
    function jumpToDay($day) {
        var x = $day && $day.length ? $day[0].offsetLeft : 0;
        scrollBoard(x, 0);
    }

    var lastBoardKey = null, hiddenFocus = null; // hiddenFocus: day to open on once the board is visible
    var firstBoard = @json($firstBoard); // this week without filters, came along with the page
    function loadBoard(opts) {
        opts = opts || {};
        var seq = ++boardSeq;
        var params = boardParams(), ready = null;
        if (firstBoard && JSON.stringify(params) === JSON.stringify(firstBoard.params)) ready = $.Deferred().resolve(firstBoard.resp);
        firstBoard = null; // only for opening the page
        if (!opts.silent && !ready) $('#weekBoard').css('opacity', .5);
        (ready || $.get(ROUTES.week, $.extend({ with_counts: 1 }, params))).done(function (resp) {
            if (seq !== boardSeq) return; // week/mode changed meanwhile
            if (resp && resp.counts) applyCounts(resp.counts);
            // the 20-second refresh only redraws when something changed (no flicker, hover / focus kept)
            var key = JSON.stringify([params, resp && resp.data, resp && resp.routines, resp && resp.hari_penting]);
            if (opts.silent && key === lastBoardKey) return;
            lastBoardKey = key;
            // a redraw keeps where the user was looking (sideways and down)
            var $board = $('#weekBoard');
            var keepX = $board.scrollLeft(), keepY = $board.scrollTop();
            renderBoard((resp && resp.data) || {}, (resp && resp.routines) || {}, (resp && resp.hari_penting) || {});
            if (opts.silent) {
                scrollBoard(keepX, keepY);
            }
            // another week opens on the asked day, on today, or on its Monday (not where the last week was left)
            if (opts.focusDay) {
                var $day = $board.find('.cp-day[data-date="' + opts.focusDay + '"]');
                if (!$board.is(':visible')) hiddenFocus = opts.focusDay;
                else if (!isPhoneWidth()) jumpToDay($day);
                else if ($day.length && opts.scrollPage) $('html, body').animate({ scrollTop: $day.offset().top - 70 }, 200);
                updateSlider();
            }
        }).fail(function () {
            if (seq === boardSeq) $('#weekBoard').html('<div class="wf-empty">Gagal memuat jadwal. Coba muat ulang halaman.</div>');
        }).always(function () {
            if (seq === boardSeq) $('#weekBoard').css('opacity', 1);
        });
    }

    // Drag a card to another day (with a mouse; on phones change the date in the form)
    function enableDrag() {
        if (!CAN_MANAGE || !HAS_MOUSE || !$.fn.sortable) return;
        $('#weekBoard .cp-day-list').sortable({
            connectWith: '#weekBoard .cp-day-list',
            items: '.cp-item:not(.is-published)', // published stays; konten rutin is not in this list
            placeholder: 'cp-item-placeholder',
            tolerance: 'pointer',
            start: function () { window._cpDragging = true; },
            stop: function () { window._cpDragging = false; },
            receive: function (event, ui) {
                var row = rowsById[ui.item.data('id')];
                var targetDate = $(this).data('date');
                if (!row || !targetDate) { loadBoard({ silent: true }); return; }
                var payload = {};
                if (scheduleBy === 'tanggal_produksi') {
                    payload.tanggal_produksi = targetDate;
                } else {
                    var time = row.tanggal_publish ? moment(row.tanggal_publish).format('HH:mm:ss') : '09:00:00';
                    payload.tanggal_publish = targetDate + ' ' + time;
                }
                $.post('/marketing/content-plan/' + row.id + '/inline-update', payload)
                    .done(function () { W.toast('Jadwal dipindah ke ' + W.date(targetDate)); loadBoard({ silent: true }); })
                    .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal memindahkan jadwal.'), 'error'); loadBoard({ silent: true }); });
            }
        });
    }

    $(document).on('click keydown', '#weekBoard .cp-item, #weekBoard .cp-rt-line', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        if ($(e.target).closest('.js-stop').length) return;
        e.preventDefault();
        if ($(this).hasClass('cp-rt-line')) { openRoutine($(this).data('routine')); return; }
        openPlan($(this).data('id'));
    });
    $(document).on('click', '#weekBoard .cp-day-add', function () { prepareNewPlan({ date: $(this).data('date') }); });
    // hari penting pill: schedule a content for that day with its name as the title
    $(document).on('click', '#weekBoard .cp-hp', function () {
        if (!CAN_MANAGE) { window.location.href = @json(url('/marketing/hari-penting')); return; }
        prepareNewPlan({ date: String($(this).data('date')), judul: String($(this).data('title')) });
    });

    // ---- day slider: N comfortable columns (from the board width), chips to jump
    // the board fills the window down to its bottom edge and scrolls inside; on phones the page scrolls
    function fitBoard() {
        var b = document.getElementById('weekBoard');
        if (!b) return;
        if (!b.offsetParent) return; // Ide Konten is open
        b.style.height = Math.max(360, window.innerHeight - (b.getBoundingClientRect().top + window.pageYOffset) - 16) + 'px';
        if (isPhoneWidth()) b.style.height = '';
    }
    function layoutSlider() {
        var b = document.getElementById('weekBoard');
        if (!b) return;
        $(b).toggleClass('is-week', density === 'week' && !isPhoneWidth()).removeClass('is-narrow');
        if (isPhoneWidth()) { b.style.removeProperty('--cp-col-w'); fitBoard(); return; }
        var w = b.clientWidth;
        if (w < 100) return; // board hidden (Ide Konten tab): measured again when Jadwal opens
        var week = density === 'week', gap = week ? 8 : 12;
        var n = week ? 7 : (w >= 1500 ? 4 : (w >= 1050 ? 3 : (w >= 640 ? 2 : 1)));
        var col = Math.floor((w - gap * (n - 1)) / n);
        if (week) col = Math.max(140, col); // a small window scrolls sideways instead of squeezing the cards
        b.style.setProperty('--cp-col-w', col + 'px');
        $(b).toggleClass('is-narrow', col < 180);
        $('#cpDayNav').toggleClass('is-idle', week && col * 7 + gap * 6 <= w + 1);
        fitBoard();
        updateSlider();
    }
    function updateSlider() {
        var b = document.getElementById('weekBoard');
        if (!b) return;
        var left = b.scrollLeft, right = left + b.clientWidth;
        $('#weekBoard .cp-day').each(function (i) {
            var mid = this.offsetLeft + this.offsetWidth / 2;
            $('#cpDayNav .cp-day-chip').eq(i).toggleClass('in-view', mid >= left && mid <= right);
        });
    }
    // days in view are marked
    function renderDayNav() {
        var html = '';
        for (var i = 0; i < 7; i++) {
            var d = weekStart.clone().add(i, 'days');
            html += '<button type="button" class="btn btn-outline-secondary cp-day-chip' + (d.isSame(moment(), 'day') ? ' is-today' : '') + '" data-index="' + i + '" title="' + esc(W.dayTitle(d)) + '">' + '<span class="d">' + W.HARI[d.day()].slice(0, 3) + '</span> <b>' + d.date() + '</b></button>';
        }
        $('#cpDayNav').html(html);
    }
    $('#cpDayNav').on('click', '.cp-day-chip', function () {
        var day = $('#weekBoard .cp-day').get(+$(this).data('index'));
        if (day) document.getElementById('weekBoard').scrollTo({ left: day.offsetLeft, behavior: 'smooth' });
    });
    var sliderTick = null;
    $('#weekBoard').on('scroll', function () {
        if (sliderTick) return;
        sliderTick = requestAnimationFrame(function () { sliderTick = null; updateSlider(); });
    });
    $('#schedule-tab').on('shown.bs.tab', function () {
        layoutSlider();
        if (hiddenFocus && !isPhoneWidth()) jumpToDay($('#weekBoard .cp-day[data-date="' + hiddenFocus + '"]'));
        hiddenFocus = null;
        updateSlider();
        loadBoard({ silent: true });
    });
    // the second line belongs to Jadwal only
    $('#cpMainTabs').on('shown.bs.tab', '.pk-tab', function () {
        $('.js-schedule-only').toggle(this.id === 'schedule-tab');
        $('.js-not-idea').toggle(this.id !== 'idea-tab');
        // a refresh stays on the same tab
        var tab = { 'idea-tab': 'ide', 'analytics-tab': 'analitik' }[this.id];
        window.history.replaceState(null, '', window.location.pathname + (tab ? '?tab=' + tab : ''));
    });
    function showTab(name) { $({ ide: '#idea-tab', analitik: '#analytics-tab' }[name]).tab('show'); }
    var sliderResize = null;
    $(window).on('resize', function () { clearTimeout(sliderResize); sliderResize = setTimeout(layoutSlider, 150); });

    // ---- view: full cards in wide columns, or the 7 days at once (remembered in this browser; phones have one list)
    var density = 'full';
    try { density = localStorage.getItem('cp_view') || 'full'; } catch (e) {}
    function applyDensity() {
        $('#cpDensity .dropdown-item').each(function () { $(this).attr('aria-checked', $(this).data('density') === density); });
        layoutSlider();
    }
    $('#cpDensity').on('click', '.dropdown-item', function () {
        density = $(this).data('density');
        try { localStorage.setItem('cp_view', density); } catch (e) {}
        applyDensity();
        jumpToDay($('#weekBoard .cp-day.is-today'));
        updateSlider();
    });
    applyDensity();

    // ---- mode, week navigation, "Tugas Saya"
    function updateModeUi() {
        $('#cpMode button').each(function () { $(this).attr('aria-checked', $(this).data('mode') === scheduleBy); });
        // the unusual order stays readable on the button
        var prod = scheduleBy === 'tanggal_produksi';
        $('#cpViewLabel').text(prod ? 'Deadline produksi' : 'Atur');
        $('#cpViewBtn').toggleClass('is-on', prod);
    }
    $('#cpMode button').on('click', function () {
        scheduleBy = $(this).data('mode');
        updateModeUi();
        loadBoard();
    });

    $('#btnMine').on('click', function () {
        onlyMine = !onlyMine;
        try { localStorage.setItem('cp_only_mine', onlyMine ? '1' : '0'); } catch (e) {}
        updateMine();
        loadBoard();
    });

    // "19 – 25 Okt 2026" (or "28 Sep – 4 Okt 2026" across months); click it to pick any date
    function updateWeekLabel() {
        var end = weekEnd();
        var label = weekStart.month() === end.month()
            ? weekStart.date() + ' – ' + end.date() + ' ' + W.BULAN[end.month()] + ' ' + end.year()
            : weekStart.date() + ' ' + W.BULAN[weekStart.month()] + ' – ' + end.date() + ' ' + W.BULAN[end.month()] + ' ' + end.year();
        $('#cpWeekLabel').text(label);
        $('#cpWeekDate').val(weekStart.format('YYYY-MM-DD'));
        $('#btnThisWeek').toggle(!weekStart.isSame(moment().startOf('isoWeek'), 'day'));
    }
    // exact: open on that very day (date picker, search result, "Hari ini"); otherwise today when it is in the week, else Monday
    function goToWeek(day, exact) {
        weekStart = moment(day).startOf('isoWeek');
        updateWeekLabel();
        var focus = exact ? moment(day) : (weekStart.isSame(moment(), 'isoWeek') ? moment() : weekStart);
        loadBoard({ focusDay: focus.format('YYYY-MM-DD'), scrollPage: !!exact });
    }
    $('#btnWeekLabel').on('click', function () {
        var input = document.getElementById('cpWeekDate');
        try { if (input.showPicker) { input.showPicker(); return; } } catch (e) {}
        input.focus(); input.click();
    });
    $('#cpWeekDate').on('change', function () { if (this.value) goToWeek(this.value, true); });
    $('#btnPrevWeek').on('click', function () { goToWeek(weekStart.clone().subtract(7, 'days')); });
    $('#btnNextWeek').on('click', function () { goToWeek(weekStart.clone().add(7, 'days')); });
    $('#btnThisWeek').on('click', function () { goToWeek(moment(), true); });

    // ---- search: typing filters this week's board and lists the matches of all weeks under the box;
    // a result jumps to its week and opens the content. "#123" finds content number 123.
    var searchTimer = null, searchSeq = 0;
    function searchUsable(q) { return q.length >= 2 || /^#?\d+$/.test(q); }
    function highlight(text, q) {
        var html = esc(text || '(tanpa judul)');
        q.replace(/^#/, '').split(/\s+/).filter(Boolean).forEach(function (w) {
            var safe = esc(w).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            html = html.replace(new RegExp('(' + safe + ')(?![^<]*>)', 'ig'), '<mark>$1</mark>');
        });
        return html;
    }
    function renderSearch(resp, q) {
        var rows = (resp && resp.data) || [], routines = (resp && resp.routines) || [];
        var out = '';
        if (routines.length) {
            out += '<div class="cp-search-head">Konten rutin</div>' + routines.map(function (r) {
                return '<button type="button" class="cp-search-item" data-routine="' + r.id + '">'
                    + '<div class="t"><i class="fas fa-redo-alt cp-rt-ico mr-1"></i>' + highlight(r.judul, q) + '</div>'
                    + '<div class="m"><span>' + esc(r.days) + ' · ' + esc(r.time) + '</span>' + (r.brand ? '<span>' + esc(r.brand) + '</span>' : '')
                    + (!r.active ? '<span class="wf-pill st-gray">Nonaktif</span>' : '') + '</div></button>';
            }).join('');
        }
        if (rows.length) {
            out += '<div class="cp-search-head">Konten' + (rows.length >= 30 ? ' (30 terbaru, perjelas kata kunci)' : ' (' + rows.length + ')') + '</div>' + rows.map(function (it) {
                return '<button type="button" class="cp-search-item" data-id="' + it.id + '" data-date="' + esc(it.date || '') + '">'
                    + '<div class="t">' + highlight(it.judul, q) + '</div>'
                    + '<div class="m"><span>' + esc(it.day) + (it.time ? ' · ' + esc(it.time) : '') + '</span>' + planPill(it.status)
                    + (it.brand ? '<span>' + esc(it.brand) + '</span>' : '')
                    + (it.assigned ? '<span><i class="far fa-user mr-1"></i>' + esc(it.assigned) + '</span>' : '') + '</div></button>';
            }).join('');
        }
        var designs = (resp && resp.designs) || [];
        if (designs.length) {
            out += '<div class="cp-search-head">Request Desain (belum ada di Content Plan)</div>' + designs.map(function (d) {
                return '<button type="button" class="cp-search-item" data-design="' + d.id + '">'
                    + '<div class="t"><i class="fas fa-palette mr-1 text-muted"></i>' + highlight(d.judul, q) + '</div>'
                    + '<div class="m"><span>' + esc(d.jenis) + (d.deadline ? ' · deadline ' + esc(d.deadline) : '') + '</span>'
                    + W.pill('design', d.status, d.status)
                    + (d.designer ? '<span><i class="far fa-user mr-1"></i>' + esc(d.designer) + '</span>' : '') + '</div></button>';
            }).join('');
        }
        if (!out) {
            out = '<div class="cp-search-empty">Tidak ada konten dengan judul “' + esc(q) + '”'
                + (brandFilter || onlyMine ? '<br><span class="small">Filter klinik / Tugas saya sedang aktif</span>' : '') + '</div>';
        }
        $('#cpSearchDrop').html(out).show();
    }
    function runSearch() {
        var q = $.trim($('#cpSearchInput').val());
        var usable = searchUsable(q);
        $('#cpSearchClear').toggle(q !== '');
        $('#cpSearch').toggleClass('is-active', usable);
        if ((usable ? q : '') !== searchQ) {
            searchQ = usable ? q : '';
            loadBoard();
        }
        if (!usable) { $('#cpSearchDrop').hide().empty(); return; }
        var seq = ++searchSeq;
        $.getJSON(ROUTES.search, filterParams({ q: q, schedule_by: scheduleBy })).done(function (resp) {
            if (seq === searchSeq) renderSearch(resp, q);
        });
    }
    function clearSearch() {
        $('#cpSearchInput').val('');
        runSearch();
    }
    $('#cpSearchInput').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(runSearch, 300);
    }).on('focus', function () {
        $('#cpSearch').addClass('is-open'); // phones: the box takes the whole line
        if (searchQ && $('#cpSearchDrop').children().length) $('#cpSearchDrop').show();
    }).on('keydown', function (e) {
        var $items = $('#cpSearchDrop .cp-search-item'), $cur = $items.filter('.is-focus'), i = $items.index($cur);
        if (e.key === 'Escape') {
            if ($('#cpSearchDrop').is(':visible')) $('#cpSearchDrop').hide(); else clearSearch();
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!$items.length) return;
            $('#cpSearchDrop').show();
            i = e.key === 'ArrowDown' ? Math.min(i + 1, $items.length - 1) : Math.max(i - 1, 0);
            $items.removeClass('is-focus').eq(i).addClass('is-focus')[0].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(searchTimer);
            if ($cur.length) $cur.trigger('click');
            else if ($items.length === 1) $items.trigger('click');
            else runSearch();
        }
    });
    $('#cpSearchClear').on('click', function () { clearSearch(); $('#cpSearchInput').trigger('focus'); });
    $('#cpSearchDrop').on('click', '.cp-search-item', function () {
        var $it = $(this);
        $('#cpSearchDrop').hide();
        if ($it.data('routine')) { openRoutine($it.data('routine')); return; }
        if ($it.data('design')) { window.open(ROUTES.designPage + '?open=' + $it.data('design'), '_blank'); return; }
        var date = String($it.data('date') || '');
        if (date && !moment(date).isSame(weekStart, 'isoWeek')) goToWeek(date, true);
        openPlan($it.data('id'));
    });
    $(document).on('mousedown', function (e) {
        if ($(e.target).closest('#cpSearch').length) return;
        $('#cpSearchDrop').hide();
        $('#cpSearch').removeClass('is-open');
    }).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K') && $('#scheduleTab').is(':visible')) {
            e.preventDefault();
            $('#cpSearchInput').trigger('focus').trigger('select');
        }
    });

    // ---- konten terlewat (all weeks)
    // "Perlu perhatian" counters (sent with every board load)
    function applyCounts(c) {
        var late = c.terlewat || 0, noLink = c.tanpa_link || 0;
        $('#stat_terlewat').text(late);
        $('#btnOverdue').toggle(late > 0);
        $('#stat_nolink').text(noLink);
        $('#btnNoLink').toggle(CAN_MANAGE && noLink > 0);
        // the Ide tab with a filter on counts its own ideas
        if (c.ide && !ideasFiltered()) showIdeaStats(c.ide);
    }
    // Published on Instagram without a post link: open the list, each opens the content to add the link
    $('#btnNoLink').on('click', function () {
        $.getJSON(ROUTES.statusList, filterParams({ status: 'tanpa_link' })).done(function (r) {
            var rows = (r && r.data) || [];
            $('#overdueTitle').text('Belum ada link Instagram (' + rows.length + ')');
            $('#overdueList').html('<div class="wf-muted small">Konten ini sudah Published di Instagram, tapi link postingannya belum diisi atau bukan link postingan, jadi views &amp; insight-nya tidak terlacak. Buka kontennya lalu isi <strong>Link publikasi Instagram</strong> (Bagikan → Salin link).</div>'
                + rows.map(function (it) {
                    return '<div class="wf-card is-clickable js-open-plan" tabindex="0" data-id="' + it.id + '">'
                        + '<div class="d-flex justify-content-between flex-wrap" style="gap:6px"><span class="wf-meta">' + esc(it.day) + ' · ' + esc(it.time) + '</span>' + planPill(it.status) + '</div>'
                        + '<div class="wf-card-title mt-1">' + esc(it.judul) + '</div>'
                        + '<div class="wf-meta mt-1">' + (it.link ? '<i class="fas fa-unlink mr-1"></i>Link tidak valid: ' + esc(it.link) : '<i class="fas fa-unlink mr-1"></i>Belum ada link Instagram')
                        + (it.assigned ? ' · ' + esc(it.assigned) : '') + '</div></div>';
                }).join(''));
            $('#overdueModal').modal('show');
        });
    });
    $('#btnOverdue').on('click', function () {
        $.getJSON(ROUTES.statusList, filterParams({ status: 'terlewat', schedule_by: scheduleBy })).done(function (r) {
            var rows = (r && r.data) || [];
            $('#overdueTitle').text('Konten terlewat (' + rows.length + ')' + (scheduleBy === 'tanggal_produksi' ? ' · deadline produksi' : ' · jadwal publish'));
            $('#overdueList').html(rows.length ? rows.map(function (it) {
                if (it.type === 'routine') {
                    return '<div class="wf-card is-clickable js-open-routine" tabindex="0" data-routine="' + it.routine_id + '">'
                        + '<div class="d-flex justify-content-between flex-wrap" style="gap:6px"><span class="wf-meta">' + esc(it.day) + ' · ' + esc(it.time) + '</span><span class="wf-pill st-red">Belum diupload</span></div>'
                        + '<div class="wf-card-title mt-1"><i class="fas fa-redo-alt cp-rt-ico mr-1"></i>' + esc(it.judul) + '</div>'
                        + '<div class="wf-meta mt-1">Konten rutin · ' + (it.assigned ? '<i class="fas fa-user mr-1"></i>' + esc(it.assigned) : 'Semua tim') + '</div>'
                        + '</div>';
                }
                return '<div class="wf-card is-clickable js-open-plan" tabindex="0" data-id="' + it.id + '" data-publish="' + esc(it.tanggal_publish || '') + '" data-produksi="' + esc(it.tanggal_produksi || '') + '">'
                    + '<div class="d-flex justify-content-between flex-wrap" style="gap:6px"><span class="wf-meta">' + esc(it.day) + (it.time ? ' · ' + esc(it.time) : '') + '</span>' + planPill(it.status) + '</div>'
                    + '<div class="wf-card-title mt-1">' + esc(it.judul) + '</div>'
                    + '<div class="d-flex justify-content-between align-items-center flex-wrap mt-1" style="gap:6px">'
                    + '<div class="wf-meta">' + (it.assigned ? '<i class="fas fa-user mr-1"></i>' + esc(it.assigned) : 'Belum ada PIC') + (it.brand ? ' · ' + esc(it.brand) : '') + '</div>'
                    + (CAN_MANAGE ? '<button type="button" class="cp-act js-resched-open"><i class="far fa-calendar-alt"></i> Jadwalkan ulang</button>' : '')
                    + '</div><div class="cp-resched" style="display:none"></div>'
                    + '</div>';
            }).join('') : '<div class="wf-empty"><i class="fas fa-check-circle fa-2x mb-2 d-block"></i>Tidak ada konten terlewat.</div>');
            $('#overdueModal').modal('show');
        });
    });

    // ---- Jadwalkan ulang (terlewat list): new date (+ time on the publish calendar) right in the list
    function setOverdueTitleCount() {
        var n = $('#overdueList .wf-card').length;
        $('#overdueTitle').text($('#overdueTitle').text().replace(/\(\d+\)/, '(' + n + ')'));
        if (!n) $('#overdueList').html('<div class="wf-empty"><i class="fas fa-check-circle fa-2x mb-2 d-block"></i>Tidak ada konten terlewat.</div>');
    }
    $(document).on('click', '#overdueList .js-resched-open', function () {
        var $card = $(this).closest('.wf-card'), $box = $card.find('.cp-resched');
        if ($box.is(':visible')) { $box.slideUp(120); return; }
        var publish = scheduleBy === 'tanggal_publish';
        var orig = String($card.data('publish') || '');
        var time = orig ? orig.slice(11, 16) : '09:00';
        // default: the first moment from now with the same time (today when that time is still ahead, else tomorrow)
        var day = publish
            ? (moment(moment().format('YYYY-MM-DD') + ' ' + time).isAfter(moment()) ? moment() : moment().add(1, 'day'))
            : moment();
        $box.html('<div class="cp-resched-row">'
            + '<label>' + (publish ? 'Tayang baru' : 'Deadline produksi baru') + '</label>'
            + '<input type="date" class="form-control form-control-sm js-resched-date" value="' + day.format('YYYY-MM-DD') + '" min="' + moment().format('YYYY-MM-DD') + '">'
            + (publish ? '<input type="time" class="form-control form-control-sm js-resched-time" value="' + esc(time) + '">' : '')
            + '<button type="button" class="btn btn-primary btn-sm js-resched-save"><i class="fas fa-check mr-1"></i>Simpan</button>'
            + '</div>'
            + (!publish && orig ? '<div class="wf-meta mt-1">Tayang: ' + esc(W.date(orig.replace(' ', 'T'), { time: true })) + '</div>' : ''))
            .slideDown(120);
        $box.find('.js-resched-date').trigger('focus');
    });
    $(document).on('click', '#overdueList .js-resched-save', function () {
        var $btn = $(this), $card = $btn.closest('.wf-card');
        var publish = scheduleBy === 'tanggal_publish';
        var date = $card.find('.js-resched-date').val();
        var time = publish ? ($card.find('.js-resched-time').val() || '09:00') : '';
        if (!date || (publish && !time)) { Swal.fire('Belum lengkap', 'Isi tanggal' + (publish ? ' dan jam' : '') + ' baru.', 'warning'); return; }
        var when = moment(date + (publish ? ' ' + time : ''), publish ? 'YYYY-MM-DD HH:mm' : 'YYYY-MM-DD');
        if (publish ? !when.isAfter(moment()) : when.isBefore(moment(), 'day')) {
            Swal.fire('Jadwal masih lewat', publish ? 'Pilih tanggal & jam yang belum lewat.' : 'Pilih hari ini atau setelahnya.', 'warning');
            return;
        }
        var orig = String($card.data('publish') || '');
        if (!publish && orig && when.isAfter(moment(orig.slice(0, 10)), 'day')) {
            Swal.fire('Melewati hari tayang', 'Deadline produksi tidak boleh setelah tanggal tayang (' + W.date(orig.slice(0, 10)) + '). Jadwalkan ulang di mode "Tgl publish" bila tayangnya ikut mundur.', 'warning');
            return;
        }
        var payload = publish ? { tanggal_publish: date + ' ' + time + ':00' } : { tanggal_produksi: date };
        $btn.prop('disabled', true);
        $.post('/marketing/content-plan/' + $card.data('id') + '/inline-update', payload)
            .done(function () {
                W.toast('Dijadwalkan ulang ke ' + W.date(publish ? date + 'T' + time : date, publish ? { time: true } : {}));
                $card.slideUp(150, function () { $card.remove(); setOverdueTitleCount(); });
                loadBoard({ silent: true });
            })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menjadwalkan ulang.'), 'error'); $btn.prop('disabled', false); });
    });
    $(document).on('keydown', '#overdueList .cp-resched input', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $(this).closest('.cp-resched').find('.js-resched-save').trigger('click'); }
    });
    $(document).on('click', '#overdueList .js-open-plan', function (e) {
        if ($(e.target).closest('.js-resched-open, .cp-resched').length) return;
        var id = $(this).data('id');
        $('#overdueModal').one('hidden.bs.modal', function () { openPlan(id); }).modal('hide');
    });
    $(document).on('click', '#overdueList .js-open-routine', function () {
        var id = $(this).data('routine');
        $('#overdueModal').one('hidden.bs.modal', function () { openRoutine(id); }).modal('hide');
    });

    // =================================================================== PLAN MODAL
    var $planModal = $('#contentPlanModal');
    var $planForm = $('#contentPlanForm');
    var currentPlan = null;

    // Brand pickers show the clinic logo next to each option
    function brandOptionTemplate(opt) {
        if (!opt.id) return opt.text;
        return $('<span class="cp-brand-opt">' + brandLogo(opt.id) + '<span>' + esc(opt.text) + '</span></span>');
    }
    function select2Options($el, $parent) {
        var o = { dropdownParent: $parent, width: '100%', placeholder: $el.data('placeholder') || '', allowClear: !!$el.data('allow-clear') };
        if ($el.is('#campaign_id')) o.language = { noResults: function () { return ($('#brand').val() || []).length ? 'Tidak ada campaign untuk klinik ini' : 'Pilih klinik dulu'; } };
        if ($el.is('#brand, #cl_brand')) { o.templateResult = brandOptionTemplate; o.templateSelection = brandOptionTemplate; }
        return o;
    }
    // Older rows may hold a brand that is no longer offered (e.g. "dr Fika"): add it so editing keeps it
    function setBrands($select, values) {
        (values || []).forEach(function (v) {
            if (v && !$select.find('option').filter(function () { return this.value === v; }).length) $select.append(new Option(v, v));
        });
        $select.val(values || []).trigger('change.select2');
    }

    $('.cp-select2').each(function () {
        if (!$.fn.select2) return;
        $(this).select2(select2Options($(this), $planModal));
    });

    /**
     * Klinik, platform and jenis konten as tappable buttons (logos) instead of dropdowns.
     * The hidden <select multiple> stays the source of truth (form data, validation, .val()):
     * a tap toggles its option; any change of the select (also .trigger('change.select2')) redraws the buttons.
     */
    var JENIS_ICONS = { Feed: 'far fa-image', Story: 'far fa-clock', Reels: 'fas fa-film', Artikel: 'far fa-file-alt', Other: 'fas fa-ellipsis-h' };
    function chipIcon(selectId, value) {
        if (/days$/.test(selectId)) return '';
        if (/brand$/.test(selectId)) return brandLogo(value);
        if (/platform$/.test(selectId)) return '<span class="cp-chip-ico">' + platformGlyph(value) + '</span>';
        return '<i class="' + (JENIS_ICONS[value] || 'fas fa-tag') + '"></i>';
    }
    function renderChipPicker($select) {
        var $box = $select.next('.cp-chips');
        if (!$box.length) $box = $('<div class="cp-chips" role="group"></div>').attr('aria-label', $select.data('placeholder') || '').insertAfter($select);
        var selected = $select.val() || [];
        var disabled = $select.prop('disabled');
        $box.toggleClass('is-disabled', disabled).html($select.find('option').map(function () {
            var on = selected.indexOf(this.value) !== -1;
            var label = /brand$/.test($select.attr('id')) && BRAND_META[this.value] ? BRAND_META[this.value].label : $(this).text();
            return '<button type="button" class="cp-chip-opt' + (on ? ' is-on' : '') + '" data-value="' + esc(this.value) + '" aria-pressed="' + on + '"' + (disabled ? ' disabled' : '') + '>'
                + chipIcon($select.attr('id'), this.value) + '<span>' + esc(label) + '</span>'
                + (on ? '<i class="fas fa-check cp-chip-check"></i>' : '') + '</button>';
        }).get().join(''));
    }
    $('.js-chip-picker').each(function () {
        var $select = $(this);
        renderChipPicker($select);
        $select.on('change change.select2', function () { renderChipPicker($select); });
    });
    $(document).on('click', '.cp-chips .cp-chip-opt', function () {
        var $select = $(this).closest('.cp-chips').prev('select');
        var opt = $select.find('option').filter(function (i, o) { return o.value === String($(this).data('value')); }.bind(this))[0];
        if (!opt || $select.prop('disabled')) return;
        opt.selected = !opt.selected;
        $select.trigger('change'); // redraws the buttons + e.g. the link publikasi inputs for platforms
    });

    /**
     * Unsaved work in a form window. clean() = "what is on screen now is saved"; closing the window with
     * other values asks first. extra(): state outside the plain fields (editor text, picked images).
     */
    var guards = [];
    function formGuard($modal, $form, extra) {
        var base = null, skip = false;
        function snap() {
            var out = [];
            $form.find('input, textarea, select').each(function () {
                var key = this.name || this.id;
                if (!key || key === 'files' || $(this).closest('.note-editor, .select2-container').length || this.id === 'cb_isi_konten') return;
                var v = this.type === 'checkbox' ? (this.checked ? '1' : '')
                    : this.type === 'file' ? Array.from(this.files || []).map(function (f) { return f.name + f.size; }).join('|')
                    : [].concat($(this).val() || []).join('|');
                if (v !== '') out.push(key + '=' + v);
            });
            return out.join('\n') + (extra ? '\n' + extra() : '');
        }
        var g = {
            clean: function () { base = snap(); },
            dirty: function () { return CAN_MANAGE && base !== null && $modal.hasClass('show') && snap() !== base; },
            /** Runs fn right away, or after "Buang perubahan". */
            ask: function (fn) {
                if (!g.dirty()) { fn(); return; }
                Swal.fire({
                    title: 'Perubahan belum disimpan', text: 'Isian yang baru diubah akan hilang.', icon: 'warning',
                    // the safe choice is the main button; Esc or a click beside the dialog also keeps the work
                    showCancelButton: true, confirmButtonText: 'Lanjut mengisi', cancelButtonText: 'Buang perubahan', reverseButtons: true
                }).then(function (res) { if (res.dismiss === Swal.DismissReason.cancel) { g.clean(); fn(); } });
            },
            /** Close without asking (saved / deleted). */
            close: function () { skip = true; $modal.modal('hide'); }
        };
        $modal.on('hide.bs.modal', function (e) {
            if (e.target !== this) return;
            if (skip || !g.dirty()) { skip = false; return; }
            e.preventDefault();
            g.ask(function () { g.close(); });
        }).on('hidden.bs.modal', function (e) { if (e.target === this) { base = null; skip = false; } });
        guards.push(g);
        return g;
    }
    function anyDirty() { return guards.some(function (g) { return g.dirty(); }); }
    window.addEventListener('beforeunload', function (e) { if (anyDirty()) { e.preventDefault(); e.returnValue = ''; } });
    // a window closed on top of another one (e.g. the editor's link window) must not unlock the page behind it
    $(document).on('hidden.bs.modal', '.modal', function () { if ($('.modal.show').length) $('body').addClass('modal-open'); });

    var planGuard = formGuard($planModal, $planForm, function () {
        var html = briefHtml();
        return [isEmptyHtml(html) ? '' : html, briefFiles ? briefFiles.files.length : 0, briefRemoved.join('|')].join('\n');
    });

    function setPlanReadOnly(readOnly) {
        $planForm.find('input, textarea, select').not('[type=hidden]').prop('disabled', readOnly);
        $planModal.find('.js-chip-picker').trigger('change.select2'); // redraw buttons as (not) clickable
        $planModal.find('.btn-save-plan, #cb_drop_area, #cr_new_btn').toggle(!readOnly);
    }

    function resetPlanModal() {
        currentPlan = null;
        $planForm[0].reset();
        $planForm.attr('data-action', 'store').attr('data-id', '');
        $planForm.find('input[name="content_list_id"], input[name="design_request_id"]').val('');
        $planModal.find('.cp-select2').val(null).trigger('change.select2');
        $('#campaignNote').prop('hidden', true);
        fillWho(null);
        $planModal.find('.js-chip-picker').val([]).trigger('change.select2');
        $('#link_publikasi_wrapper').empty();
        $('#cpModalStatus').empty();
        $('#cpWorkflow').hide();
        $('.cp-saved-only').hide();
        $('.btn-delete-plan').hide();
        showPlanTab('detail');
        resetBrief();
        resetReport(null);
        $('#cpTimeline').empty();
        showPlanSide(false);
        $('#cpDesignList').empty();
        $('#cpDesignCount').hide();
        setPlanReadOnly(!CAN_MANAGE);
        clearSection();
        setWizard(0);
    }

    // Switch modal tabs instantly: chained .tab('show') calls overlap their fade and leave two panes visible
    function showPlanTab(name) {
        $('#cpTabs .nav-link').removeClass('active').attr('aria-selected', 'false');
        $('#tab-' + name + '-tab').addClass('active').attr('aria-selected', 'true');
        $planModal.find('.tab-content:first > .tab-pane').removeClass('active show');
        $('#tab-' + name).addClass('active show');
        if (name === 'brief') initEditor(); // the brief is opened from here, not by a click on its tab
    }

    // ---- new content = 3 steps (Dasar required; Penugasan & Brief optional). 0 = editing: all fields + tabs.
    var wizardStep = 0;
    function setWizard(step) {
        wizardStep = step;
        var on = step > 0;
        $planModal.toggleClass('is-wizard', on);
        $('#cpWizard').toggle(on);
        $('#cpTabs').toggle(!on);
        // a short step-by-step form reads better in a medium modal; saved content uses the wide one
        $planModal.find('.modal-dialog').toggleClass('modal-xl', !on).toggleClass('modal-lg', on);
        if (on) showGroups(step === 2 ? ['2'] : ['1']);
        else showGroups(['1', '2', 'caption', 'links']);
        $('#cpPrevStep').toggle(on && step > 1);
        $('#cpNextStep').toggle(on && step < 3).find('.js-next-label').text(step === 1 ? 'Lanjut: Penugasan' : 'Lanjut: Brief');
        $('#cpCloseBtn').text(on ? 'Batal' : 'Tutup');
        $planModal.find('.btn-save-plan')
            .toggleClass('btn-primary', !on || step === 3)
            .toggleClass('btn-outline-primary', on && step < 3)
            .find('.js-save-label').text(on && step < 3 ? 'Simpan sekarang' : 'Simpan');
        if (!on) return;
        if (currentPlan) {
            // finishing the preparation of saved content: same steps, without the full-view extras
            $('#cpWorkflow').hide();
            showPlanSide(false);
            $('.btn-delete-plan').hide();
            $('#contentPlanModalLabel').text('Persiapan konten #' + currentPlan.id);
        }
        $('#cpWizard .cp-wizard-step').each(function () {
            var s = +$(this).data('step');
            // saved content: a step is done when its data is there, not only when it lies behind us
            var done = s < step || (currentPlan && (s === 1 || (s === 2 && currentPlan.assigned_to) || (s === 3 && currentPlan.has_brief)));
            $(this).toggleClass('is-active', s === step).toggleClass('is-done', !!done && s !== step)
                .find('.dot').html(done && s !== step ? '<i class="fas fa-check"></i>' : s);
        });
        showPlanTab(step === 3 ? 'brief' : 'detail');
    }

    /**
     * Saved content opens one part at a time instead of one big form: the summary ("Ringkasan") with a box
     * per part, or a single part (Dasar, Penugasan, Brief, …) with its own Simpan. The form underneath stays
     * one form (every field is sent on save); only the part on screen changes.
     * The step-by-step form is only for new content.
     */
    var SECTIONS = {
        ringkasan: { label: 'Ringkasan', tab: 'summary' },
        dasar: { label: 'Informasi dasar', icon: 'fas fa-info-circle', tab: 'detail', groups: ['1'], edit: true },
        penugasan: { label: 'Penugasan & PIC', icon: 'fas fa-user-cog', tab: 'detail', groups: ['2'], edit: true },
        brief: { label: 'Brief', icon: 'far fa-file-alt', tab: 'brief', edit: true },
        caption: { label: 'Caption & aset', icon: 'far fa-comment-alt', tab: 'detail', groups: ['caption'], edit: true },
        publikasi: { label: 'Link publikasi', icon: 'fas fa-link', tab: 'detail', groups: ['links'], edit: true },
        desain: { label: 'Desain', icon: 'fas fa-pen-nib', tab: 'design' },
        report: { label: 'Insight & report', icon: 'fas fa-chart-line', tab: 'report', edit: true }, // edit: only with non-Instagram platforms
        riwayat: { label: 'Riwayat', icon: 'fas fa-history', side: true }
    };
    var currentSection = null, sectionFromSummary = false;

    function setSection(name) {
        var s = SECTIONS[name] || SECTIONS.ringkasan;
        currentSection = SECTIONS[name] ? name : 'ringkasan';
        $planModal.addClass('is-section');
        $('#cpWizard, #cpTabs, #cpPrevStep, #cpNextStep').hide();
        $planModal.find('.modal-dialog').removeClass('modal-xl').addClass('modal-lg');
        $('#cpWorkflow').toggle(currentSection === 'ringkasan' && !!currentPlan);
        if (s.side) {
            $('#cpMain').hide();
            $('#cpSide').show().removeClass('col-lg-4').addClass('col-12');
        } else {
            $('#cpMain').show().removeClass('col-lg-8');
            $('#cpSide').hide();
            showPlanTab(s.tab);
            if (s.groups) showGroups(s.groups);
        }
        $('#contentPlanModalLabel').text(currentPlan ? (currentSection === 'ringkasan' ? 'Konten #' + currentPlan.id : s.label) : s.label);
        $('#cpBackSummary').toggle(currentSection !== 'ringkasan');
        // Insight & report of an Instagram-only content: numbers come in by themselves, nothing to save
        var editable = !!s.edit && CAN_MANAGE && (currentSection !== 'report' || applyReportMode());
        $planModal.find('.btn-save-plan').toggle(editable).removeClass('btn-outline-primary').addClass('btn-primary')
            .find('.js-save-label').text('Simpan');
        $('.btn-delete-plan').toggle(currentSection === 'ringkasan' && CAN_MANAGE);
        $('#cpCloseBtn').text('Tutup');
        $planModal.find('.modal-body').scrollTop(0);
        if (currentSection === 'penugasan') showDesignerLoad();
        if (currentSection === 'dasar') showBestTime();
        if (currentSection === 'ringkasan') showCurrentStep();
    }
    function clearSection() {
        currentSection = null;
        sectionFromSummary = false;
        $planModal.removeClass('is-section');
        $('#cpMain').show();
        $('#cpSide').removeClass('col-12').addClass('col-lg-4');
        $('#cpBackSummary').hide();
        $planModal.find('.btn-save-plan').show();
    }
    $('#cpBackSummary').on('click', function () {
        var changed = planGuard.dirty(), id = currentPlan && currentPlan.id;
        planGuard.ask(function () {
            sectionFromSummary = false;
            // thrown-away edits: load the saved content again, so they are not sent along with a later save
            if (changed && id) openPlan(id, false, { section: 'ringkasan' }); else setSection('ringkasan');
        });
    });
    $(document).on('click', '#cpSummary .js-section', function () {
        sectionFromSummary = true;
        openSectionNow($(this).data('section'));
    });
    function openSectionNow(name) {
        setSection(name);
        if (name === 'brief') focusHeadline();
    }

    // Brief: cursor in the headline (no highlight, no dropdown opening by itself)
    function focusHeadline() {
        if (!CAN_MANAGE) return;
        var go = function () { $('#cb_headline').trigger('focus'); };
        if ($planModal.hasClass('show')) setTimeout(go, 60);
        else $planModal.one('shown.bs.modal', go);
    }
    function focusSection(step) { openSectionNow(step === 3 ? 'brief' : 'penugasan'); }

    // inside the summary (preparation checklist)
    $(document).on('click', '#cpWorkflowActions .js-prep', function () { sectionFromSummary = true; focusSection(+$(this).data('step')); });

    // which parts a content has at its stage
    function sectionsFor(p) {
        var produced = ['Produksi', 'Review', 'Revisi', 'Done', 'Published'].indexOf(p.status) !== -1;
        var list = ['dasar', 'penugasan', 'brief'];
        if (produced) list.push('caption');
        if (p.status === 'Done' || p.status === 'Published') list.push('publikasi');
        if (p.design_job || (p.design_requests || []).length) list.push('desain');
        if (p.status === 'Published') list.push('report');
        list.push('riwayat');
        return list;
    }

    function optionText(sel, value) {
        return value ? $(sel).find('option').filter(function () { return this.value === String(value); }).first().text() : '';
    }
    function plain(html, max) {
        var t = $('<div>').html(html || '').text().replace(/\s+/g, ' ').trim();
        return max && t.length > max ? t.slice(0, max) + '…' : t;
    }

    // Ringkasan: one box per part, read-only, each with its own button
    function renderSummary(p) {
        var row = function (label, value) { return '<div class="cp-sum-row"><span>' + label + '</span><div>' + (value || '<span class="wf-muted">–</span>') + '</div></div>'; };
        var box = function (key, body, cta) {
            var s = SECTIONS[key];
            return '<div class="cp-sum-box"><div class="cp-sum-head"><i class="' + s.icon + '"></i><strong>' + esc(s.label) + '</strong>'
                + '<button type="button" class="btn btn-sm btn-light ml-auto js-section" data-section="' + key + '">' + (cta || (s.edit && CAN_MANAGE ? '<i class="fas fa-pen mr-1"></i>Ubah' : 'Lihat')) + '</button></div>'
                + body + '</div>';
        };
        var html = '';
        html += box('dasar',
            '<div class="cp-sum-title">' + esc(p.judul || '') + '</div>'
            + row('Tayang', p.tanggal_publish ? esc(W.date(p.tanggal_publish, { time: true })) : '')
            + row('Klinik', (p.brand || []).map(function (b) { return brandLogo(b) + ' ' + esc((BRAND_META[b] || {}).label || b); }).join('<br>'))
            + row('Platform', (p.platform || []).map(function (x) { return '<span class="cp-sum-plat">' + platformGlyph(x) + esc(x) + '</span>'; }).join(' '))
            + row('Jenis', esc((p.jenis_konten || []).join(', ')))
            + row('Pilar', pilarLabel(p.konten_pilar)));

        var job = p.design_job;
        html += box('penugasan',
            row('PIC', p.assigned_to ? esc(optionText('#assigned_to', p.assigned_to)) : '<span class="text-danger">Belum ada PIC</span>')
            + row('Deadline produksi', p.tanggal_produksi ? esc(W.date(p.tanggal_produksi)) : '')
            + row('Dikerjakan', job ? '<i class="fas fa-pen-nib mr-1"></i>Designer: ' + esc(job.designer || 'menunggu diambil') + ' · ' + W.pill('design', job.status) : 'Content creator'),
            !p.assigned_to && CAN_MANAGE ? '<i class="fas fa-user-plus mr-1"></i>Tentukan PIC' : null);

        var b = p.brief || {};
        var imgs = (b.visual_references || []).length;
        var refLink = p.link_referensi
            ? '<div class="small mt-1"><i class="fas fa-link mr-1 text-muted"></i><a href="' + esc(/^https?:\/\//i.test(p.link_referensi) ? p.link_referensi : 'https://' + p.link_referensi) + '" target="_blank" rel="noopener">' + esc(plain(p.link_referensi, 50)) + '</a></div>' : '';
        html += box('brief', (p.has_brief || imgs
            ? (b.headline ? '<div class="cp-sum-title">' + esc(b.headline) + '</div>' : '')
                + (b.sub_headline ? '<div class="wf-muted mb-1">' + esc(b.sub_headline) + '</div>' : '')
                + (b.isi_konten ? '<div class="cp-sum-text">' + esc(plain(b.isi_konten, 260)) + '</div>' : '')
                + (imgs ? '<div class="wf-muted small mt-1"><i class="far fa-image mr-1"></i>' + imgs + ' gambar referensi</div>' : '')
            : '<div class="wf-muted">Belum ada brief.</div>') + refLink,
            !p.has_brief && CAN_MANAGE ? '<i class="fas fa-pen mr-1"></i>Isi brief' : null);

        var list = sectionsFor(p);
        if (list.indexOf('caption') !== -1) {
            html += box('caption', (p.caption ? '<div class="cp-sum-text">' + esc(plain(p.caption, 220)) + '</div>' : '<div class="wf-muted">Belum ada caption.</div>')
                + (p.link_asset ? row('Aset', '<a href="' + esc(p.link_asset) + '" target="_blank" rel="noopener">Buka file</a>') : ''));
        }
        if (list.indexOf('publikasi') !== -1) {
            var links = p.link_publikasi || {};
            html += box('publikasi', (p.platform || []).map(function (x) {
                return row('<span class="cp-sum-plat">' + platformGlyph(x) + esc(x) + '</span>', links[x] ? '<a href="' + esc(links[x]) + '" target="_blank" rel="noopener">' + esc(plain(links[x], 40)) + '</a>' : '');
            }).join(''));
        }
        if (list.indexOf('desain') !== -1) {
            html += box('desain', job ? row('Status', W.pill('design', job.status) + ' ' + esc(job.designer || 'belum diambil')) : '<div class="wf-muted">Lihat request desain konten ini.</div>');
        }
        if (list.indexOf('report') !== -1) {
            html += box('report', '<div class="wf-muted">Views, likes, komentar &amp; perkembangan per hari.</div>', '<i class="fas fa-chart-line mr-1"></i>Lihat');
        }
        var tl = (p.timeline || []).slice(-3).reverse();
        html += box('riwayat', tl.length ? tl.map(function (t) {
            return '<div class="cp-sum-tl"><strong>' + esc(t.user) + '</strong> · ' + esc(PLAN_ACTIONS[t.action] || t.action) + '<div class="wf-muted small">' + esc(W.date(t.at, { time: true })) + '</div></div>';
        }).join('') : '<div class="wf-muted">Belum ada riwayat.</div>', 'Lihat semua');

        $('#cpSummary').html(html);
    }

    /**
     * Show only these Detail sections: '1' Dasar (left column), '2' Penugasan, 'caption' Caption & aset,
     * 'links' Link publikasi (right column). A column without visible sections is hidden and the other one
     * takes the full width.
     */
    function showGroups(list) {
        $planModal.find('.cp-group').each(function () {
            $(this).toggle(list.indexOf(String($(this).data('group'))) !== -1).removeClass('is-first');
        });
        var colA = list.indexOf('1') !== -1;
        var colB = ['2', 'caption', 'links'].some(function (g) { return list.indexOf(g) !== -1; });
        $('.cp-col-a').toggle(colA).toggleClass('col-lg-6', colA && colB);
        $('.cp-col-b').toggle(colB).toggleClass('col-lg-6', colA && colB);
        // first visible section of each column has no divider above it
        $('.cp-col-a, .cp-col-b').each(function () {
            $(this).find('.cp-group').filter(function () { return list.indexOf(String($(this).data('group'))) !== -1; }).first().addClass('is-first');
        });
        $('#cpStageHint').hide();
    }

    // Saved content: the Detail tab shows what the current stage needs
    var STAGE_GROUPS = {
        Draft: ['1', '2'], Scheduled: ['1', '2'],
        Produksi: ['1', '2', 'caption'], Review: ['1', '2', 'caption'], Revisi: ['1', '2', 'caption'],
        Done: ['1', '2', 'caption', 'links'], Published: ['1', '2', 'caption', 'links'], Cancelled: ['1', '2', 'caption', 'links']
    };
    var STAGE_HINTS = {
        Draft: 'Caption, aset & link publikasi muncul setelah konten masuk Produksi.',
        Scheduled: 'Caption, aset & link publikasi muncul setelah konten masuk Produksi.',
        Produksi: 'Link publikasi muncul saat konten Siap Publish.',
        Review: 'Link publikasi muncul saat konten Siap Publish.',
        Revisi: 'Link publikasi muncul saat konten Siap Publish.'
    };
    function setStageGroups(status) {
        showGroups(STAGE_GROUPS[status] || ['1', '2', 'caption', 'links']);
        var hint = STAGE_HINTS[status];
        $('#cpStageHint').html(hint ? '<i class="fas fa-info-circle mr-1"></i>' + esc(hint) : '').toggle(!!hint);
    }

    function missingBasics() {
        var missing = [];
        if (!$.trim($('#judul').val())) missing.push('Judul');
        if (!$('#tanggal_publish_date').val()) missing.push('Tanggal tayang');
        if (!($('#platform').val() || []).length) missing.push('Platform');
        if (!($('#jenis_konten').val() || []).length) missing.push('Jenis konten');
        return missing;
    }

    $('#cpNextStep').on('click', function () {
        if (wizardStep === 1) {
            var missing = missingBasics();
            if (missing.length) { Swal.fire('Lengkapi dulu', missing.join(', ') + ' wajib diisi.', 'warning'); return; }
        }
        setWizard(Math.min(3, wizardStep + 1));
    });
    $('#cpPrevStep').on('click', function () { setWizard(Math.max(1, wizardStep - 1)); });

    // Riwayat panel on the right only exists for saved content
    function showPlanSide(show) {
        $('#cpSide').toggle(show);
        $('#cpMain').toggleClass('col-lg-8', show);
    }

    function prepareNewPlan(opts) {
        opts = opts || {};
        resetPlanModal();
        var src = opts.source || null;
        $('#contentPlanModalLabel').text(src ? 'Jadwalkan Ide Konten' : 'Jadwal Konten Baru');
        $('#tanggal_publish_date').val(opts.date || moment().format('YYYY-MM-DD'));
        $('#tanggal_publish_time').val('09:00');
        if (opts.judul) $('#judul').val(opts.judul);
        if (src) {
            $planForm.find('input[name="content_list_id"]').val(src.id);
            $('#judul').val(src.judul || '');
            setBrands($('#brand'), src.brand);
            $('#platform').val(src.platform || []).trigger('change.select2');
            $('#jenis_konten').val(src.jenis_konten || []).trigger('change.select2');
            $('#konten_pilar').val(src.konten_pilar || '').trigger('change.select2');
            $('#assigned_to').val(src.assigned_to || '').trigger('change.select2');
            $('#link_referensi').val(src.link_referensi || '');
            if (src.gambar_url) addServerRef(src.gambar_url, null);
        }
        // "Jadikan Content Plan" from an old Konten Sosmed design request: the plan takes over that job
        var dsg = opts.design || null;
        if (dsg) {
            $('#contentPlanModalLabel').text('Jadikan Content Plan · Request Desain #' + dsg.id);
            $planForm.find('input[name="design_request_id"]').val(dsg.id);
            $('#judul').val(String(dsg.judul || '').replace(/^Desain konten\s*-\s*/i, ''));
        }
        renderLinkInputs($('#platform').val() || [], {});
        setWizard(1);
        planGuard.clean();
        $planModal.modal('show');
    }

    /** Campaign (Program Kerja) of the content; one that is no longer in the list (old / cancelled) stays selectable. */
    function setCampaign(id, nama) {
        var $s = $('#campaign_id');
        $('#campaignNote').prop('hidden', true);
        $s.find('option.is-old').remove();
        if (id && !$s.find('option[value="' + id + '"]').length) $s.append($(new Option(nama || 'Campaign #' + id, id)).addClass('is-old'));
        $s.val(id ? String(id) : '').trigger('change.select2');
    }
    // only campaigns of the chosen klinik are offered (the server refuses the others)
    var $campaignGroups = $('#campaign_id optgroup').clone();
    function filterCampaigns() {
        var $s = $('#campaign_id'), brands = $('#brand').val() || [], cur = $s.val();
        $s.find('optgroup').remove();
        $s.append($campaignGroups.filter(function () { return brands.indexOf($(this).data('brand')) !== -1; }).clone());
        var keep = cur && $s.find('option').filter(function () { return this.value === cur; }).length > 0;
        if (cur) $('#campaignNote').prop('hidden', !!keep); // runs twice per change: the second time there is nothing left to compare
        $s.val(keep ? cur : '').trigger('change.select2');
    }
    $('#brand').on('change change.select2', filterCampaigns);
    $('#campaign_id').on('select2:select', function () { $('#campaignNote').prop('hidden', true); });
    filterCampaigns();

    function fillPlanForm(p) {
        $('#judul').val(p.judul || '');
        var pub = p.tanggal_publish ? moment(p.tanggal_publish) : null;
        $('#tanggal_publish_date').val(pub ? pub.format('YYYY-MM-DD') : '');
        $('#tanggal_publish_time').val(pub ? pub.format('HH:mm') : '09:00');
        $('#tanggal_produksi').val(p.tanggal_produksi || '');
        $('#assigned_to').val(p.assigned_to || '').trigger('change.select2');
        setBrands($('#brand'), p.brand);
        $('#platform').val(p.platform || []).trigger('change.select2');
        $('#jenis_konten').val(p.jenis_konten || []).trigger('change.select2');
        $('#konten_pilar').val(p.konten_pilar || '').trigger('change.select2');
        setCampaign(p.campaign_id, p.campaign_nama);
        $('#caption').val(p.caption || '');
        $('#mention').val(p.mention || '');
        $('#link_referensi').val(p.link_referensi || '');
        $('#link_asset').val(p.link_asset || '');
        renderLinkInputs(p.platform || [], p.link_publikasi || {});
        refreshLinkPreviews();
    }

    var STEPS = [
        { label: 'Terjadwal', statuses: ['Draft', 'Scheduled'] },
        { label: 'Produksi', statuses: ['Produksi'] },
        { label: 'Review', statuses: ['Review', 'Revisi'] },
        { label: 'Siap Publish', statuses: ['Done'] },
        { label: 'Published', statuses: ['Published'] }
    ];

    function renderWorkflow(p) {
        var idx = -1;
        STEPS.forEach(function (s, i) { if (s.statuses.indexOf(p.status) !== -1) idx = i; });
        var html = '';
        STEPS.forEach(function (s, i) {
            var cls = i < idx ? 'done' : (i === idx ? 'current' : '');
            if (i === idx && p.status === 'Revisi') cls += ' is-revisi';
            var label = (i === idx && p.status === 'Revisi') ? 'Revisi' : s.label;
            if (i) html += '<span class="cp-step-line"></span>';
            html += '<span class="cp-step ' + cls + '"><span class="dot">' + (i < idx ? '<i class="fas fa-check"></i>' : (i + 1)) + '</span>' + label + '</span>';
        });
        $('#cpSteps').html(p.status === 'Cancelled' ? '<span class="cp-step current"><span class="dot"><i class="fas fa-ban"></i></span>Dibatalkan</span>' : html);

        // the note of the step that brought the content here (revisi reason, approval note, …)
        var last = (p.timeline || []).filter(function (t) { return t.to_status === p.status && t.notes; }).pop();
        var hint = {
            Draft: 'Mulai produksi saat konten mulai dikerjakan.',
            Scheduled: 'Mulai produksi saat konten mulai dikerjakan.',
            Produksi: 'Setelah konten jadi, ajukan review ke tim Marketing.',
            Review: 'Menunggu review: Approve bila siap tayang, atau minta revisi dengan catatan.',
            Revisi: 'Perbaiki konten lalu ajukan review lagi.',
            Done: 'Siap tayang. Setelah diposting, tandai Published dan isi link postingan.',
            Published: 'Sudah tayang. Lihat perkembangannya di bagian Insight & report.',
            Cancelled: 'Konten dibatalkan.'
        }[p.status] || '';
        var note = last ? '<strong>' + esc(last.user) + '</strong> · ' + W.date(last.at, { time: true }) + '\n' + esc(last.notes) : '';
        var revCount = (p.timeline || []).filter(function (t) { return t.action === 'revise'; }).length;
        if (revCount) hint += (hint ? ' ' : '') + '(Sudah ' + revCount + '× revisi.)';
        $('#cpWorkflowNote').html((hint ? '<div class="wf-muted">' + esc(hint) + '</div>' : '') + (note ? '<div class="mt-1">' + note + '</div>' : '')).toggle(!!(hint || note));

        // Terjadwal: preparation checklist; "Mulai Produksi" only once PIC and brief are there
        var prep = (p.transitions || []).length ? prepStep(p) : null;
        if (p.status === 'Scheduled' || p.status === 'Draft') {
            var check = function (ok, label) { return '<span class="cp-prep' + (ok ? ' is-ok' : '') + '"><i class="fas ' + (ok ? 'fa-check-circle' : 'fa-circle') + '"></i>' + label + '</span>'; };
            var job = p.design_job;
            var next = prep ? 'Lengkapi persiapan, lalu mulai produksi.'
                : (job ? 'Persiapan lengkap. Produksi mulai otomatis saat ' + (job.designer || 'designer') + ' mengambil job.'
                       : 'Persiapan lengkap. Klik Mulai Produksi saat konten mulai dikerjakan.');
            $('#cpWorkflowNote').html('<div class="cp-prep-list">' + check(true, 'Dasar') + check(!!p.assigned_to, 'PIC') + check(!!p.has_brief, 'Brief')
                + (job ? check(false, job.designer ? 'Designer: ' + esc(job.designer) : 'Designer: menunggu diambil') : '')
                + '</div><div class="wf-muted mt-1">' + esc(next) + '</div>').show();
        } else if ((p.status === 'Produksi' || p.status === 'Revisi') && p.design_job) {
            $('#cpWorkflowNote').html('<div class="wf-muted"><i class="fas fa-pen-nib mr-1"></i>'
                + esc('Sedang ' + (p.status === 'Revisi' ? 'direvisi' : 'dikerjakan') + ' ' + (p.design_job.designer || 'designer')
                + '. Status jadi Review otomatis saat designer menandai selesai; kirim hasilnya di grup WA.') + '</div>'
                + (note ? '<div class="mt-1">' + note + '</div>' : '')).show();
        }
        var btns = (p.transitions || []).filter(function (t) { return !(prep && t.action === 'start'); }).map(function (t) {
            return '<button type="button" class="btn btn-sm btn-' + t.style + ' js-transition" data-action="' + t.action + '">' + esc(t.label) + '</button>';
        }).join('');
        if (prep) {
            btns = '<button type="button" class="btn btn-sm btn-primary js-prep" data-step="' + prep + '">'
                + (prep === 2 ? '<i class="fas fa-user-plus mr-1"></i> Tentukan PIC' : '<i class="fas fa-pen mr-1"></i> Isi brief') + '</button>' + btns;
        }
        $('#cpWorkflowActions').html(btns).toggle(!!btns);
        $('#cpWorkflow').show();
    }

    // narrow screens: the bar of steps scrolls sideways, start at the step the content is in
    function showCurrentStep() {
        var bar = document.getElementById('cpSteps'), cur = bar && bar.querySelector('.cp-step.current');
        if (!cur) return;
        var b = bar.getBoundingClientRect(), c = cur.getBoundingClientRect();
        bar.scrollLeft += c.left - b.left - (b.width - c.width) / 2;
    }
    $planModal.on('shown.bs.modal', showCurrentStep);

    function renderDesignList(p) {
        var list = p.design_requests || [];
        $('#cpDesignCount').text(list.length).toggle(list.length > 0);
        $('#cpDesignList').html(list.length ? list.map(function (d) {
            return '<a class="wf-card d-block mb-2 text-reset" style="text-decoration:none" href="' + ROUTES.designPage + '?open=' + d.id + '" target="_blank" rel="noopener">'
                + '<div class="d-flex justify-content-between flex-wrap" style="gap:6px"><span class="wf-card-title">#' + d.id + ' ' + esc(d.judul) + '</span>' + W.pill('design', d.status) + '</div>'
                + '<div class="wf-meta mt-1">' + (d.designer ? 'Designer: ' + esc(d.designer) : 'Belum diambil designer') + (d.deadline ? ' · Deadline ' + W.date(d.deadline) : '') + ' · <i class="fas fa-external-link-alt"></i> buka</div>'
                + '</a>';
        }).join('') : '<div class="wf-muted small mb-2">Belum ada request desain untuk konten ini.</div>');
    }

    // opts.section: open that part (see SECTIONS); default the summary. keepTab: stay on the part now open.
    function openPlan(id, keepTab, opts) {
        if (!id) return;
        opts = opts || {};
        var keepSection = keepTab ? currentSection : null;
        $.get('/marketing/content-plan/' + id).done(function (p) {
            if (!$planModal.hasClass('show')) resetPlanModal();
            currentPlan = p;
            $planForm.attr('data-action', 'update').attr('data-id', p.id);
            $planForm.find('input[name="content_list_id"], input[name="design_request_id"]').val('');
            $('#contentPlanModalLabel').text('Konten #' + p.id);
            $('#cpModalStatus').html(planPill(p.status));
            fillPlanForm(p);
            fillWho(p.design_job);
            renderWorkflow(p);
            setWizard(0); // a saved content always opens as the one full form (before the stage sections)
            setStageGroups(p.status);
            renderDesignList(p);
            $('#cpTimeline').html(W.timeline(p.timeline, PLAN_ACTIONS));
            showPlanSide(true);
            $('.cp-saved-only').show();
            if (CAN_MANAGE) $('.btn-delete-plan').show();
            loadBriefInto(p);
            resetReport(p.id, p.status);
            renderSummary(p);
            if (!keepTab) sectionFromSummary = false;
            openSectionNow(opts.section || keepSection || 'ringkasan');
            planGuard.clean();
            if (!$planModal.hasClass('show')) $planModal.modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Konten tidak ditemukan.'), 'error'); });
    }

    // ---- workflow buttons
    /**
     * One workflow step, from the modal or straight from a board card.
     * plan: {id, judul, transitions, platform: [names], link_publikasi: {platform: url}}
     */
    /**
     * "Tayang jam": when the post really went live. The button is often pressed later (checked off at noon
     * for a 09.00 post), so it starts at the scheduled time; the moment of recording is kept separately.
     * withDate: also the date (regular content may go live on another day).
     */
    function tayangInput(scheduled, withDate) {
        var m = scheduled ? moment(scheduled) : moment();
        return '<div class="d-flex flex-wrap align-items-end mb-1" style="gap:8px">'
            + (withDate ? '<div style="flex:1 1 150px"><label class="d-block mb-1" for="tayangDate" style="text-transform:none">Tayang tanggal</label>'
                + '<input type="date" id="tayangDate" class="swal2-input m-0 w-100" value="' + m.format('YYYY-MM-DD') + '"></div>' : '')
            + '<div style="flex:1 1 110px"><label class="d-block mb-1" for="tayangTime" style="text-transform:none">Tayang jam</label>'
            + '<input type="time" id="tayangTime" class="swal2-input m-0 w-100" value="' + m.format('HH:mm') + '"></div></div>'
            + '<div class="small text-muted mb-1">Isi jam postingan benar-benar tayang (bila dicentang belakangan).</div>';
    }
    function readTayang(withDate) {
        var time = $('#tayangTime').val();
        var date = withDate ? $('#tayangDate').val() : 'x';
        if (!time || !date) { Swal.showValidationMessage('Isi kapan postingan tayang.'); return null; }
        return withDate ? date + ' ' + time : time;
    }

    /**
     * Instagram post link checked while typed: format (story / profile / short link) and whether the post is
     * found in a connected account, so a wrong link is fixed before it silently drops out of the insights.
     */
    function bindLinkCheck($input, $out, checkNow) {
        if (!$input.length || !$out.length) return;
        var timer = null, last = null;
        var run = function () {
            var url = $.trim($input.val());
            if (url === last) return;
            last = url;
            if (!url) { $out.empty(); return; }
            $out.attr('class', 'cp-link-check js-link-check is-wait').html('<span class="spinner-border spinner-border-sm mr-1"></span> Mengecek link…');
            $.getJSON(INSIGHT_URL + '/check-link', { url: url }).done(function (r) {
                if ($.trim($input.val()) !== url) return;
                var cls = { ok: 'is-ok', not_post: 'is-bad', not_found: 'is-warn', unchecked: 'is-wait' }[r.status] || '';
                var icon = { ok: 'fa-check-circle', not_post: 'fa-times-circle', not_found: 'fa-exclamation-triangle', unchecked: 'fa-info-circle' }[r.status] || 'fa-info-circle';
                $out.attr('class', 'cp-link-check js-link-check ' + cls).html(r.message ? '<i class="fas ' + icon + ' mr-1"></i>' + esc(r.message) : '');
            }).fail(function () { $out.empty(); });
        };
        $input.on('input paste change', function () { clearTimeout(timer); timer = setTimeout(run, 600); });
        if (checkNow && $.trim($input.val())) run();
        else last = $.trim($input.val()); // an unchanged saved link is not re-checked
    }

    function runTransition(plan, action, onDone) {
        var t = (plan.transitions || []).filter(function (x) { return x.action === action; })[0];
        if (!t) return;
        var opts = {
            title: t.label + '?', note: t.note, confirmText: t.label, confirmColor: W.buttonStyleColor(t.style),
            text: plan.judul ? '“' + plan.judul + '”' : undefined
        };

        if (action === 'publish') {
            // ask the post link per platform in the same dialog
            var links = plan.link_publikasi || {};
            var platforms = plan.platform || [];
            // a Story has no post link to copy: link optional when the content is only Story
            var jenis = plan.jenis_konten || [];
            var storyOnly = jenis.length > 0 && jenis.every(function (j) { return j === 'Story'; });
            opts.text = undefined;
            opts.html = '<div class="text-left">' + tayangInput(plan.tanggal_publish, true) + platforms.map(function (p) {
                return '<label class="d-block mt-2 mb-1" style="text-transform:none">Link ' + esc(p) + '</label>'
                    + '<input class="swal2-input m-0 w-100 js-pub-link" data-platform="' + esc(p) + '" value="' + esc(links[p] || '') + '" placeholder="https://…">'
                    + (p === 'Instagram' && CAN_MANAGE ? '<div class="cp-link-check js-link-check"></div>' : '');
            }).join('') + '<div class="small text-muted mt-2">' + (storyOnly
                ? 'Konten Story: link opsional (story Instagram tidak punya link postingan).'
                : 'Minimal satu link wajib diisi.') + '</div></div>';
            opts.didOpen = function () {
                var $ig = $('.js-pub-link[data-platform="Instagram"]');
                bindLinkCheck($ig, $ig.next('.js-link-check'), true);
            };
            opts.note = null;
            opts.preConfirm = function () {
                var out = {}, any = false;
                $('.js-pub-link').each(function () { var v = $.trim($(this).val()); if (v) { out[$(this).data('platform')] = v; any = true; } });
                if (!any && !storyOnly) { Swal.showValidationMessage('Isi minimal satu link publikasi.'); return false; }
                var tayang = readTayang(true);
                if (!tayang) return false;
                return { links: out, tayang_at: tayang };
            };
        }

        if (action === 'approve' || action === 'revise') {
            // Decisions are made in the team's WA group; the creator records who said it + pastes the message
            var isRevise = action === 'revise';
            // Approval by a Marketing user defaults to themselves; others pick from the list
            var preset = !isRevise && SELF_APPROVER ? SELF_APPROVER : '';
            var actorNames = preset && REVIEWERS.indexOf(preset) === -1 ? [preset].concat(REVIEWERS) : REVIEWERS;
            opts.note = null;
            opts.text = undefined;
            opts.title = isRevise ? 'Catat revisi' : 'Catat approval';
            opts.html = '<div class="text-left cp-decision">'
                + (plan.judul ? '<div class="small text-muted mb-2">“' + esc(plan.judul) + '”</div>' : '')
                + '<label class="d-block mb-1" for="cpActor" style="text-transform:none">' + (isRevise ? 'Revisi dari siapa?' : 'Di-approve oleh siapa?') + '</label>'
                + '<select id="cpActor" class="swal2-select m-0 w-100"><option value="">— pilih —</option>'
                + actorNames.map(function (n) { return '<option' + (n === preset ? ' selected' : '') + '>' + esc(n) + '</option>'; }).join('')
                + '<option value="__other">Lainnya…</option></select>'
                + '<input id="cpActorOther" class="swal2-input m-0 mt-2 w-100" placeholder="Tulis nama" style="display:none">'
                + '<label class="d-block mt-3 mb-1" for="cpDecisionNote" style="text-transform:none">'
                + (isRevise ? 'Isi revisi <span class="text-danger">*</span> <span class="text-muted small">(tempel dari WA)</span>' : 'Catatan <span class="text-muted small">(opsional)</span>') + '</label>'
                + '<textarea id="cpDecisionNote" class="swal2-textarea m-0 w-100" rows="4" placeholder="'
                + (isRevise ? 'Mis. logo kebesaran, ganti hook di detik 3' : 'Mis. ok tayang, caption boleh dipakai') + '"></textarea>'
                + '</div>';
            opts.didOpen = function () {
                $('#cpActor').on('change', function () { $('#cpActorOther').toggle(this.value === '__other').focus(); });
            };
            opts.preConfirm = function () {
                var actor = $('#cpActor').val() === '__other' ? $.trim($('#cpActorOther').val()) : $('#cpActor').val();
                var note = $.trim($('#cpDecisionNote').val());
                if (!actor) { Swal.showValidationMessage(isRevise ? 'Pilih dari siapa revisinya.' : 'Pilih siapa yang meng-approve.'); return false; }
                if (isRevise && !note) { Swal.showValidationMessage('Isi revisinya (tempel pesan dari WA).'); return false; }
                return { actor: actor, notes: note };
            };
        }

        W.askNote(opts).then(function (res) {
            if (!res) return;
            var payload = { action: action, notes: res.notes || '' };
            if (action === 'publish') { payload.link_publikasi = res.value.links; payload.tayang_at = res.value.tayang_at; }
            if (action === 'approve' || action === 'revise') { payload.actor = res.value.actor; payload.notes = res.value.notes; }
            $.post('/marketing/content-plan/' + plan.id + '/transition', payload)
                .done(function (r) {
                    W.toast('Status: ' + r.status_label);
                    // just published with an Instagram link: take the first insight snapshot right away
                    if (action === 'publish' && payload.link_publikasi && payload.link_publikasi.Instagram) {
                        $.post(INSIGHT_URL + '/sync', { plan_id: plan.id }).always(function () { loadBoard({ silent: true }); });
                    }
                    loadBoard({ silent: true });
                    if (onDone) onDone(r);
                })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    }

    $(document).on('click', '#cpWorkflowActions .js-transition', function () {
        if (!currentPlan) return;
        var id = currentPlan.id;
        runTransition(currentPlan, $(this).data('action'), function () { openPlan(id, true); });
    });

    // Quick actions on the board cards: the main next step without opening the modal

    // ---- link publikasi inputs (one per platform)
    function renderLinkInputs(platforms, existing) {
        var $wrap = $('#link_publikasi_wrapper').empty();
        existing = existing || {};
        if (!platforms || !platforms.length) {
            $wrap.html('<div class="col-12 wf-muted small">Pilih platform dulu.</div>');
            return;
        }
        platforms.forEach(function (p) {
            var $col = $('<div class="col-sm-6 mb-2"></div>');
            var $input = $('<input type="text" class="form-control form-control-sm">')
                .attr('name', 'link_publikasi[' + p + ']').attr('placeholder', p + ': https://…').attr('aria-label', 'Link ' + p)
                .val(existing[p] || '');
            $col.append($input);
            if (p === 'Instagram' && CAN_MANAGE) {
                var $check = $('<div class="cp-link-check js-link-check"></div>');
                $col.append($check);
                bindLinkCheck($input, $check);
            }
            $wrap.append($col);
        });
        if (!CAN_MANAGE) $wrap.find('input').prop('disabled', true);
    }
    $('#platform').on('change', function () {
        var typed = {};
        $('#link_publikasi_wrapper input').each(function () {
            var m = /^link_publikasi\[(.*)\]$/.exec($(this).attr('name') || '');
            if (m && $(this).val()) typed[m[1]] = $(this).val();
        });
        renderLinkInputs($(this).val() || [], typed);
    });

    // ---- save (detail + brief + report in one click)
    $planForm.on('submit', function (e) {
        e.preventDefault();
        if (!CAN_MANAGE) return;
        var missing = missingBasics();
        if (missing.length) {
            if (wizardStep) setWizard(1); else if (currentSection) openSectionNow('dasar'); else showPlanTab('detail');
            Swal.fire('Lengkapi dulu', missing.join(', ') + ' wajib diisi.', 'warning');
            return;
        }

        var action = $planForm.attr('data-action'), id = $planForm.attr('data-id'), fromSummary = sectionFromSummary;
        var fd = new FormData(this);
        fd.set('tanggal_publish', $('#tanggal_publish_date').val() + ' ' + ($('#tanggal_publish_time').val() || '09:00') + ':00');
        if (action === 'update') fd.append('_method', 'PUT');

        var $btn = $planModal.find('.btn-save-plan');
        var original = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan…');

        $.ajax({ url: action === 'store' ? ROUTES.store : '/marketing/content-plan/' + id, method: 'POST', data: fd, processData: false, contentType: false })
            .done(function (res) {
                var planId = (res && res.data && res.data.id) || id;
                // a plan scheduled from an idea already got a brief with the idea's image: update that one
                if (res && res.brief_id && !$('#cb_id').val()) $('#cb_id').val(res.brief_id);
                $.when(settled(saveBrief(planId)), settled(saveReport(planId))).done(function (brief, report) {
                    $btn.prop('disabled', false).html(original);
                    loadBoard({ silent: true });
                    loadIdeas(true);
                    var failed = [];
                    if (!brief.ok) failed.push('<strong>Brief</strong>: ' + W.errorMessage(brief.xhr));
                    if (!report.ok) failed.push('<strong>Report</strong>: ' + W.errorMessage(report.xhr));
                    if (failed.length) {
                        // keep the window open with everything typed; the content itself exists now, so
                        // the next Simpan updates it instead of making a second one
                        $planForm.attr('data-action', 'update').attr('data-id', planId)
                            .find('input[name="content_list_id"], input[name="design_request_id"]').val('');
                        Swal.fire({ icon: 'error', title: 'Belum semuanya tersimpan',
                            html: '<div class="text-left">' + failed.join('<br>') + '<div class="mt-2">Isian Anda masih ada. Perbaiki lalu klik Simpan lagi.</div></div>' });
                        return;
                    }
                    planGuard.clean();
                    // a part opened from the summary goes back to the (refreshed) summary; otherwise close
                    if (action === 'update' && fromSummary) openPlan(planId, false, { section: 'ringkasan' });
                    else planGuard.close();
                    W.toast(action === 'store' ? 'Jadwal konten dibuat' : 'Perubahan disimpan');
                });
            })
            .fail(function (xhr) {
                Swal.fire('Gagal menyimpan', W.errorMessage(xhr), 'error');
                $btn.prop('disabled', false).html(original);
            });
    });

    $('.btn-delete-plan').on('click', function () {
        if (!currentPlan) return;
        W.askNote({ title: 'Hapus konten ini?', text: 'Brief dan report ikut tidak bisa diakses. Bila ingin menyimpan jejaknya, gunakan "Batalkan".', confirmText: 'Hapus', confirmColor: '#c92a2a' })
            .then(function (res) {
                if (!res) return;
                $.ajax({ url: '/marketing/content-plan/' + currentPlan.id, method: 'DELETE' })
                    .done(function () { planGuard.close(); loadBoard({ silent: true }); loadIdeas(true); W.toast('Konten dihapus'); })
                    .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
            });
    });

    // ---- "Siapa yang mengerjakan?" (Penugasan): "Butuh designer" makes the designer's job on save
    function setWho(needsDesigner, lockedText) {
        $('#needs_designer').val(needsDesigner ? 1 : 0);
        $('#cpWhoChips .cp-chip-opt').each(function () {
            var on = String($(this).data('who')) === (needsDesigner ? '1' : '0');
            $(this).toggleClass('is-on', on).attr('aria-pressed', on).prop('disabled', !!lockedText || !CAN_MANAGE)
                .find('.cp-chip-check').remove();
            if (on) $(this).append('<i class="fas fa-check cp-chip-check"></i>');
        });
        $('#cpDesignerFields').toggle(!!needsDesigner);
        $('#cpWhoLock').html(lockedText ? '<i class="fas fa-lock mr-1"></i>' + esc(lockedText) : '').toggle(!!lockedText);
    }
    $('#cpWhoChips').on('click', '.cp-chip-opt', function () {
        if (!$(this).prop('disabled')) setWho(String($(this).data('who')) === '1');
    });
    function fillWho(job) {
        $('#designer_id').prop('disabled', !CAN_MANAGE).val(job ? (job.designer_id || '') : '').trigger('change.select2');
        if (!job) { setWho(false); return; }
        // once the designer took the job the choice is fixed (revisi / approval run through the content)
        var locked = job.status === 'Selesai'
            ? 'Desain sudah selesai oleh designer' + (job.designer ? ' ' + job.designer : '') + '. Perubahan lewat "Revisi masuk".'
            : (job.status !== 'Baru' ? 'Sedang dikerjakan designer' + (job.designer ? ' ' + job.designer : '') + ' (' + job.status + ').' : '');
        setWho(true, locked);
        if (locked) $('#designer_id').prop('disabled', true).trigger('change.select2');
    }
    // Best posting time (from the Instagram insights), shown under the time field; follows the chosen jenis
    var bestTimeCache = {};
    function showBestTime() {
        var $box = $('#cpBestTime');
        if (!CAN_MANAGE || (currentPlan && currentPlan.status === 'Published')) { $box.hide(); return; }
        var jenis = ($('#jenis_konten').val() || [])[0] || '';
        var render = function (h) {
            if (!h) { $box.hide(); return; }
            var start = h.slot.split('–')[0].replace('.', ':');
            $box.html('<i class="fas fa-lightbulb mr-1"></i>Jam tayang terbaik' + (jenis ? ' untuk <b>' + esc(jenis) + '</b>' : '') + ': <b>' + esc(h.slot) + '</b>'
                + ' — rata-rata ' + fmtNum(h.avg) + ' views di 3 hari pertama'
                + (h.ratio && h.ratio > 1 ? ' (' + String(Math.round((h.ratio - 1) * 100)) + '% di atas rata-rata)' : '')
                + ', dari ' + h.count + ' konten.' + (h.day ? ' Hari terbaik: <b>' + esc(h.day) + '</b>.' : '')
                + ' <button type="button" class="js-use-besttime" data-time="' + esc(start) + '">Pakai jam ' + esc(start.replace(':', '.')) + '</button>').show();
        };
        if (bestTimeCache.hasOwnProperty(jenis)) { render(bestTimeCache[jenis]); return; }
        $.getJSON(@json(route('marketing.content-analytics.best-time')), { jenis: jenis }).done(function (r) {
            bestTimeCache[jenis] = r.hint;
            render(r.hint);
        });
    }
    $(document).on('click', '.js-use-besttime', function () { $('#tanggal_publish_time').val($(this).data('time')).trigger('change'); });
    $('#jenis_konten').on('change', showBestTime);
    $planModal.on('shown.bs.modal', showBestTime);

    // Workload of the chosen designer, so a busy designer is not given yet another job blindly
    var capacityCache = null, capacityAt = 0;
    function showDesignerLoad() {
        var $out = $('#cpDesignerLoad');
        if (!CAN_MANAGE || !$('#cpDesignerFields').is(':visible')) { $out.empty(); return; }
        var render = function (c) {
            var id = String($('#designer_id').val() || '');
            if (!id) {
                $out.html(c.queue.count ? '<i class="fas fa-inbox mr-1"></i>Antrian saat ini: <b>' + c.queue.count + ' job</b> menunggu diambil.' : '');
                return;
            }
            var d = (c.designers || []).filter(function (x) { return String(x.id) === id; })[0];
            if (!d) { $out.empty(); return; }
            var lvl = { ringan: 'Ringan', sedang: 'Sedang', padat: 'Padat' }[d.level];
            $out.attr('class', 'cp-designer-load is-' + d.level).html('<i class="fas fa-briefcase mr-1"></i>Beban <b>' + lvl + '</b>: ' + d.active + ' job aktif'
                + (d.due_week ? ', ' + d.due_week + ' deadline minggu ini' : '') + (d.late ? ', <b>' + d.late + ' terlambat</b>' : '')
                + (d.clashes ? ', ' + d.clashes + ' hari deadline bertumpuk' : '') + '.');
        };
        if (capacityCache && Date.now() - capacityAt < 60000) { render(capacityCache); return; }
        $.getJSON(ROUTES.designPage + '/capacity').done(function (c) { capacityCache = c; capacityAt = Date.now(); render(c); });
    }
    $(document).on('change', '#designer_id', showDesignerLoad);
    $('#cpWhoChips').on('click', '.cp-chip-opt', function () { setTimeout(showDesignerLoad, 0); });
    $planModal.on('shown.bs.modal', showDesignerLoad);
    $('#cpNextStep, #cpPrevStep').on('click', function () { setTimeout(showDesignerLoad, 0); });

    $(document).on('click', '.js-go-penugasan', function (e) {
        e.preventDefault();
        if (currentSection) { sectionFromSummary = true; openSectionNow('penugasan'); return; }
        showPlanTab('detail');
        setTimeout(function () { var el = document.getElementById('cpWhoChips'); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 200);
    });

    // =================================================================== BRIEF
    var briefFiles = null;   // DataTransfer with newly picked images
    var briefRemoved = [];   // stored image paths the user removed
    var briefLoadedHtml = null;

    function newTransfer() { try { return new DataTransfer(); } catch (e) { return null; } }

    function resetBrief() {
        destroyEditor();
        $('#cb_content_plan_id, #cb_id, #cb_headline, #cb_sub_headline').val('');
        $('#cb_isi_konten').val('');
        $('#cb_preview').empty();
        briefFiles = newTransfer();
        briefRemoved = [];
        briefLoadedHtml = null;
        updateBriefCheck();
    }

    function loadBriefInto(p) {
        resetBrief();
        $('#cb_content_plan_id').val(p.id);
        var b = p.brief;
        if (!b) return;
        $('#cb_id').val(b.id);
        $('#cb_headline').val(b.headline || '');
        $('#cb_sub_headline').val(b.sub_headline || '');
        briefLoadedHtml = b.isi_konten || '';
        $('#cb_isi_konten').val(briefLoadedHtml);
        (b.visual_references || []).forEach(function (path) { addServerRef(storageUrl(path), path); });
        if ($('#tab-brief').hasClass('active')) initEditor();
        updateBriefCheck();
    }

    function storageUrl(path) {
        if (!path) return '';
        if (/^(https?:|data:|blob:)/.test(path)) return path;
        return '/storage/' + String(path).replace(/^\/?storage\//, '');
    }

    function addServerRef(src, path) {
        var $el = $('<div class="cp-ref"><img alt=""></div>');
        $el.find('img').attr('src', src);
        if (path && CAN_MANAGE) {
            $('<button type="button" class="cp-ref-remove" title="Hapus">&times;</button>').on('click', function (e) {
                e.stopPropagation();
                briefRemoved.push(path);
                $el.remove();
                updateBriefCheck();
            }).appendTo($el);
        }
        $('#cb_preview').append($el);
    }

    function renderNewRefs() {
        $('#cb_preview .cp-ref.is-new').remove();
        if (!briefFiles) return;
        Array.from(briefFiles.files).forEach(function (file, idx) {
            var $el = $('<div class="cp-ref is-new"><img alt=""></div>');
            var reader = new FileReader();
            reader.onload = function (ev) { $el.find('img').attr('src', ev.target.result); };
            reader.readAsDataURL(file);
            $('<button type="button" class="cp-ref-remove" title="Hapus">&times;</button>').on('click', function (e) {
                e.stopPropagation();
                var next = newTransfer();
                Array.from(briefFiles.files).forEach(function (f, i) { if (i !== idx) next.items.add(f); });
                briefFiles = next;
                renderNewRefs();
                updateBriefCheck();
            }).appendTo($el);
            $('#cb_preview').append($el);
        });
    }

    function addBriefFiles(list) {
        if (!briefFiles) briefFiles = newTransfer();
        if (!briefFiles) return;
        Array.from(list || []).forEach(function (f) { if (f.type && f.type.indexOf('image/') === 0) briefFiles.items.add(f); });
        renderNewRefs();
        updateBriefCheck();
    }

    $('#cb_drop_area').on('click keydown', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        $('#cb_visual_references').trigger('click');
    }).on('dragover', function (e) { e.preventDefault(); $(this).addClass('is-over'); })
      .on('dragleave', function () { $(this).removeClass('is-over'); })
      .on('drop', function (e) {
          e.preventDefault(); $(this).removeClass('is-over');
          addBriefFiles(e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files);
      });
    $('#cb_visual_references').on('change', function () { addBriefFiles(this.files); $(this).val(''); });
    $(document).on('paste', function (e) {
        // screenshots pasted while the Brief tab is open
        if (e.isDefaultPrevented() || (e.originalEvent && e.originalEvent.defaultPrevented)) return; // taken by the editor already
        if (!$planModal.hasClass('show') || !$('#tab-brief').hasClass('active') || !CAN_MANAGE) return;
        var items = (e.originalEvent.clipboardData || {}).items || [];
        var files = [];
        Array.from(items).forEach(function (it) { if (it.kind === 'file' && it.type.indexOf('image/') === 0) { var f = it.getAsFile(); if (f) files.push(f); } });
        if (files.length) { e.preventDefault(); addBriefFiles(files); }
    });
    $(document).on('click', '#cb_preview img, .cl-preview img', function () { window.open($(this).attr('src'), '_blank'); });

    function initEditor() {
        if (!$.fn.summernote || $('#cb_isi_konten').data('summernote')) return;
        $('#cb_isi_konten').summernote({
            height: 200,
            // Bootstrap tooltips of the toolbar stay stuck on the page after the modal closes
            tooltip: false,
            toolbar: [['style', ['bold', 'italic', 'underline', 'clear']], ['para', ['ul', 'ol']], ['insert', ['link']]],
            dialogsInBody: true, // its link window must not sit inside this form / window
            callbacks: {
                onChange: updateBriefCheck,
                // a pasted / dropped picture belongs to "Visual referensi", not inside the text
                onImageUpload: function (files) { addBriefFiles(files); W.toast('Gambar masuk ke Visual referensi'); }
            }
        });
        // the editor may write the saved text a little differently: that is not a change by the user
        var untouched = !planGuard.dirty();
        if (briefLoadedHtml) $('#cb_isi_konten').summernote('code', briefLoadedHtml);
        if (untouched && $planModal.hasClass('show')) planGuard.clean();
        if (!CAN_MANAGE) $('#cb_isi_konten').summernote('disable');
    }
    function destroyEditor() {
        try { if ($('#cb_isi_konten').data('summernote')) $('#cb_isi_konten').summernote('destroy'); } catch (e) {}
    }
    $planModal.on('hidden.bs.modal', function (e) { if (e.target !== this) return; destroyEditor(); currentPlan = null; });

    function briefHtml() {
        var $el = $('#cb_isi_konten');
        return $el.data('summernote') ? $el.summernote('code') : $el.val();
    }
    function isEmptyHtml(html) { return $.trim($('<div>').html(html || '').text()) === '' && !/<img/i.test(html || ''); }

    function hasBriefChanges() {
        var files = briefFiles ? briefFiles.files.length : 0;
        return $.trim($('#cb_headline').val()) !== '' || $.trim($('#cb_sub_headline').val()) !== ''
            || !isEmptyHtml(briefHtml()) || files > 0 || briefRemoved.length > 0;
    }
    function updateBriefCheck() { $('#tab-brief-tab .brief-check').toggle(hasBriefChanges()); }
    $('#cb_headline, #cb_sub_headline').on('input', updateBriefCheck);

    // resolves always, with {ok, xhr}: the caller waits for every request and then tells what failed
    function settled(req) {
        var d = $.Deferred();
        req.done(function () { d.resolve({ ok: true }); }).fail(function (xhr) { d.resolve({ ok: false, xhr: xhr }); });
        return d.promise();
    }

    function saveBrief(planId) {
        // an existing brief is also sent when everything was emptied, otherwise the old text would stay
        if (!hasBriefChanges() && !$('#cb_id').val()) return $.Deferred().resolve().promise();
        var fd = new FormData();
        fd.append('content_plan_id', planId);
        fd.append('headline', $('#cb_headline').val());
        fd.append('sub_headline', $('#cb_sub_headline').val());
        var html = briefHtml();
        fd.append('isi_konten', isEmptyHtml(html) ? '' : html);
        if (briefFiles) Array.from(briefFiles.files).forEach(function (f) { fd.append('visual_references[]', f); });
        briefRemoved.forEach(function (p) { fd.append('remove_visual_references[]', p); });
        if ($('#cb_id').val()) fd.append('id', $('#cb_id').val());
        return $.ajax({ url: '/marketing/content-brief', method: 'POST', data: fd, processData: false, contentType: false })
            .done(function (r) {
                // saved: a second Simpan updates this brief and does not upload the same pictures again
                var b = (r && r.data) || {};
                if (b.id) $('#cb_id').val(b.id);
                briefFiles = newTransfer();
                briefRemoved = [];
                $('#cb_preview').empty();
                (b.visual_references || []).forEach(function (path) { addServerRef(storageUrl(path), path); });
            });
    }

    // =================================================================== REPORT
    var METRICS = ['likes', 'comments', 'saves', 'shares', 'reach', 'impressions'];

    function metric(name) { return parseInt($('#cr_' + name).val() || 0, 10) || 0; }
    function computeRates() {
        var interactions = metric('likes') + metric('comments') + metric('saves') + metric('shares');
        $('#cr_eri').text((metric('impressions') > 0 ? interactions / metric('impressions') * 100 : 0).toFixed(2));
        $('#cr_err').text((metric('reach') > 0 ? interactions / metric('reach') * 100 : 0).toFixed(2));
    }
    $(METRICS.map(function (m) { return '#cr_' + m; }).join(',')).on('input', computeRates);

    function clearReportForm() {
        $('#cr_id').val('');
        METRICS.forEach(function (m) { $('#cr_' + m).val(0); });
        computeRates();
        $('#cr_history_tbody tr').removeClass('table-active');
    }

    function resetReport(planId, status) {
        loadInsight(planId, status);
        clearReportForm();
        $('#cr_content_plan_id').val(planId || '');
        $('#cpReportHint').toggle(!!planId && status !== 'Published');
        applyReportMode();
        renderReportHistory([]);
        if (!planId) return;
        $.getJSON('/marketing/content-report/by-plan/' + planId).done(function (reports) {
            if (String($('#cr_content_plan_id').val()) === String(planId)) renderReportHistory(Array.isArray(reports) ? reports : []);
        });
    }

    function renderReportHistory(reports) {
        var $tb = $('#cr_history_tbody').empty();
        if (!reports.length) { $tb.html('<tr><td colspan="4" class="wf-muted small">Belum ada report.</td></tr>'); return; }
        reports.forEach(function (r, i) {
            var eri = Number(r.eri || 0), prev = reports[i + 1], growth = '—';
            if (prev && Number(prev.eri)) {
                var ch = (eri - Number(prev.eri)) / Number(prev.eri) * 100;
                growth = '<span class="' + (ch > 0 ? 'text-success' : (ch < 0 ? 'text-danger' : '')) + '">' + (ch > 0 ? '↑' : (ch < 0 ? '↓' : '')) + Math.abs(ch).toFixed(1) + '%</span>';
            }
            $tb.append('<tr data-id="' + r.id + '" style="cursor:pointer"><td class="text-nowrap">' + W.date(r.recorded_at || r.created_at, { time: true }) + '</td><td>' + eri.toFixed(2) + '</td><td>' + Number(r.err || 0).toFixed(2) + '</td><td class="text-nowrap">' + growth + '</td></tr>');
        });
    }
    $('#cr_history_tbody').on('click', 'tr[data-id]', function () {
        var $tr = $(this);
        $.getJSON('/marketing/content-report/' + $tr.data('id')).done(function (r) {
            $('#cr_history_tbody tr').removeClass('table-active');
            $tr.addClass('table-active');
            $('#cr_id').val(r.id);
            METRICS.forEach(function (m) { $('#cr_' + m).val(r[m] || 0); });
            computeRates();
            planGuard.clean(); // only looked up, nothing typed yet
        });
    });
    $('#cr_new_btn').on('click', function () { clearReportForm(); planGuard.clean(); });

    function saveReport(planId) {
        var hasData = $('#cr_id').val() || METRICS.some(function (m) { return metric(m) > 0; });
        if (!hasData) return $.Deferred().resolve().promise();
        var data = { content_plan_id: planId };
        METRICS.forEach(function (m) { data[m] = metric(m); });
        var req = $('#cr_id').val()
            ? $.ajax({ url: '/marketing/content-report/' + $('#cr_id').val(), method: 'PUT', data: data })
            : $.post(ROUTES.reportStore, data);
        return req.done(function (r) { if (r && r.data && r.data.id) $('#cr_id').val(r.data.id); });
    }

    // =================================================================== IDE KONTEN
    var ideaStatus = 'pending', ideaPage = 1, ideaSearchTimer = null;

    function ideaFilters() {
        return { filter_brand: $('#ideaBrand').val() || '', filter_assigned_to: $('#ideaPic').val() || '', q: $.trim($('#ideaSearch').val()) };
    }

    function ideasFiltered() {
        var f = ideaFilters();
        return !!(f.filter_brand || f.filter_assigned_to || f.q);
    }
    function showIdeaStats(s) {
        $('#ideaStatusChips [data-count]').each(function () { $(this).text(s[$(this).data('count')] || 0); });
        var pending = s.pending || 0;
        $('#ideaPendingCount').text(pending).toggle(pending > 0);
        var ready = s.approved || 0;
        $('#cpReadyCount').text(ready);
        $('#cpReadyIdeas').toggle(CAN_MANAGE && ready > 0);
    }
    function loadIdeaStats() { $.getJSON(ROUTES.ideaStats, ideaFilters()).done(showIdeaStats); }

    // Same card as on the schedule: klinik / picture, title, pilar + jenis and one note / PIC, reference, platforms
    function ideaCard(it) {
        var brands = it.brand || [], klinik = brands.length === 1 ? (BRAND_META[brands[0]] || {}).label || brands[0] : (brands.length ? brands.length + ' klinik' : 'Belum pilih klinik');
        var note = it.catatan ? esc(it.catatan) : '';
        if (it.approval_notes && it.status !== 'Scheduled') {
            note = (it.status === 'Rejected' ? 'Alasan reject: ' : (it.status === 'Pending' ? 'Catatan sebelumnya: ' : 'Catatan approval: ')) + esc(it.approval_notes);
        }
        if (it.status === 'Scheduled' && it.scheduled_plan) note = 'Tayang ' + W.date(it.scheduled_plan.tanggal_publish, { time: true });
        var ref = '';
        if (it.link_referensi) {
            var info = W.embedInfo(it.link_referensi);
            var href = /^https?:\/\//i.test(it.link_referensi) ? it.link_referensi : 'https://' + it.link_referensi;
            ref = '<a class="js-stop" href="' + esc(href) + '" target="_blank" rel="noopener"><i class="' + (info ? info.icon : 'fas fa-link') + ' mr-1"></i>Referensi</a>';
        }
        var meta = [it.konten_pilar].concat(it.jenis_konten || []).filter(Boolean).join(', ');
        return '<div class="cp-item cp-idea" tabindex="0" role="button" data-id="' + it.id + '"' + (brands.length ? ' style="--brand:' + brandColor(it) + '"' : '') + '>'
            + '<div class="cp-item-top">' + (brands.length ? '<span class="cp-logos">' + brands.map(brandLogo).join('') + '</span>' : '')
            + '<span class="cp-idea-klinik">' + esc(klinik) + '</span>' + (ideaStatus === 'all' ? W.pill('ide', it.status) : '') + '</div>'
            + '<div class="cp-item-body"><div class="cp-item-main">' + (it.gambar_url ? '<span class="cp-thumb"><img src="' + esc(it.gambar_url) + '" alt="" loading="lazy"></span>' : '')
            + '<div class="cp-item-text"><div class="cp-item-title">' + esc(it.judul) + '</div>'
            + (meta ? '<div class="cp-item-meta">' + esc(meta) + '</div>' : '') + (note ? '<div class="cp-item-note">' + note + '</div>' : '') + '</div></div>'
            + '<div class="cp-item-foot"><span class="pic">' + (it.assigned_to_name ? '<i class="fas fa-user" aria-hidden="true"></i>' + esc(shortName(it.assigned_to_name)) : 'Belum ada PIC') + '</span>' + ref
            + '<span class="cp-icons">' + (it.platform || []).map(function (p) { return '<span class="cp-plat" title="' + esc(p) + '">' + platformGlyph(p) + '</span>'; }).join('') + '</span></div></div></div>';
    }
    var IDEA_EMPTY = { pending: 'Tidak ada ide yang menunggu approval', approved: 'Belum ada ide yang siap dijadwalkan', scheduled: 'Belum ada ide yang dijadwalkan', rejected: 'Tidak ada ide yang di-reject', all: 'Belum ada ide' };

    var lastIdeasKey = null, ideasAt = 0;
    var IDEAS_LOADING = '<div class="wf-empty" style="grid-column:1/-1">Memuat ide…</div>';
    $('#ideaList').html(IDEAS_LOADING);
    function loadIdeas(reset, silent) {
        // the list itself is only fetched for the open tab; opening the tab fetches it
        if (!$('#ideaTab').hasClass('active')) {
            ideasAt = 0; lastIdeasKey = null;
            $('#ideaList').html(IDEAS_LOADING);
            $('#ideaMore').hide();
            loadIdeaStats();
            return;
        }
        if (reset) ideaPage = 1;
        ideasAt = Date.now();
        var params = $.extend({ status: ideaStatus, page: ideaPage }, ideaFilters());
        $.getJSON(ROUTES.ideaList, params).done(function (r) {
            if (r.stats) showIdeaStats(r.stats);
            var key = JSON.stringify([params, r]);
            if (silent && key === lastIdeasKey) return;
            lastIdeasKey = key;
            var html = (r.data || []).map(ideaCard).join('');
            if (ideaPage === 1) {
                $('#ideaList').html(html || '<div class="wf-empty" style="grid-column:1/-1">' + IDEA_EMPTY[ideaStatus] + (ideasFiltered() ? ' pada filter ini' : '') + '.'
                    + (CAN_MANAGE && ideaStatus === 'pending' ? '<div class="mt-2"><button type="button" class="btn btn-sm btn-primary js-add-idea"><i class="fas fa-plus mr-1"></i>Tambah ide</button></div>' : '') + '</div>');
            } else {
                $('#ideaList').append(html);
            }
            $('#ideaMore').toggle(!!r.has_more);
        });
    }
    $('#idea-tab').on('shown.bs.tab', function () { if (!ideasAt || (ideaPage === 1 && Date.now() - ideasAt > 2000)) loadIdeas(true, true); });

    $('#ideaStatusChips').on('click', '.btn', function () {
        $('#ideaStatusChips .btn').removeClass('active');
        $(this).addClass('active');
        ideaStatus = $(this).data('status');
        loadIdeas(true);
    });
    $('#ideaBrand, #ideaPic').on('change', function () { loadIdeas(true); });
    $('#ideaSearch').on('input', function () { clearTimeout(ideaSearchTimer); ideaSearchTimer = setTimeout(function () { loadIdeas(true); }, 350); });
    $('#ideaMore').on('click', function () { ideaPage++; loadIdeas(false); });

    $('#ideaList').on('click keydown', '.cp-idea', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        if ($(e.target).closest('.js-stop').length) return;
        e.preventDefault();
        openIdea($(this).data('id'));
    });
    $(document).on('click', '.js-idea-approve', function () {
        var id = $(this).data('id');
        W.askNote({ title: 'Approve ide ini?', note: 'optional', placeholder: 'Catatan untuk PIC (mis. angle yang diinginkan)…', confirmText: 'Approve', confirmColor: '#198754' })
            .then(function (res) { if (res) decideIdea(id, 'Approved', res.notes); });
    });
    $(document).on('click', '.js-idea-reject', function () {
        var id = $(this).data('id');
        W.askNote({ title: 'Reject ide ini?', note: 'required', placeholder: 'Alasan reject / apa yang perlu diubah…', confirmText: 'Reject', confirmColor: '#c92a2a' })
            .then(function (res) { if (res) decideIdea(id, 'Rejected', res.notes); });
    });
    function decideIdea(id, status, notes) {
        $.post('/marketing/content-list/' + id + '/approve', { approval_status: status, approval_notes: notes })
            .done(function () { W.toast(status === 'Approved' ? 'Ide di-approve' : 'Ide di-reject'); ideaGuard.close(); loadIdeas(true); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
    }
    $(document).on('click', '.js-idea-schedule', function () {
        $.getJSON('/marketing/content-list/' + $(this).data('id') + '/schedule-payload')
            .done(function (src) { afterIdea(function () { prepareNewPlan({ source: src }); }); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
    });
    $(document).on('click', '.js-idea-open-plan', function () { var plan = $(this).data('plan'); afterIdea(function () { openPlan(plan); }); });
    // the idea's window closes before the content's window opens
    function afterIdea(fn) { $ideaModal.one('hidden.bs.modal', fn); ideaGuard.close(); }
    $(document).on('click', '.js-idea-delete', function () {
        var id = $(this).data('id');
        W.askNote({ title: 'Hapus ide ini?', text: 'Data yang dihapus tidak dapat dikembalikan.', confirmText: 'Hapus', confirmColor: '#c92a2a' }).then(function (res) {
            if (!res) return;
            $.ajax({ url: '/marketing/content-list/' + id, method: 'DELETE' })
                .done(function () { W.toast('Ide dihapus'); ideaGuard.close(); loadIdeas(true); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    });

    // ---- idea form
    var $ideaModal = $('#contentListModal'), $ideaForm = $('#contentListForm');
    var ideaGuard = formGuard($ideaModal, $ideaForm);
    // Footer of the idea's window: its decisions, or only "Simpan" once something was changed
    var ideaCan = {};
    function ideaButtons() {
        var isNew = $ideaForm.attr('data-action') === 'store', dirty = !isNew && ideaGuard.dirty();
        $ideaModal.find('.js-idea-act').each(function () {
            var act = $(this).data('can');
            $(this).toggle(!isNew && !!ideaCan[act] && (act === 'delete' || !dirty));
        });
        $('#btnSaveContentList').toggle(CAN_MANAGE && (isNew || (dirty && !!ideaCan.edit)));
        $('#clClose').toggle(isNew || !CAN_MANAGE);
    }
    $ideaForm.on('input change', ideaButtons);
    $ideaModal.on('shown.bs.modal', ideaButtons);
    $('.cl-select2').each(function () {
        if (!$.fn.select2) return;
        $(this).select2(select2Options($(this), $ideaModal));
    });

    function renderIdeaImage(src) {
        var $p = $('#cl_gambar_preview').empty();
        if (!src) return;
        var $wrap = $('<div class="cl-preview"><img alt=""></div>');
        $wrap.find('img').attr('src', src);
        if (CAN_MANAGE && !$('#cl_judul').prop('disabled')) {
            $('<button type="button" class="cp-ref-remove" title="Hapus gambar">&times;</button>').on('click', function () {
                $('#cl_gambar_referensi').val('');
                $('#cl_remove_gambar').val('1');
                renderIdeaImage(null);
                ideaButtons();
            }).appendTo($wrap);
        }
        $p.append($wrap);
    }
    function previewIdeaFile(file) {
        $('#cl_remove_gambar').val('0');
        var reader = new FileReader();
        reader.onload = function (ev) { renderIdeaImage(ev.target.result); };
        reader.readAsDataURL(file);
    }
    function setIdeaImage(file) {
        if (!file || !/^image\//.test(file.type || '')) return;
        try { var dt = new DataTransfer(); dt.items.add(file); $('#cl_gambar_referensi')[0].files = dt.files; } catch (e) { return; }
        setIdeaMore(true); // a pasted screenshot must be visible
        previewIdeaFile(file);
        ideaButtons();
    }

    // Optional idea fields sit behind "Detail tambahan"; opened automatically when they hold data
    function setIdeaMore(open) {
        $('#clMore').toggle(open);
        $('#clMoreToggle').attr('aria-expanded', open).toggle(!open);
    }
    $('#clMoreToggle').on('click', function () { setIdeaMore(true); });
    $('#cl_gambar_drop').on('click keydown', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        if (!$('#cl_judul').prop('disabled')) $('#cl_gambar_referensi').trigger('click');
    });
    $('#cl_gambar_referensi').on('change', function () { if (this.files && this.files[0]) previewIdeaFile(this.files[0]); });
    $(document).on('paste', function (e) {
        if (!$ideaModal.hasClass('show') || !CAN_MANAGE || $('#cl_judul').prop('disabled')) return;
        var items = (e.originalEvent.clipboardData || {}).items || [];
        for (var i = 0; i < items.length; i++) {
            if (items[i].type && items[i].type.indexOf('image/') === 0) { e.preventDefault(); setIdeaImage(items[i].getAsFile()); return; }
        }
    });

    // Editing: wider modal with the Riwayat panel on the right; new idea: compact form only
    function showIdeaSide(show) {
        $('#clHistoryWrap').toggle(show);
        $('#clMain').toggleClass('col-lg-8', show);
        $('#clDialog').toggleClass('modal-xl', show).toggleClass('modal-lg', !show);
    }

    function openIdea(id) {
        $ideaForm[0].reset();
        $ideaForm.attr('data-action', id ? 'update' : 'store').attr('data-id', id || '');
        $ideaModal.find('.cl-select2').val(null).trigger('change.select2');
        $ideaModal.find('.js-chip-picker').val([]).trigger('change.select2');
        $('#cl_remove_gambar').val('0');
        $('#clResubmitNote').hide();
        showIdeaSide(false);
        $ideaForm.find('input, textarea, select').not('[type=hidden]').prop('disabled', !CAN_MANAGE);
        $ideaModal.find('.js-chip-picker').val([]).trigger('change.select2');
        $('#cl_gambar_drop').toggle(CAN_MANAGE);
        renderIdeaImage(null);
        setIdeaMore(false);
        ideaCan = {};
        $('#btnSaveContentList').html('<i class="fas fa-paper-plane mr-1"></i> ' + (id ? 'Simpan' : 'Simpan & Ajukan'));

        if (!id) {
            $('#contentListModalLabel').text('Ide Konten Baru');
            ideaGuard.clean();
            ideaButtons();
            $ideaModal.modal('show');
            return;
        }
        $.getJSON('/marketing/content-list/' + id).done(function (r) {
            $('#contentListModalLabel').text('Ide Konten #' + r.id);
            $('#cl_judul').val(r.judul || '');
            setBrands($('#cl_brand'), r.brand);
            $('#cl_platform').val(r.platform || []).trigger('change.select2');
            $('#cl_jenis_konten').val(r.jenis_konten || []).trigger('change.select2');
            $('#cl_konten_pilar').val(r.konten_pilar || '').trigger('change.select2');
            $('#cl_assigned_to').val(r.assigned_to || '').trigger('change.select2');
            $('#cl_link_referensi').val(r.link_referensi || '');
            $('#cl_catatan').val(r.catatan || '');
            if (r.display_status === 'Scheduled') {
                // scheduled ideas are read-only here; changes happen in the Content Plan
                $ideaForm.find('input, textarea, select').not('[type=hidden]').prop('disabled', true);
                $ideaModal.find('.js-chip-picker').trigger('change.select2');
                $('#cl_gambar_drop').hide();
                $('#clResubmitNote').html('Ide ini sudah dijadwalkan. Ubah detailnya lewat <strong>Lihat jadwal</strong>.').show();
            } else if (r.display_status === 'Approved' || r.display_status === 'Rejected') {
                $('#clResubmitNote').html('Status saat ini <strong>' + esc(r.display_status) + '</strong>. Menyimpan perubahan akan mengembalikan ide ke <strong>Menunggu Approval</strong>.').show();
                $('#btnSaveContentList').html('<i class="fas fa-paper-plane mr-1"></i> Simpan & Ajukan Ulang');
            }
            renderIdeaImage(r.gambar_url);
            setIdeaMore(!!((r.brand || []).length || r.konten_pilar || r.assigned_to || r.link_referensi || r.catatan || r.gambar_url));
            $('#clTimeline').html(W.timeline(r.timeline, IDEA_ACTIONS));
            showIdeaSide(true);
            ideaCan = $.extend({}, r.can, { plan: r.display_status === 'Scheduled' && !!r.scheduled_plan_id });
            $ideaModal.find('.js-idea-act').data('id', r.id).data('plan', r.scheduled_plan_id);
            ideaGuard.clean();
            ideaButtons();
            $ideaModal.modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
    }
    $(document).on('click', '.js-add-idea', function () { openIdea(null); });

    // The header button follows the open tab, so "idea or schedule?" is answered by where the user is
    // "Konten Baru" is always visible; the chooser explains idea (needs approval) vs schedule directly
    $('#btnNewContent').on('click', function () { $('#newContentModal').modal('show'); });
    $('#newContentModal').on('click', '.cp-choice', function () {
        var choice = $(this).data('choice');
        $('#newContentModal').one('hidden.bs.modal', function () {
            if (choice === 'idea') {
                $('#idea-tab').tab('show');
                openIdea(null);
            } else if (choice === 'ready') {
                $('#idea-tab').tab('show');
                $('#ideaStatusChips [data-status="approved"]').trigger('click');
            } else if (choice === 'routine') {
                newRoutine();
            } else {
                prepareNewPlan({ date: moment().format('YYYY-MM-DD') });
            }
        }).modal('hide');
    });

    $ideaForm.on('submit', function (e) {
        e.preventDefault();
        var missing = [];
        if (!$.trim($('#cl_judul').val())) missing.push('Judul');
        if (!($('#cl_platform').val() || []).length) missing.push('Platform');
        if (!($('#cl_jenis_konten').val() || []).length) missing.push('Jenis konten');
        if (missing.length) { Swal.fire('Lengkapi dulu', missing.join(', ') + ' wajib diisi.', 'warning'); return; }

        var action = $ideaForm.attr('data-action'), id = $ideaForm.attr('data-id');
        var fd = new FormData(this);
        if (action === 'update') fd.append('_method', 'PUT');
        var $btn = $('#btnSaveContentList'), original = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan…');
        $.ajax({ url: action === 'update' ? '/marketing/content-list/' + id : ROUTES.ideaStore, method: 'POST', data: fd, processData: false, contentType: false })
            .done(function (res) {
                ideaGuard.close();
                W.toast(action === 'store' ? 'Ide diajukan, menunggu approval' : (res && res.resubmitted ? 'Disimpan & diajukan ulang' : 'Perubahan disimpan'));
                loadIdeas(true);
            })
            .fail(function (xhr) { Swal.fire('Gagal menyimpan', W.errorMessage(xhr), 'error'); })
            .always(function () { $btn.prop('disabled', false).html(original); });
    });

    // ---- reference link preview (Instagram / TikTok / YouTube) under both link fields
    var previewTimer = null;
    function refreshLinkPreviews() {
        W.linkPreview($('#cl_link_preview'), $('#cl_link_referensi').val());
        W.linkPreview($('#cp_link_preview'), $('#link_referensi').val());
    }
    $('#cl_link_referensi, #link_referensi').on('input change', function () {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(refreshLinkPreviews, 500);
    });
    $ideaModal.on('shown.bs.modal', refreshLinkPreviews);
    $planModal.on('shown.bs.modal', refreshLinkPreviews);
    // stop videos and free the iframes when a modal closes
    $ideaModal.add($planModal).on('hidden.bs.modal', function () {
        W.linkPreview($('#cl_link_preview'), '');
        W.linkPreview($('#cp_link_preview'), '');
    });

    // ---- "Pasang di HP": add Content Plan to the phone's home screen (opens like an app, no browser bar)
    var installPrompt = null;
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    var isPhone = window.matchMedia('(max-width: 767.98px)').matches;
    $('#btnInstallApp').toggle(isPhone && !isStandalone);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); installPrompt = e; });
    $('#btnInstallApp').on('click', function () {
        if (installPrompt) {
            installPrompt.prompt();
            installPrompt.userChoice.then(function () { installPrompt = null; });
            return;
        }
        var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
        Swal.fire({
            title: 'Pasang di layar utama',
            html: ios
                ? '<div class="text-left">1. Buka halaman ini di <b>Safari</b>.<br>2. Ketuk tombol <b>Bagikan</b> <i class="fas fa-share-square"></i>.<br>3. Pilih <b>Tambah ke Layar Utama</b>.</div>'
                : '<div class="text-left">1. Ketuk menu <b>⋮</b> di pojok kanan atas Chrome.<br>2. Pilih <b>Tambahkan ke layar utama</b> / <b>Instal aplikasi</b>.<br>3. Ketuk <b>Tambahkan</b>.</div>',
            confirmButtonText: 'Mengerti'
        });
    });

    // =================================================================== KONTEN RUTIN
    // Made once, uploaded on fixed days: on the board each day only needs "Sudah upload" (or "Lewati")
    var ROUTINE_URL = @json(url('/marketing/content-routine'));
    var ME = @json(auth()->id());
    var routineByKey = {};
    var currentRoutine = null;
    var RT_STATE = {
        posted: { cls: 'green', label: 'Published' },
        skipped: { cls: 'gray', label: 'Dilewati' },
        late: { cls: 'red', label: 'Terlewat' },
        due: { cls: 'blue', label: 'Hari ini' },
        upcoming: { cls: 'gray', label: 'Terjadwal' }
    };
    function routinePill(state) {
        var s = RT_STATE[state] || RT_STATE.upcoming;
        return '<span class="wf-pill st-' + s.cls + '">' + s.label + '</span>';
    }

    // one-line card: klinik, time, title, tick (= sudah upload). "Lewati" and the links are in its window (click the line)
    function routineLine(o) {
        var state = (RT_STATE[o.state] || RT_STATE.upcoming).label, open = o.state !== 'posted' && o.state !== 'skipped';
        var info = [o.judul, (o.brand || []).map(function (b) { return (BRAND_META[b] || {}).title || b; }).join(', '),
            state + (o.done_at ? ' ' + liveWhen(o.done_at, o.date) : '') + (o.late_by ? ', telat ' + o.late_by : '') + (o.state === 'skipped' && o.notes ? ': ' + o.notes : ''),
            'PIC ' + (o.assigned_to_name || 'semua tim'), (o.platforms || []).map(function (p) { return p.name; }).join(', '), o.days_label].filter(Boolean).join('\n');
        // future days too: posts are often scheduled ahead in the platform's own scheduler
        var check = open && CAN_MANAGE
            ? '<button type="button" class="cp-rt-check js-stop js-rt-post" data-key="' + esc(o.key) + '" title="Tandai sudah upload" aria-label="Tandai sudah upload: ' + esc(o.judul) + '"><i class="fas fa-check"></i></button>'
            : (o.state === 'posted' ? '<span class="cp-rt-check"><i class="fas fa-check"></i></span>' : (o.state === 'skipped' ? '<span class="skip">Dilewati</span>' : ''));
        var color = brandColor(o);
        return '<div class="cp-rt-line is-' + o.state + '" tabindex="0" role="button" data-routine="' + o.routine_id + '" data-key="' + esc(o.key) + '" title="' + esc(info) + '"' + (color ? ' style="--brand:' + color + '"' : '') + '>'
            + '<span class="cp-logos">' + (o.brand || []).map(brandLogo).join('') + '</span><span class="h">' + esc(o.time.replace(':', '.')) + '</span><span class="t">' + esc(o.judul) + '</span><span class="sr-only">' + state + '</span>' + check + '</div>';
    }

    function routineBox(list) {
        if (!list || !list.length) return '';
        return '<div class="cp-rt-box" role="group" aria-label="Konten rutin">' + list.slice().sort(function (a, b) { return a.time < b.time ? -1 : (a.time > b.time ? 1 : 0); }).map(routineLine).join('') + '</div>';
    }

    function afterRoutineChange(message) {
        W.toast(message);
        loadBoard({ silent: true });
        if (currentRoutine && $('#routineModal').hasClass('show')) openRoutine(currentRoutine.id);
    }

    function postRoutine(o) {
        var platforms = (o.platforms || []).map(function (p) { return p.name; });
        W.askNote({
            title: 'Sudah upload?',
            html: '<div class="text-left"><div class="small text-muted mb-2">“' + esc(o.judul) + '” · ' + esc(W.date(o.date)) + '</div>'
                + (o.state === 'upcoming' ? '<div class="small mb-2"><i class="far fa-clock mr-1"></i>Tanggal ini belum tiba: tandai bila postingannya sudah dijadwalkan di aplikasi sosmed.</div>' : '')
                + tayangInput(o.date + ' ' + o.time, false)
                + platforms.map(function (p) {
                    return '<label class="d-block mt-2 mb-1" style="text-transform:none">Link ' + esc(p) + ' <span class="text-muted small">(opsional)</span></label>'
                        + '<input class="swal2-input m-0 w-100 js-rt-link" data-platform="' + esc(p) + '" placeholder="https://…">';
                }).join('') + '</div>',
            confirmText: 'Sudah upload',
            confirmColor: '#198754',
            preConfirm: function () {
                var out = {};
                $('.js-rt-link').each(function () { var v = $.trim($(this).val()); if (v) out[$(this).data('platform')] = v; });
                var jam = readTayang(false);
                if (!jam) return false;
                return { links: out, jam: jam };
            }
        }).then(function (res) {
            if (!res) return;
            $.post(ROUTINE_URL + '/' + o.routine_id + '/post', { tanggal: o.date, link_publikasi: res.value.links, jam_tayang: res.value.jam })
                .done(function () { afterRoutineChange('Tercatat sudah upload'); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    }

    function skipRoutine(o) {
        W.askNote({
            title: 'Lewati ' + W.date(o.date) + '?', text: '“' + o.judul + '” tidak diupload hari itu.',
            note: 'required', placeholder: 'Alasan, mis. klinik tutup / libur nasional', confirmText: 'Lewati', confirmColor: '#6c757d'
        }).then(function (res) {
            if (!res) return;
            $.post(ROUTINE_URL + '/' + o.routine_id + '/skip', { tanggal: o.date, notes: res.notes })
                .done(function () { afterRoutineChange('Hari ini dilewati'); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    }

    function undoRoutine(o) {
        W.askNote({ title: 'Batalkan catatan ' + W.date(o.date) + '?', text: 'Hari ini kembali menjadi belum diupload.', confirmText: 'Batalkan catatan', confirmColor: '#c92a2a' })
            .then(function (res) {
                if (!res) return;
                $.post(ROUTINE_URL + '/' + o.routine_id + '/undo', { tanggal: o.date })
                    .done(function () { afterRoutineChange('Catatan dibatalkan'); })
                    .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
            });
    }

    // occurrences come from the board or from the open routine's history
    function findOccurrence(key) {
        if (routineByKey[key]) return routineByKey[key];
        return ((currentRoutine && currentRoutine.history) || []).filter(function (o) { return o.key === key; })[0];
    }
    $(document).on('click', '.js-rt-post', function (e) { e.stopPropagation(); var o = findOccurrence($(this).data('key')); if (o) postRoutine(o); });
    $(document).on('click', '.js-rt-skip', function (e) { e.stopPropagation(); var o = findOccurrence($(this).data('key')); if (o) skipRoutine(o); });
    $(document).on('click', '.js-rt-undo', function (e) { e.stopPropagation(); var o = findOccurrence($(this).data('key')); if (o) undoRoutine(o); });

    // ---- modal: form on the left, last 30 days on the right
    var $rtModal = $('#routineModal'), $rtForm = $('#routineForm');
    var rtGuard = formGuard($rtModal, $rtForm);

    function setRoutineLayout(saved) {
        $('#rtSide').toggle(saved);
        $('#rtMain').toggleClass('col-lg-7', saved);
        $rtModal.find('.modal-dialog').toggleClass('modal-xl', saved).toggleClass('modal-lg', !saved);
        $('#rtDelete').toggle(saved && CAN_MANAGE);
        $('#rtActiveWrap').toggle(saved);
    }

    function fillRoutineForm(r) {
        $rtForm[0].reset();
        $('#rt_judul').val(r.judul || '');
        setBrands($('#rt_brand'), r.brand || []);
        $('#rt_platform').val(r.platform || []).trigger('change.select2');
        $('#rt_jenis_konten').val(r.jenis_konten || []).trigger('change.select2');
        $('#rt_days').val((r.days || []).map(String)).trigger('change.select2');
        $('#rt_jam').val(r.jam || '09:00');
        $('#rt_start').val(r.start_date || moment().format('YYYY-MM-DD'));
        $('#rt_end').val(r.end_date || '');
        $('#rt_assigned').val(r.assigned_to ? String(r.assigned_to) : '');
        $('#rt_asset').val(r.asset_link || '');
        $('#rt_caption').val(r.caption || '');
        $('#rt_catatan').val(r.catatan || '');
        $('#rt_active').prop('checked', r.is_active !== false);
        $rtForm.find('input, textarea, select').prop('disabled', !CAN_MANAGE);
        $rtForm.find('.js-chip-picker').trigger('change.select2');
        $('.js-rt-days').toggle(CAN_MANAGE);
    }

    function newRoutine() {
        currentRoutine = null;
        $('#routineTitle').text('Konten rutin baru');
        // the creator usually uploads it: PIC defaults to the current user
        var self = $('#rt_assigned option[value="' + ME + '"]').length ? ME : null;
        fillRoutineForm({ days: [1, 2, 3, 4, 5, 6, 7], jam: '09:00', start_date: moment().format('YYYY-MM-DD'), assigned_to: self });
        setRoutineLayout(false);
        rtGuard.clean();
        $rtModal.modal('show');
    }

    function historyRow(o) {
        var links = (o.platforms || []).filter(function (p) { return p.url; }).map(function (p) {
            return '<a class="cp-plat" href="' + esc(p.url) + '" target="_blank" rel="noopener" title="Lihat postingan ' + esc(p.name) + '">' + platformGlyph(p.name) + '</a>';
        }).join(' ');
        // posted: when it went live, and (if different) when / by whom it was checked off
        var recorded = o.recorded_at && o.done_at && Math.abs(moment(o.recorded_at).diff(moment(o.done_at), 'minutes')) > 5
            ? ' · dicatat ' + W.date(o.recorded_at, { weekday: false, time: true }) : '';
        var who = o.state === 'posted'
            ? 'Tayang ' + (o.done_at ? moment(o.done_at).format('HH.mm') : '-') + (o.late_by ? ' <span class="cp-tag cp-tag-rev">telat ' + esc(o.late_by) + '</span>' : '')
                + recorded + ' oleh ' + esc(o.done_by || '')
            : (o.state === 'skipped' ? esc(o.notes || '') : (o.state === 'late' ? 'Belum diupload' : 'Jam ' + esc(o.time.replace(':', '.'))));
        var actions = '';
        if (CAN_MANAGE) {
            if (o.state === 'posted' || o.state === 'skipped') {
                actions = '<button type="button" class="btn btn-link text-muted js-rt-undo" data-key="' + esc(o.key) + '">Batalkan</button>';
            } else {
                actions = '<button type="button" class="btn btn-success js-rt-post" data-key="' + esc(o.key) + '">Sudah upload</button>'
                    + '<button type="button" class="btn btn-light js-rt-skip" data-key="' + esc(o.key) + '">Lewati</button>';
            }
        }
        return '<div class="cp-rt-row"><div class="cp-rt-row-date">' + esc(W.date(o.date)) + '</div>'
            + '<div class="cp-rt-row-body">' + routinePill(o.state) + '<div class="wf-meta mt-1">' + who + (links ? ' ' + links : '') + '</div></div>'
            + (actions ? '<div class="cp-rt-row-actions">' + actions + '</div>' : '') + '</div>';
    }

    function openRoutine(id) {
        $.getJSON(ROUTINE_URL + '/' + id).done(function (r) {
            currentRoutine = r;
            $('#routineTitle').html('<i class="fas fa-redo-alt mr-2 text-muted"></i>' + esc(r.judul)
                + ' <span class="wf-muted small font-weight-normal">· ' + esc(r.days_label) + ' ' + esc(r.jam.replace(':', '.')) + '</span>'
                + (!r.is_active ? ' <span class="wf-pill st-gray ml-1">Nonaktif</span>' : ''));
            fillRoutineForm(r);
            $('#rtScore').text('Bulan ini ' + r.month_posted + '/' + r.month_total + ' · ' + r.month_on_time + ' tepat waktu')
                .attr('title', 'Diupload / hari terjadwal (tanpa yang dilewati); tepat waktu = tayang paling lambat 30 menit dari jadwal')
                .toggle(r.month_total > 0);
            $('#rtHistory').html((r.history || []).length ? r.history.map(historyRow).join('') : '<div class="wf-empty py-3">Belum ada hari upload.</div>');
            $('#rtTimeline').html(W.timeline(r.timeline));
            setRoutineLayout(true);
            rtGuard.clean();
            if (!$rtModal.hasClass('show')) $rtModal.modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Konten rutin tidak ditemukan.'), 'error'); });
    }

    $('.js-rt-days').on('click', function () {
        $('#rt_days').val(String($(this).data('days')).split(',')).trigger('change');
    });

    $rtForm.on('submit', function (e) {
        e.preventDefault();
        var missing = [];
        if (!$.trim($('#rt_judul').val())) missing.push('Judul');
        if (!($('#rt_platform').val() || []).length) missing.push('Platform');
        if (!($('#rt_days').val() || []).length) missing.push('Hari');
        if (!$('#rt_jam').val()) missing.push('Jam upload');
        if (!$('#rt_start').val()) missing.push('Tanggal mulai');
        if (missing.length) { Swal.fire('Lengkapi dulu', missing.join(', ') + ' wajib diisi.', 'warning'); return; }

        var data = $rtForm.serializeArray();
        if (currentRoutine) {
            data.push({ name: '_method', value: 'PUT' }, { name: 'is_active', value: $('#rt_active').is(':checked') ? 1 : 0 });
        }
        var $btn = $('#rtSave').prop('disabled', true);
        $.post(currentRoutine ? ROUTINE_URL + '/' + currentRoutine.id : ROUTINE_URL, $.param(data))
            .done(function (r) {
                W.toast(currentRoutine ? 'Konten rutin disimpan' : 'Konten rutin dibuat, muncul di jadwal');
                var id = currentRoutine ? currentRoutine.id : r.id;
                loadBoard({ silent: true });
                openRoutine(id);
            })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); })
            .always(function () { $btn.prop('disabled', false); });
    });

    $('#rtDelete').on('click', function () {
        if (!currentRoutine) return;
        W.askNote({ title: 'Hapus konten rutin?', text: '“' + currentRoutine.judul + '” dan semua catatan uploadnya ikut terhapus. Untuk berhenti sementara, matikan saja "Aktif".', confirmText: 'Hapus', confirmColor: '#c92a2a' })
            .then(function (res) {
                if (!res) return;
                $.ajax({ url: ROUTINE_URL + '/' + currentRoutine.id, method: 'DELETE' })
                    .done(function () { rtGuard.close(); W.toast('Konten rutin dihapus'); loadBoard({ silent: true }); })
                    .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
            });
    });

    // ---- list of all routines (toolbar chip)
    function loadRoutineList() {
        $.getJSON(ROUTINE_URL).done(function (r) {
            var rows = r.data || [];
            $('#routineList').html(rows.length ? rows.map(function (x) {
                var icons = (x.platform || []).map(function (p) { return '<span class="cp-plat">' + platformGlyph(p) + '</span>'; }).join('');
                var status = !x.is_active ? '<span class="wf-pill st-gray">Nonaktif</span>' : (x.ended ? '<span class="wf-pill st-gray">Selesai</span>' : '');
                return '<div class="wf-card is-clickable cp-rt-list-item js-open-routine-list" tabindex="0" data-routine="' + x.id + '">'
                    + '<div class="d-flex align-items-center flex-wrap" style="gap:8px">'
                    + '<span class="cp-logos">' + (x.brand || []).map(brandLogo).join('') + '</span>'
                    + '<strong>' + esc(x.judul) + '</strong>' + status
                    + '<span class="ml-auto cp-icons">' + icons + '</span></div>'
                    + '<div class="wf-meta mt-1"><i class="fas fa-redo-alt mr-1"></i>' + esc(x.days_label) + ' · ' + esc(x.jam.replace(':', '.'))
                    + ' · ' + (x.assigned_to_name ? esc(x.assigned_to_name) : 'Semua tim')
                    + (x.month_total ? ' · bulan ini ' + x.month_posted + '/' + x.month_total + ' diupload' : '') + '</div></div>';
            }).join('') : '<div class="wf-empty">Belum ada konten rutin.' + (CAN_MANAGE ? ' Klik <strong>+ Konten rutin</strong> untuk membuat.' : '') + '</div>');
        });
    }
    $('#btnRoutines').on('click', function () { loadRoutineList(); $('#routineListModal').modal('show'); });
    $(document).on('click keydown', '.js-open-routine-list', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        var id = $(this).data('routine');
        $('#routineListModal').one('hidden.bs.modal', function () { openRoutine(id); }).modal('hide');
    });
    $('#routineListModal').on('click', '.js-new-routine', function () {
        $('#routineListModal').one('hidden.bs.modal', newRoutine).modal('hide');
    });

    // =================================================================== INSTAGRAM INSIGHT
    // "Update insight" (best every morning) stores today's numbers of each published Instagram post;
    // the card shows the latest numbers, the Report tab the numbers per day
    var INSIGHT_URL = @json(url('/marketing/content-insight'));

    // 12400 -> "12,4rb", 1250000 -> "1,3jt"
    function fmtNum(n) {
        if (n === null || n === undefined) return '–';
        if (n >= 1000000) return (n / 1000000).toFixed(1).replace('.0', '').replace('.', ',') + 'jt';
        if (n >= 10000) return (n / 1000).toFixed(1).replace('.0', '').replace('.', ',') + 'rb';
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function showInsightLast(iso) {
        $('#btnInsightSync').attr('title', 'Ambil views, likes, komentar dll. konten Instagram yang sudah Published. '
            + (iso ? 'Terakhir diperbarui ' + W.date(iso, { time: true }) : 'Belum pernah diperbarui'));
    }

    function syncSummary(r) {
        var parts = ['<div class="text-left small">'];
        parts.push('<div class="mb-2"><strong>' + r.updated + '</strong> konten diperbarui.</div>');
        if ((r.not_found || []).length) parts.push('<div class="mb-2"><strong>Tidak ditemukan di akun terhubung</strong> (cek link atau akunnya):<br>' + r.not_found.map(esc).join('<br>') + '</div>');
        if ((r.skipped || []).length) parts.push('<div class="mb-2"><strong>Dilewati:</strong><br>' + r.skipped.map(esc).join('<br>') + '</div>');
        if ((r.missing_metrics || []).length) parts.push('<div class="mb-2 text-muted">Metrik tidak tersedia dari Instagram: ' + r.missing_metrics.map(esc).join(', ') + '.</div>');
        if ((r.account_notes || []).length) parts.push('<div class="mb-2 text-muted">Data akun yang tidak tersedia (mis. akun &lt; 100 followers):<br>' + r.account_notes.map(esc).join('<br>') + '</div>');
        if ((r.errors || []).length) parts.push('<div class="text-danger">' + r.errors.map(esc).join('<br>') + '</div>');
        parts.push('</div>');
        return parts.join('');
    }

    function runInsightSync(planId, onDone) {
        var $btn = planId ? $('#cpInsightOne') : $('#btnInsightSync'), html = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Mengambil…');
        $.post(INSIGHT_URL + '/sync', planId ? { plan_id: planId } : {})
            .done(function (r) {
                var clean = !(r.not_found || []).length && !(r.errors || []).length && !(r.skipped || []).length && !(r.missing_metrics || []).length;
                if (clean) W.toast(r.updated + ' konten diperbarui');
                else Swal.fire({ title: 'Insight diperbarui', html: syncSummary(r), icon: r.errors.length ? 'warning' : 'info' });
                showInsightLast(moment().toISOString());
                loadBoard({ silent: true });
                if (onDone) onDone();
            })
            .fail(function (xhr) {
                if (xhr.responseJSON && xhr.responseJSON.no_account) { openIgAccounts(); return; }
                Swal.fire('Gagal', W.errorMessage(xhr), 'error');
            })
            .always(function () { $btn.prop('disabled', false).html(html); });
    }
    $('#btnInsightSync').on('click', function () { runInsightSync(null, function () { $('#analyticsTab').trigger('insight:updated'); }); });
    $('#cpInsightOne').on('click', function () {
        var id = currentPlan && currentPlan.id;
        if (id) runInsightSync(id, function () { loadInsight(id, 'Published'); });
    });

    // ---- Report tab: numbers per day (line of views + table)
    function insightChart(rows) {
        var pts = rows.filter(function (r) { return r.views !== null; });
        if (pts.length < 2) return '<div class="wf-muted small">Grafik muncul setelah ada data minimal 2 hari.</div>';
        // drawn at the box width (the Report tab may still be hidden: then 600 and scaled evenly)
        var w = Math.max(300, Math.floor($('#cpInsightChart').width() || 600)), h = 150, pad = 26, max = Math.max.apply(null, pts.map(function (r) { return r.views; })) || 1;
        var x = function (i) { return pad + i * (w - pad * 2) / (pts.length - 1); };
        var y = function (v) { return h - pad - v / max * (h - pad * 2); };
        var line = pts.map(function (r, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(r.views).toFixed(1); }).join(' ');
        var area = line + ' L' + x(pts.length - 1).toFixed(1) + ' ' + (h - pad) + ' L' + x(0).toFixed(1) + ' ' + (h - pad) + ' Z';
        var dots = pts.map(function (r, i) { return '<circle class="dot" cx="' + x(i).toFixed(1) + '" cy="' + y(r.views).toFixed(1) + '" r="3"><title>' + esc(W.date(r.tanggal)) + ': ' + fmtNum(r.views) + ' views</title></circle>'; }).join('');
        var labels = '<text x="' + pad + '" y="' + (h - 6) + '">' + esc(W.date(pts[0].tanggal, { weekday: false })) + '</text>'
            + '<text x="' + (w - pad) + '" y="' + (h - 6) + '" text-anchor="end">' + esc(W.date(pts[pts.length - 1].tanggal, { weekday: false })) + '</text>'
            + '<text x="' + pad + '" y="12">' + fmtNum(max) + ' views</text>';
        return '<svg class="cp-insight-svg" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="Views per hari">'
            + '<path class="area" d="' + area + '"/><path class="line" d="' + line + '"/>' + dots + labels + '</svg>';
    }

    /**
     * Instagram numbers come in by themselves ("Update insight"); the manual report is only for the other
     * platforms of the content (TikTok, YouTube, …), so an Instagram-only content shows no manual form.
     * Returns whether the manual form is shown.
     */
    function applyReportMode() {
        var pf = (currentPlan && currentPlan.platform) || [];
        var ig = pf.indexOf('Instagram') !== -1;
        var others = pf.filter(function (p) { return p !== 'Instagram'; });
        var manual = !currentPlan || !ig || others.length > 0;
        $('#cpManualReport').toggle(manual);
        $('#cpManualTitle').text(ig && others.length ? 'Report manual: ' + others.join(', ') : 'Report');
        $('#cpManualHint').text(ig
            ? 'Angka Instagram terisi otomatis lewat Update insight. Isi angka ' + others.join(', ') + ' dari insight platformnya.'
            : 'Isi angka dari insight platform (mis. H+1 dan H+7).');
        return manual;
    }

    function loadInsight(planId, status) {
        var $box = $('#cpInsightBox');
        var hasIg = currentPlan && (currentPlan.platform || []).indexOf('Instagram') !== -1;
        if (!CAN_MANAGE || !planId || status !== 'Published' || !hasIg) { $box.hide(); return; }
        $box.show();
        $('#cpInsightChart').empty();
        $('#cpInsightRows').html('<tr><td colspan="7" class="wf-muted small">Memuat…</td></tr>');
        $.getJSON(INSIGHT_URL + '/plan/' + planId).done(function (r) {
            if (!currentPlan || String(currentPlan.id) !== String(planId)) return;
            var rows = r.data || [];
            $('#cpInsightChart').html(insightChart(rows));
            var cell = function (row, m) {
                return '<td>' + fmtNum(row[m]) + (row[m + '_delta'] > 0 ? '<span class="up">+' + fmtNum(row[m + '_delta']) + '</span>' : '') + '</td>';
            };
            $('#cpInsightRows').html(rows.length ? rows.slice().reverse().map(function (row) {
                return '<tr><td>' + esc(W.date(row.tanggal)) + '</td>' + ['views', 'reach', 'likes', 'comments', 'saves', 'shares'].map(function (m) { return cell(row, m); }).join('') + '</tr>';
            }).join('') : '<tr><td colspan="7" class="wf-muted small">Belum ada data. Klik <strong>Update konten ini</strong> (link Instagram harus terisi).</td></tr>');
        });
    }

    // ---- connected accounts
    function loadIgAccounts() {
        return $.getJSON(INSIGHT_URL + '/accounts').done(function (r) {
            showInsightLast(r.last_synced_at);
            $('#igAccountList').html((r.data || []).length ? r.data.map(function (a) {
                var brand = a.brand && BRAND_META[a.brand] ? BRAND_META[a.brand].label : (a.brand || '');
                var expires = a.token_expires_at ? moment(a.token_expires_at) : null;
                var soon = expires && expires.diff(moment(), 'days') < 10;
                // the clinic decides where the account shows on the Analitik tab
                var clinicSelect = '<select class="form-control form-control-sm js-ig-brand" data-id="' + a.id + '" style="width:auto;display:inline-block">'
                    + '<option value="">— pilih klinik —</option>' + BRAND_LIST.map(function (b) {
                        return '<option value="' + esc(b.value) + '"' + (b.value === a.brand ? ' selected' : '') + '>' + esc(b.label) + '</option>';
                    }).join('') + '</select>';
                return '<div class="wf-card cp-ig-account"><i class="fab fa-instagram fa-lg" style="color:#E4405F"></i>'
                    + '<div class="meta"><strong>@' + esc(a.username || '?') + '</strong> ' + clinicSelect
                    + (!brand ? ' <span class="text-danger small">Pilih kliniknya</span>' : '')
                    + '<div class="wf-muted">' + (a.last_synced_at ? 'Update terakhir ' + esc(W.date(a.last_synced_at, { time: true })) : 'Belum pernah update')
                    + (expires ? ' · token s/d <span class="' + (soon ? 'text-danger font-weight-bold' : '') + '">' + esc(W.date(a.token_expires_at, { weekday: false })) + '</span>' : '') + '</div>'
                    + (a.last_error ? '<div class="text-danger">' + esc(a.last_error) + '</div>' : '') + '</div>'
                    + '<button type="button" class="btn btn-sm btn-light text-danger js-ig-remove" data-id="' + a.id + '" data-name="' + esc(a.username || '') + '">Lepas</button></div>';
            }).join('') : '<div class="wf-empty py-3">Belum ada akun terhubung.</div>');
        });
    }
    function openIgAccounts() { loadIgAccounts(); $('#igAccountsModal').modal('show'); }
    $('#btnIgAccounts').on('click', openIgAccounts);

    $('#igConnectForm').on('submit', function (e) {
        e.preventDefault();
        var token = $.trim($('#ig_token').val());
        if (!token) return;
        var $btn = $('#igConnectBtn').prop('disabled', true);
        $.post(INSIGHT_URL + '/accounts', { token: token, brand: $('#ig_brand').val() })
            .done(function (r) { $('#ig_token').val(''); W.toast('@' + r.username + ' terhubung'); loadIgAccounts(); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); })
            .always(function () { $btn.prop('disabled', false); });
    });
    $(document).on('change', '.js-ig-brand', function () {
        $.post(INSIGHT_URL + '/accounts/' + $(this).data('id'), { brand: $(this).val() })
            .done(function () { W.toast('Klinik akun disimpan'); loadIgAccounts(); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
    });
    $(document).on('click', '.js-ig-remove', function () {
        var id = $(this).data('id'), name = $(this).data('name');
        W.askNote({ title: 'Lepas @' + name + '?', text: 'Insight yang sudah tersimpan tetap ada. Update berikutnya tidak membaca akun ini lagi.', confirmText: 'Lepas', confirmColor: '#c92a2a' })
            .then(function (res) {
                if (!res) return;
                $.ajax({ url: INSIGHT_URL + '/accounts/' + id, method: 'DELETE' })
                    .done(function () { W.toast('Akun dilepas'); loadIgAccounts(); })
                    .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
            });
    });

    // =================================================================== START
    if (CAN_MANAGE) showInsightLast(@json($insightLast)); // the accounts themselves load with their window
    try { onlyMine = localStorage.getItem('cp_only_mine') === '1'; } catch (e) {}
    updateMine();
    updateWeekLabel();
    updateModeUi();
    // opened on another tab (?tab=): the page must not scroll to today's column
    loadBoard({ focusDay: moment().format('YYYY-MM-DD'), scrollPage: !new URLSearchParams(window.location.search).get('tab') });

    // =================================================================== ANALITIK
@include('marketing.content_analytics.script')

    var params = new URLSearchParams(window.location.search);
    if (params.get('tab')) showTab(params.get('tab'));
    if (params.get('open')) openPlan(params.get('open'));
    if (params.get('routine')) openRoutine(params.get('routine'));
    if (params.get('new') && CAN_MANAGE) {
        var newDate = /^\d{4}-\d{2}-\d{2}$/.test(params.get('tanggal') || '') ? params.get('tanggal') : null;
        prepareNewPlan({ date: newDate, judul: params.get('judul') || '' });
        // from a campaign of a Program Kerja
        if (/^\d+$/.test(params.get('campaign') || '')) {
            var cgBrand = $campaignGroups.filter(function () { return $(this).find('option[value="' + params.get('campaign') + '"]').length; }).data('brand');
            if (cgBrand) { setBrands($('#brand'), [cgBrand]); setCampaign(params.get('campaign')); planGuard.clean(); }
        }
    }
    if (params.get('from_design') && CAN_MANAGE) {
        $.getJSON(ROUTES.designPage + '/' + encodeURIComponent(params.get('from_design'))).done(function (d) {
            if (d.content_plan_id) { openPlan(d.content_plan_id); return; } // already linked: show that content
            if (d.jenis !== 'Konten Sosmed' || d.status === 'Dibatalkan') {
                Swal.fire('Tidak bisa', 'Hanya request desain Konten Sosmed yang masih berlaku yang bisa dijadikan Content Plan.', 'info');
                return;
            }
            prepareNewPlan({ design: d });
            W.toast('Lengkapi jadwal, platform & jenis konten. Status ikut desain (' + d.status + ').');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Request desain tidak ditemukan.'), 'error'); });
    }
    if (params.get('ig') && CAN_MANAGE) openIgAccounts();

    // Live board: refresh every 20 seconds (and right after a notification or on coming back to this
    // window); skipped while a dialog is open or a card is being dragged, redraws only what changed
    function refreshLive() {
        if (document.hidden || window._cpDragging || $('.modal.show').length || Swal.isVisible()) return;
        // one request: the open tab, which brings the counters along
        if ($('#scheduleTab').hasClass('active')) loadBoard({ silent: true });
        else if ($('#ideaTab').hasClass('active') && ideaPage === 1) loadIdeas(true, true);
        else loadIdeaStats();
    }
    setInterval(refreshLive, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshLive(); });

    // Notifications: perlu approval, siap publish, revisi masuk, ide baru, …
    MkNotify.start({
        userId: @json(auth()->id()),
        url: @json(route('workflow-notifications.feed')),
        button: '#btnNotif',
        onEvents: refreshLive,
        open: function (item) {
            // an item of this page opens in place instead of reloading
            var u = new URL(item.url, window.location.origin);
            if (u.pathname !== window.location.pathname) return false;
            // something is still being typed: ask before another content replaces it
            var busy = guards.filter(function (g) { return g.dirty(); })[0];
            if (busy) { busy.ask(function () { window.location.href = item.url; }); return true; }
            if (u.searchParams.get('open')) openPlan(u.searchParams.get('open'));
            if (u.searchParams.get('routine')) openRoutine(u.searchParams.get('routine'));
            if (u.searchParams.get('tab')) showTab(u.searchParams.get('tab'));
            return true;
        }
    });
});
</script>
@endpush
