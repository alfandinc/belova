{{-- tab Analitik of Content Plan --}}
<style>
/* the look comes from Live's shared styles (.card, .pk-kpis, .pk-dt); this is only what the figures need extra */
.ca-dates { display: none; align-items: center; gap: 6px; }
.ca-dates.is-on { display: inline-flex; }
.ca-note { font-size: 12px; color: var(--wf-muted); }
#caPeriod { margin: 0 0 12px; }
#caKpis { grid-template-columns: repeat(3, minmax(0, 1fr)); height: calc(100% - 1rem); margin: 0 0 1rem; }
#caKpis .pk-kpi { display: flex; flex-direction: column; justify-content: center; }
.ca-base-total { margin-left: auto; font-size: 14px; font-variant-numeric: tabular-nums; }
.ca-base-row { display: flex; align-items: center; gap: 10px; padding: 7px 0; font-size: 13px; }
.ca-base-row + .ca-base-row { border-top: 1px solid var(--wf-border); }
.ca-base-row .who { flex: 1 1 auto; min-width: 0; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ca-base-row .who small { display: block; font-size: 12px; color: var(--wf-muted); overflow: hidden; text-overflow: ellipsis; }
.ca-base-row .n { flex: 0 0 auto; text-align: right; font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }
.ca-base-row .n small { display: block; font-size: 12px; font-weight: 400; color: var(--wf-muted); }
#caUnlinked { margin-top: 8px; }
#caFollowerKpis { margin: 0 0 16px; }
#analyticsTab .up { color: var(--st-green-fg); } #analyticsTab .down { color: var(--wf-danger); }
@media (min-width: 992px) {
    #caKpis .pk-kpi:nth-child(4) { border-left: 0; }
    #caKpis .pk-kpi:nth-child(n+4) { border-top: 1px solid var(--wf-border); }
}
@media (max-width: 991.98px) { #caKpis { grid-template-columns: repeat(2, minmax(0, 1fr)); height: auto; } #caKpis .pk-kpi:nth-child(odd) { border-left: 0; } }

.ca-card { padding: 16px; margin-bottom: 1rem; min-width: 0; }
.ca-card-head { display: flex; align-items: center; gap: 2px 12px; flex-wrap: wrap; margin-bottom: 8px; }
.ca-card-title { font-size: 14px; font-weight: 700; margin: 0; }
.ca-card-head .ca-note { order: 3; flex: 1 1 100%; }
.ca-card-head .btn-group { margin-left: auto; }
.ca-row > div > .ca-card { height: calc(100% - 1rem); }

/* tables line up with their heading */
.ca-card .pk-dt :is(th, td):first-child { padding-left: 0 !important; }
.ca-card .pk-dt :is(th, td):last-child { padding-right: 0 !important; }
.ca-card .pk-dt tbody tr:last-child td { border-bottom: 0; }
.cp-page .ca-sort { background: none; border: 0; padding: 0; font: inherit; color: inherit; white-space: nowrap; }
.cp-page .ca-sort:hover, .cp-page .ca-sort.is-on { color: var(--wf-text); }
.ca-sort i { margin-left: 4px; font-size: 10px; }
.ca-table td.title { min-width: 220px; }
@media (max-width: 575.98px) { .ca-table td.title { min-width: 170px; } }
.ca-table td.title a, #caHighlights a { font-size: 14px; font-weight: 600; color: var(--wf-text); word-break: break-word; }
.ca-table td.title a:hover, #caHighlights a:hover { color: var(--wf-accent); }
#caHighlights .num { font-weight: 700; }
.ca-table .is-sort { font-weight: 700; }
.ca-table .ca-no { width: 26px; color: var(--wf-muted); font-variant-numeric: tabular-nums; }
.ca-meta { font-size: 12px; color: var(--wf-muted); margin-top: 2px; display: flex; flex-wrap: wrap; gap: 4px 8px; align-items: center; }
.ca-gain { color: var(--st-green-fg); }
.ca-logo { width: 18px; height: 18px; border-radius: 50%; overflow: hidden; display: inline-flex; background: #fff; box-shadow: 0 0 0 1px var(--wf-border); }
.ca-logo img { width: 100%; height: 100%; object-fit: contain; }
#analyticsTab .ca-only { font-size: 13px; font-weight: 400; text-transform: none; letter-spacing: 0; display: inline-flex; align-items: center; gap: 6px; color: var(--wf-text); cursor: pointer; margin: 0; }

/* bars like Live's rankings: no track behind them */
.ca-break-row { display: grid; grid-template-columns: minmax(110px, 180px) 1fr auto; gap: 10px; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--wf-border); font-size: 13px; }
.ca-break-row:last-child { border-bottom: 0; }
.ca-break-label { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ca-break-label small { color: var(--wf-muted); font-weight: 400; }
.ca-break-bar { height: 8px; }
.ca-break-bar span { display: block; height: 100%; border-radius: 0 4px 4px 0; background: var(--wf-accent); }
.ca-break-val { font-variant-numeric: tabular-nums; text-align: right; min-width: 150px; }
@media (max-width: 575.98px) { .ca-break-row { grid-template-columns: 1fr auto; } .ca-break-bar { grid-column: 1 / -1; order: 3; } }

/* followers per clinic */
.cp-page .js-ca-connect { color: var(--wf-accent); }
.ca-clinics { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; margin-bottom: 10px; }
.ca-clinic {
    text-align: left; border: 1px solid var(--wf-border); border-radius: 4px; padding: 12px 14px; background: transparent; color: var(--wf-text); display: flex; flex-direction: column; gap: 4px; min-width: 0;
}
button.ca-clinic { cursor: pointer; }
button.ca-clinic:hover, button.ca-clinic.is-on { border-color: var(--wf-accent); }
button.ca-clinic.is-on { background: var(--wf-surface-2); }
.ca-clinic-head { display: flex; align-items: center; gap: 8px; min-width: 0; }
.ca-clinic-head strong { font-size: .9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ca-clinic-logo { width: 26px; height: 26px; border-radius: 50%; overflow: hidden; flex: 0 0 auto; background: #fff; box-shadow: 0 0 0 1px var(--wf-border); display: inline-flex; align-items: center; justify-content: center; }
.ca-clinic-logo img { width: 100%; height: 100%; object-fit: contain; }
.ca-clinic-logo.has-bg img { padding: 3px; }
.ca-clinic-user { font-size: .76rem; color: var(--wf-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ca-clinic-num { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.2; }
.ca-clinic-num small { font-size: .74rem; font-weight: 600; color: var(--wf-muted); }
.ca-clinic-change { font-size: .76rem; font-weight: 700; }
.ca-clinic-change.up { color: var(--st-green-fg); } .ca-clinic-change.down { color: var(--wf-danger); } .ca-clinic-change.flat { color: var(--wf-muted); font-weight: 600; }
.ca-clinic .ca-warn { font-size: .74rem; color: var(--st-amber-fg); font-weight: 600; }
.ca-clinic svg { width: 100%; height: 28px; display: block; margin-top: 2px; }
.ca-clinic svg path { fill: none; stroke: var(--clinic, var(--wf-accent)); stroke-width: 1.8; }

.ca-clinics + .ca-fdetail { border-top: 1px solid var(--wf-border); margin-top: 14px; padding-top: 14px; }
.ca-clinics.is-off { display: none; }
.ca-clinics.is-off + .ca-fdetail { border-top: 0; margin-top: 0; padding-top: 4px; }
.ca-fdetail-title { font-weight: 700; font-size: 1rem; display: flex; align-items: center; gap: 8px; }
.ca-story { font-size: 13px; line-height: 1.5; margin: 6px 0 12px; }
.ca-story b { font-weight: 700; }
.ca-subtitle { font-weight: 700; font-size: .86rem; margin-bottom: 6px; }

/* charts are drawn at the real width of their box (no stretching) */
.ca-chart svg { display: block; max-width: 100%; }
.ca-chart text { fill: var(--wf-muted); font-size: 11px; font-family: inherit; }
.ca-chart .grid { stroke: var(--wf-border); stroke-width: 1; }
.ca-chart .zero { stroke: var(--wf-muted); stroke-width: 1; opacity: .6; }
.ca-chart .fline { fill: none; stroke: #E4405F; stroke-width: 2.5; stroke-linejoin: round; }
.ca-chart .farea { fill: #E4405F; opacity: .07; }
.ca-chart .fdot { fill: #E4405F; }
.ca-chart .fdot.est { fill: var(--wf-surface-solid); stroke: #E4405F; stroke-width: 1.5; }
.ca-chart .bnew { fill: #2f9e44; }
.ca-chart .bunf { fill: var(--wf-danger); }
.ca-chart .bar { fill: var(--wf-accent); opacity: .85; }
.ca-chart .bar.is-empty { fill: var(--wf-border); opacity: 1; }
.ca-chart .post { fill: var(--wf-accent); }
.ca-chart .val { fill: var(--wf-text); font-weight: 700; font-size: 10px; }
.ca-legend { display: flex; flex-wrap: wrap; gap: 4px 16px; font-size: .76rem; color: var(--wf-muted); margin: 6px 0 4px; }
.ca-legend i { display: inline-block; width: 12px; height: 8px; border-radius: 2px; margin-right: 5px; vertical-align: middle; }
.ca-legend i.line { background: #E4405F; height: 3px; }
.ca-legend i.est { width: 8px; height: 8px; border-radius: 50%; border: 1.5px solid #E4405F; background: transparent; }
.ca-legend i.new { background: #2f9e44; }
.ca-legend i.unf { background: var(--wf-danger); }
.ca-legend i.post { background: var(--wf-accent); width: 8px; height: 8px; border-radius: 50%; }
.ca-demo { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--wf-border); }
.ca-demo-title { font-size: 13px; font-weight: 600; color: var(--wf-muted); margin-bottom: 6px; }
.ca-demo-row { display: grid; grid-template-columns: 1fr 70px 44px; gap: 8px; align-items: center; font-size: .8rem; padding: 2px 0; }
.ca-demo-row .lbl { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ca-demo-row .bar { height: 7px; border-radius: 999px; background: var(--wf-surface-2); overflow: hidden; }
.ca-demo-row .bar span { display: block; height: 100%; background: #E4405F; border-radius: 999px; }
.ca-demo-row .pct { text-align: right; font-variant-numeric: tabular-nums; color: var(--wf-muted); }

.ca-loading { opacity: .5; pointer-events: none; transition: opacity .15s; }
</style>
