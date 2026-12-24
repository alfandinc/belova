
.pg-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pg-chip { border: 1px solid transparent; border-radius: 4px; padding: 4px 10px; font-size: 13px; font-weight: 600; color: var(--wf-text);
    background: var(--wf-surface-2); display: inline-flex; align-items: center; gap: 6px; line-height: 1.3; }
.pg-chip:hover { border-color: var(--wf-border); }
.pg-chip.active { background: #1761fd; color: #fff; }
.pg-unit { font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 4px; }
.pg-bar { height: 8px; border-radius: 4px; background: var(--wf-surface-2); overflow: hidden; }
.pg-bar > span { display: block; height: 100%; border-radius: 4px; }

/* tujuan chips (program form) */


/* ================= Program Kerja: shared pieces =================
   Quiet hairline rows; accent = the unit's own colour (--unit). No boxes around every number, no all-caps labels. */
.pk-st { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; line-height: 18px; white-space: nowrap; background: var(--cb); color: var(--c); }
.pk-quiet { color: var(--wf-muted); text-decoration: none; }
.pk-quiet:hover { color: var(--wf-text); }
.pk-empty { padding: 48px 16px; text-align: center; color: var(--wf-muted); }
.pk-empty p { margin-bottom: 12px; }

.pk-tab:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 2px; }

/* header sub-line + period bar */

.pk-sub { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 14px; font-size: 13px; color: var(--wf-muted); margin-top: 3px; }
.pk-track { position: relative; height: 8px; border-radius: 4px; background: var(--wf-surface-2); }
.pk-track span { position: absolute; top: 0; bottom: 0; border-radius: 4px; background: var(--c); }
.pk-track span.is-faded { opacity: .35; }
.pk-today { position: absolute; top: -4px; height: 16px; width: 2px; margin-left: -1px; background: var(--wf-text); opacity: .55; border-radius: 1px; }
.pk-axis { position: relative; height: 1.1em; }
.pk-axis span { position: absolute; top: 0; font-size: 12px; }

/* program page */
.pd-page { max-width: none; }
.pk-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 14px 24px; }
.pk-h1 { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; }
.pk-head h1 { font-size: 22px; font-weight: 700; line-height: 1.25; margin: 0; }
.pk-meta { display: flex; flex-wrap: wrap; row-gap: 2px; margin-top: 4px; font-size: 13px; line-height: 18px; color: var(--wf-muted); }
/* divider before every fact; the one at the start of each line is clipped away, also after wrapping */
.pk-meta { margin-left: -21px; clip-path: inset(0 0 0 21px); }
.pk-meta > span { position: relative; margin-left: 10px; padding-left: 11px; }
.pk-meta > span::before { content: ''; position: absolute; left: 0; top: 4px; width: 1px; height: 11px; background: var(--wf-border); }
@media (max-width: 575.98px) { .pk-head .pk-title { align-items: flex-start; } }
.pk-unit { color: var(--unit); font-weight: 700; filter: brightness(1.15); }
.pk-head-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pk-next { margin: 14px 0 0; font-size: 14px; color: var(--wf-muted); }
.pk-next .btn-link { padding: 0 0 0 6px; vertical-align: baseline; font-weight: 600; }
.pk-next.is-attn { color: var(--wf-text); font-weight: 600; }
.pk-reject { display: block; margin-top: 14px; color: var(--wf-danger); font-size: 14px; }

.pk-tabs { display: flex; flex-wrap: wrap; gap: 4px; margin: 22px 0 6px; }
.pk-tab { background: none; border: 0; border-radius: 4px; padding: 6px 12px; font-weight: 600; color: var(--wf-muted); }
.pk-tab span { font-weight: 500; margin-left: 6px; opacity: .8; }
.pk-tab:hover { color: var(--wf-text); background: var(--wf-surface-2); }
.pk-tab.active { color: var(--wf-text); background: var(--wf-surface-2); }
[data-pane] { padding-top: 6px; }
.pk-pane-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin: 6px 0 12px; }
.pk-pane-head p { margin: 0; font-size: 13px; color: var(--wf-muted); }
.pk-foot { font-size: 13px; color: var(--wf-muted); margin-top: 12px; }

.pk-eval { margin-top: 22px; }
.pk-eval h6, .pk-info h6 { font-size: 14px; font-weight: 700; margin-bottom: 6px; }
.pk-eval p { white-space: pre-wrap; max-width: 75ch; margin: 0; }

.pk-desc { max-width: 75ch; color: var(--wf-muted); margin: 8px 0 4px; }
.pk-prop { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; margin: 6px 0 4px; font-size: 14px; }
.pk-prop > i { color: var(--wf-muted); }
.pk-prop label, .pk-prop .btn { text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 500; }

.pk-info { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 32px; }
.pk-info dl { display: grid; grid-template-columns: 130px 1fr; gap: 8px 16px; margin: 0; font-size: 14px; }
.pk-info dt { font-weight: 500; color: var(--wf-muted); }
.pk-info dd { margin: 0; }
@media (max-width: 767.98px) { .pk-info { grid-template-columns: 1fr; } }

/* Catat capaian / biaya terpakai / evaluasi window */
.pk-modal fieldset { margin-bottom: 18px; }
.pk-modal .modal-xl { max-width: min(1140px, 94vw); }
.pk-modal legend { font-size: 14px; font-weight: 700; margin-bottom: 6px; }
.pk-hs-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 6px 0; border-bottom: 1px solid var(--wf-border);
    text-transform: none !important; font-weight: 500 !important; color: var(--wf-text) !important; margin: 0; }
.pk-hs-row > span:first-child small { display: block; color: var(--wf-muted); font-size: 12px; }
.pk-hs-in { display: flex; align-items: center; gap: 6px; flex: 0 0 auto; }
.pk-hs-in input { width: 150px; text-align: right; }
.pk-hs-in small { color: var(--wf-muted); width: 48px; }

/* sentence-case labels, calmer than the app-wide uppercase */
.pk-info { align-items: start; }
.pk-info dl { align-content: start; }
#pdRoot label { text-transform: none; letter-spacing: 0; }
.pk-over { color: var(--wf-danger); }

/* ================= unit logo, KPI cards, tables (program & campaign pages) ================= */
.pk-logo { width: 44px; height: 44px; border-radius: 4px; flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center;
    background: #fff; border: 1px solid var(--wf-border); overflow: hidden; }
.pk-logo img { max-width: 100%; max-height: 100%; object-fit: contain; padding: 4px; }
.pk-logo.is-text { background: var(--unit); color: #fff; font-weight: 800; font-size: 16px; border: 0; }
.pk-logo.is-sm { width: 26px; height: 26px; border-radius: 4px; font-size: 12px; }
.pk-logo.is-sm img { padding: 2px; }
.pk-title { display: flex; align-items: center; gap: 14px; min-width: 0; }
.pk-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 13px; color: var(--wf-muted); margin: 6px 0 14px; }
.pk-crumb a { color: var(--wf-muted); }
.pk-crumb a:hover { color: var(--wf-text); text-decoration: none; }
.pk-crumb i.fa-chevron-right { font-size: .6rem; opacity: .6; }

/* DataTables in this module: quiet hairline rows like the rest of the page */
.pk-dt { width: 100% !important; font-size: 14px; border-collapse: collapse !important; }
.pk-dt thead th { font-size: 13px; font-weight: 600; color: var(--wf-muted); border-bottom: 1px solid var(--wf-border) !important; border-top: 0 !important; padding: 10px 10px !important; white-space: nowrap; background: none; }
.pk-dt tbody td { padding: 12px 10px !important; border-top: 0 !important; border-bottom: 1px solid var(--wf-border); vertical-align: middle; color: var(--wf-text); background: none; }
.pk-dt tbody tr.pk-link { cursor: pointer; }
.pk-dt tbody tr.pk-link:hover td { background: var(--wf-surface-2); }
.pk-dt tbody tr.is-off td { color: var(--wf-muted); }
.pk-dt tbody tr.is-off .pk-cell-name { color: var(--wf-muted); }
#pkCgTable .pk-types { font-size: 13px; } #pkCgTable .pk-types i { display: none; } #pkCgTable .cg-start { padding: 1px 8px; margin-left: 4px; }
.pk-dt td small, .pk-dt .pk-cell-sub { display: block; color: var(--wf-muted); font-size: 12px; }
.pk-dt .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
@media (min-width: 768px) { .pk-dt .pk-col-prog { width: 24%; min-width: 150px; padding-left: 28px !important; } }
.pk-prog { display: grid; grid-template-columns: minmax(0, 1fr) 42px; gap: 10px; align-items: center; } .pk-prog b { text-align: right; } .pk-prog .pg-bar { margin: 0; }
@media (min-width: 768px) { :is(#pkTargetTable, #pkCgTable, #pkItemTable, #pkBiayaTable, #pkKontribusi) tbody td { padding-top: 9px !important; padding-bottom: 9px !important; } }
/* campaign table: one line per row; PIC and Hasil kegiatan (also on the campaign page) give way on smaller screens */
#pkCgTable .pk-types { white-space: nowrap; }
@media (min-width: 1200px) { #pkCgTable tbody td { white-space: nowrap; } }
@media (min-width: 768px) and (max-width: 1499px) { #pkCgTable tr > :nth-child(2), #pkCgTable tr > :nth-child(6) { display: none; } }
@media (min-width: 768px) and (max-width: 991px) { #pkCgTable tr > :nth-child(8) { display: none; } }

/* a promo without discount items yet */
.pk-warn-link { margin-left: 8px; font-size: 13px; font-weight: 600; white-space: nowrap; }

/* + Event / + Promo window */
.pk-errform .pk-step-error { margin: 0 0 14px; }
#itTitle small, #cqTitle small { font-size: 13px; display: block; margin-top: 2px; font-weight: 400; color: var(--wf-muted); }

/* campaign page */
.pk-uk { display: grid; grid-template-columns: minmax(0, 1fr) auto 38px; gap: 12px; align-items: baseline; padding: 1px 0; font-variant-numeric: tabular-nums; } .pk-uk b { text-align: right; }
@media (min-width: 768px) { .pk-dt .pk-col-aksi { width: 1%; padding-left: 20px !important; } }
.pk-dt tr.is-total td { font-weight: 700; background: var(--wf-surface-2); }
.pk-info h6 { margin-top: 0; } .pk-info .pk-info-h { margin-top: 22px; } .pk-info .pk-dt td, .pk-info .pk-dt th { padding-left: 0 !important; } .pk-info dd .pk-prop { margin: 0; font-size: inherit; min-height: 20px; }
.pk-dt tfoot td { font-weight: 700; border-top: 2px solid var(--wf-border); padding: 12px 10px !important; }
.pk-dt td.dataTables_empty { color: var(--wf-muted); padding: 32px 10px !important; text-align: center; }
.pk-cell-name { font-weight: 700; color: var(--wf-text); }
a.pk-cell-name:hover { color: var(--wf-accent); text-decoration: none; }
.pk-dt-tools { margin-bottom: 8px; }
.pk-dt-tools .dataTables_filter { float: none; text-align: left !important; }
.pk-dt thead th.sorting { padding-right: 26px !important; }
.pk-dt .pk-over, .pk-dt td.pk-over { color: var(--wf-danger) !important; }
.pk-dtwrap .dataTables_filter input { margin-left: 0 !important; width: 240px !important; }
.pk-dtwrap .dataTables_filter label { font-size: 0; }
.pk-types { display: inline-flex; flex-wrap: wrap; gap: 10px; white-space: nowrap; font-size: 13px; }
.pk-types span { color: var(--wf-muted); }
.pk-types i { margin-right: 4px; }
.pk-types b { color: var(--wf-text); font-weight: 600; }
.pk-type-ic { width: 30px; height: 30px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; background: var(--wf-surface-2); color: var(--wf-muted); }
.pk-type-ic.t-event { color: #e8590c; background: rgba(232,89,12,.12); }
.pk-type-ic.t-promo { color: #2f9e44; background: rgba(47,158,68,.12); }
.pk-type-ic.t-konten { color: #7048e8; background: rgba(112,72,232,.12); }
:root.theme-dark .pk-type-ic.t-event { color: #ffa94d; } :root.theme-dark .pk-type-ic.t-promo { color: #8ce99a; } :root.theme-dark .pk-type-ic.t-konten { color: #b197fc; }
.pk-mini { display: grid; grid-template-columns: minmax(0, 1fr) 70px 40px; gap: 8px; align-items: center; font-size: 13px; padding: 2px 0; }
.pk-mini .pg-bar { height: 5px; }
.pk-mini b { text-align: right; font-variant-numeric: tabular-nums; }
.pk-sec-title { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 26px 0 8px; }
.pk-sec-title h6 { margin: 0; font-size: 16px; font-weight: 700; }
.pk-sec-title h6 i { color: var(--wf-muted); margin-right: 8px; }

/* ================= form pages ================= */
.pk-form-page label { text-transform: none; font-weight: 600; letter-spacing: 0; }
.pk-form-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 18px; }
.pk-form-head h1 { font-size: 22px; font-weight: 700; margin: 0; }
.pk-step-error { margin: 0 22px 12px; padding: 10px 14px; border-radius: 4px; background: rgba(220,53,69,.1); color: var(--wf-danger); font-weight: 600; font-size: 14px; }
.pk-step-foot { display: flex; align-items: center; gap: 8px; padding: 14px 22px; border-top: 1px solid var(--wf-border); position: sticky; bottom: 0;
    background: var(--wf-surface-solid); border-radius: 0 0 4px 4px; z-index: 5; }
.pk-step-gap { flex: 1 1 auto; }
.pk-step-foot .pk-foot-sum { font-size: 14px; color: var(--wf-muted); }
.pk-step-foot .pk-foot-sum b { color: var(--wf-text); }
.pk-ctx { display: flex; align-items: center; gap: 12px; border: 1px solid var(--wf-border); border-radius: 4px; padding: 10px 14px; margin-bottom: 18px; background: var(--wf-surface-2); }
.pk-ctx b { display: block; }
.pk-ctx small { color: var(--wf-muted); }
.pk-edit-table { width: 100%; font-size: 14px; }
.pk-edit-table th { font-size: 12px; font-weight: 600; color: var(--wf-muted); padding: 6px 6px; border-bottom: 1px solid var(--wf-border); white-space: nowrap; }
.pk-edit-table td { padding: 6px 6px; border-bottom: 1px solid var(--wf-border); vertical-align: middle; }
.pk-edit-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.pk-edit-table tfoot td { font-weight: 700; border-bottom: 0; }
.pk-edit-table td .form-control { min-width: 0; }
.pk-add { margin-top: 4px; }
.pk-review { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 18px; }
@media (max-width: 991.98px) { .pk-review { grid-template-columns: 1fr; } }
.pk-review-card { border: 1px solid var(--wf-border); border-radius: 4px; padding: 14px 16px; }
.pk-review-card h6 { font-size: 14px; font-weight: 700; margin: 0 0 10px; }
.pk-review-card h6 i { color: var(--wf-muted); margin-right: 8px; }
.pk-review-card dl { display: grid; grid-template-columns: 110px 1fr; gap: 6px 12px; margin: 0; font-size: 14px; }
.pk-review-card dt { font-weight: 500; color: var(--wf-muted); }
.pk-review-card dd { margin: 0; }
/* Daftar program: filters in their own card, then a plain bordered DataTable like Rawat Jalan */
.pl-filter-card { margin-bottom: 12px; }
.pl-filterbar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: 12px 16px; }
.pl-year .pl-year-text { min-width: 64px; font-weight: 700; opacity: 1; } .pl-year.is-off { opacity: .45; }
.pl-perlu.active { background: var(--st-amber-bg) !important; color: var(--st-amber-fg) !important; border-color: var(--st-amber-fg) !important; }
.pk-perlu { display: block; margin-top: 3px; color: var(--st-amber-fg) !important; }
.pl-select { width: auto; min-width: 180px; flex: 0 1 220px; }
.pl-reset { padding-left: 4px; }
@media (max-width: 767.98px) { .pl-select { flex: 1 1 100%; } }
.pk-list-table td { vertical-align: middle !important; }
.pk-list-table tbody tr.pk-link { cursor: pointer; }
.pk-list-table tbody tr.is-off td { opacity: .75; }
.pk-list-table tbody td, .pk-list-table tbody td a:not(.btn) { color: var(--wf-text); }
.pk-list-table td small, .pk-list-table .pk-cell-sub { display: block; color: var(--wf-muted); font-size: 12px; margin-top: 2px; }
.pk-list-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.pk-list-table .pk-over { color: var(--wf-danger) !important; }
.pk-pane .dataTables_wrapper .dataTables_length label, .pk-pane .dataTables_wrapper .dataTables_filter label { text-transform: none; letter-spacing: 0; font-size: 14px; font-weight: 400; color: var(--wf-text); }
.pk-list-table .pk-col-program { min-width: 170px; } .pk-list-table .pk-col-periode { min-width: 100px; white-space: nowrap; } 
@media (min-width: 768px) and (max-width: 1400px) { .pk-list-table .pk-cg-cell { min-width: 120px; max-width: 165px; } }
@media (min-width: 768px) and (max-width: 1300px) { .pk-list-table .pk-col-periode { white-space: normal; } .pk-list-table .pk-cg-cell { min-width: 90px; max-width: 120px; } .pk-list-table td, .pk-list-table th { padding-left: 5px !important; padding-right: 5px !important; } .pk-list-table .pk-col-program { min-width: 120px !important; } .pk-list-table .btn-group-sm > .btn { padding-left: 6px; padding-right: 6px; } } .pk-list-table .pk-col-uang small { white-space: normal; }
.pk-list-table thead th { white-space: nowrap; vertical-align: middle !important; }
.pk-list-table .pk-col-capaian { min-width: 105px; } .pk-list-table .pk-col-isi { min-width: 135px; } .pk-list-table .pk-mini { grid-template-columns: minmax(0, 1fr) 40px; }
.pk-diskon { display: flex; gap: 7px; } .pk-diskon i { flex: none; width: 14px; margin-top: 3px; text-align: center; }
/* one-page forms (program, campaign): sections in one card, sticky Simpan footer */
.pk-oneform { background: var(--wf-surface-solid); border: 1px solid var(--wf-border); border-radius: 4px; }
.pk-form-sec { padding: 16px 20px; border-bottom: 1px solid var(--wf-border); scroll-margin-top: 80px; }
.pk-form-sec-t small { font-size: 13px; font-weight: 400; color: var(--wf-muted); margin-left: 4px; }
.pk-form-sec .pk-edit-table { border: 1px solid var(--wf-border); }
.pk-form-sec .pk-edit-table th { background: var(--wf-surface-2, rgba(127,127,127,.06)); padding: 6px 8px; }
.pk-form-sec .pk-edit-table td { padding: 5px 6px; }
.pk-form-sec[data-sec=info] .form-group { margin-bottom: 10px; }
.pk-form-sec[data-sec=info] .form-row { margin-bottom: -10px; }
.pk-form-sec .form-group > label { margin-bottom: 4px; font-size: 13px; }
@media (min-width: 768px) { .pk-w-periode { width: 330px; } .pk-w-date { width: 170px; } .pk-w-pic { width: 220px; } .pk-w-plafon { width: 230px; } }

.pk-form-sec .pk-edit-table td, .pk-form-sec .pk-edit-table th { border: 1px solid var(--wf-border); }
.pk-form-sec .pk-edit-table tfoot td { border-top: 2px solid var(--wf-border); }
.pk-empty-row td { text-align: center; color: var(--wf-muted); font-size: 13px; padding: 14px !important; }
.pf-t-info { display: block; color: var(--wf-muted); font-size: 12px; margin-top: 3px; line-height: 1.3; }
/* form tables: every cell aligns to the top line, controls one height (select2 included) */
.pk-form-sec .pk-edit-table td { vertical-align: top; }
.pk-form-sec .pk-edit-table tbody td.num { padding-top: 12px; }
.pk-form-sec .pk-edit-table tfoot td { vertical-align: middle; }
.pk-form-sec .pk-edit-table .form-control-sm { font-size: 13px; }
.pk-form-sec .pk-edit-table .form-control-sm, .pk-form-sec .pk-edit-table .select2-selection--single { height: 32px; }
.pk-form-sec .pk-edit-table .select2-selection--single .select2-selection__rendered { line-height: 30px; font-size: 13px; }
.pk-form-sec .pk-edit-table .select2-selection--single .select2-selection__arrow { height: 30px; }
.pk-form-sec .pk-edit-table .pf-t-src + .select2-container { margin-top: 6px; }
.pk-form-sec .pk-edit-table .select2-container { display: block; }
.pk-form-sec .pk-edit-table .pf-t-label { margin-top: 6px !important; }
.pk-form-sec .pk-edit-table .pf-del, .pk-form-sec .pk-edit-table .cf-del { height: 32px; }
.pk-form-sec .select2-selection--single { height: 38px; border-color: var(--wf-border); }
.pk-form-sec .select2-selection--single .select2-selection__rendered { line-height: 36px; }
.pk-form-sec .select2-selection--single .select2-selection__arrow { height: 36px; }
/* unit bisnis: one logo button per unit */
.pk-unit-pick { display: flex; flex-wrap: wrap; gap: 8px; }
.pk-periode { display: flex; align-items: center; gap: 6px; }
.pk-periode .select2-container, .pk-periode .input-group { flex: 1 1 0; min-width: 0; }
.pk-month-alt[readonly], .pk-date-alt[readonly] { background: var(--wf-surface, #fff); cursor: pointer; }
.pk-unit-opt { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 12px 0 6px; color: var(--wf-text); font-size: 14px; border: 1px solid var(--wf-border); border-radius: 4px; background: transparent; cursor: pointer; transition: border-color .12s, opacity .12s, box-shadow .12s; }
.pk-unit-opt .pk-logo { width: 28px; height: 28px; }
.pk-unit-pick.has-on .pk-unit-opt:not(.is-on) { opacity: .45; }
.pk-form-sec.pk-locked .table-responsive, .pk-form-sec.pk-locked .pk-add { opacity: .5; pointer-events: none; }
.pk-unit-pick .pk-unit-opt:hover { opacity: 1; }
.pk-unit-opt:hover { border-color: var(--wf-muted); }
.pk-unit-opt.is-on { border-color: var(--wf-accent); background: rgba(23,97,253,.10); box-shadow: 0 0 0 1px var(--wf-accent); }
:root.theme-dark .pk-unit-opt.is-on { background: rgba(110,168,254,.16); }
.pk-unit-opt:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 2px; }
.pk-file { display: flex; align-items: center; gap: 10px; cursor: pointer; border: 1px dashed var(--wf-border); border-radius: 4px; padding: 3px 8px; min-height: 38px; }
.pk-file:hover, .pk-file:focus-within { border-color: var(--wf-accent); }
.pk-file-name { color: var(--wf-muted); font-size: 13px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pk-form-sec-t { font-size: 16px; font-weight: 700; margin: 0 0 10px; display: flex; align-items: baseline; flex-wrap: wrap; gap: 8px; }
.pk-form-sec-t i { color: var(--wf-muted); width: 18px; text-align: center; }

.pk-oneform .pk-step-error { margin: 14px 22px 0; }
/* campaign page: + Event / + Promo / + Konten, evaluasi block, item window */
.pk-sec-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.pk-eval { margin-top: 0; }
.pk-eval-empty { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border: 1px dashed var(--wf-border); border-radius: 4px; color: var(--wf-muted); }
.pk-it-h { font-size: 14px; font-weight: 700; margin: 18px 0 6px; }
.pk-it-list { max-height: 260px; overflow-y: auto; border: 1px solid var(--wf-border); border-radius: 4px; }
.pk-it-opt { display: flex; align-items: center; gap: 10px; padding: 8px 12px; margin: 0; border-bottom: 1px solid var(--wf-border); cursor: pointer; }
.pk-it-opt:last-child { border-bottom: 0; }
.pk-it-opt:hover { background: var(--wf-surface-2); }
.pk-it-opt > span { flex: 1 1 auto; min-width: 0; }
.pk-it-opt small { display: block; color: var(--wf-muted); }
.pk-it-opt em { font-style: normal; font-size: 12px; color: var(--wf-muted); white-space: nowrap; }
.pk-it-opt.is-off { opacity: .55; cursor: not-allowed; }
.pk-hs-hint { color: var(--wf-muted); font-size: 13px; }
.pk-hs-sum { border: 1px solid var(--wf-border); border-radius: 4px; background: var(--wf-surface-2); padding: 10px 12px; margin-bottom: 12px; }
.pk-hs-sum-h { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
.pk-hs-sum pre { white-space: pre-wrap; margin: 0; font-family: inherit; font-size: 13px; color: var(--wf-text); }
#itForm .pk-it-opt, #itForm .pk-it-opt * { text-transform: none; letter-spacing: 0; font-weight: 400; } #itForm .pk-it-opt b { font-weight: 700; }

/* ===== Program detail: quieter header, one summary panel, underline tabs, budget meter + ledger ===== */
.pk-head-actions .btn:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 2px; box-shadow: none; }
.pk-act-sep { width: 1px; height: 20px; background: var(--wf-border); margin: 0 4px; }

/* what happens next: a soft strip, not a floating sentence */
.pk-next { margin: 16px 0 0; padding: 9px 14px; border-radius: 4px; background: var(--wf-surface-2); color: var(--wf-text); font-size: 14px; }
.pk-next.is-attn { box-shadow: inset 3px 0 0 var(--wf-accent); }

/* four figures in one low strip, divided by hairlines */
.pk-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border: 1px solid var(--wf-border); border-radius: 4px; background: var(--wf-surface); overflow: hidden; margin: 14px 0 0; }
.pk-kpi { padding: 8px 16px; border-left: 1px solid var(--wf-border); min-width: 0; } .pk-kpi:first-child { border-left: 0; }
.pk-kpi-l { display: flex; align-items: center; gap: 12px; font-size: 12px; line-height: 18px; color: var(--wf-muted); }
.pk-kpi-l > span { flex: 0 0 auto; } .pk-kpi-l > div { flex: 1 1 auto; margin: 0; } .pk-kpi-l .pg-bar { height: 4px; margin: 0; }
.pk-kpi-b { display: flex; align-items: baseline; gap: 8px; min-width: 0; }
.pk-kpi-v { flex: 0 0 auto; font-size: 16px; line-height: 24px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; } .pk-kpi-v.is-bad, .pk-kpi-s .pk-over { color: var(--wf-danger); }
.pk-kpi-v small { font-weight: 400; color: var(--wf-muted); } .pk-kpi-s .pk-over { font-weight: 600; }
.pk-kpi-s { min-width: 0; font-size: 12px; color: var(--wf-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pk-kpi-s .pk-types { display: inline-flex; flex-wrap: nowrap; gap: 8px; font-size: 12px; } .pk-kpi-s .pk-types i { display: none; }
@media (max-width: 991.98px) { .pk-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .pk-kpi { padding: 8px 12px; } .pk-kpi-b { flex-wrap: wrap; gap: 0 8px; } .pk-kpi-s { white-space: normal; } }
@media (max-width: 991.98px) {
    .pk-kpis .pk-kpi:nth-child(3) { border-left: 0; }
    .pk-kpis .pk-kpi:nth-child(n+3) { border-top: 1px solid var(--wf-border); }
}

/* tabs: underline on a single rule */
.pk-tabs { gap: 0; margin: 26px 0 18px; border-bottom: 1px solid var(--wf-border); }
.pk-tabs .pk-tab { border-radius: 0; padding: 10px 14px; margin-bottom: -1px; border-bottom: 2px solid transparent; background: none; }
.pk-tabs .pk-tab:not(.active):hover { background: none; color: var(--wf-text); }
.pk-tabs .pk-tab.active { background: none; color: var(--wf-accent); border-bottom-color: var(--wf-accent); }
.pk-tabs .pk-tab i { opacity: .7; }

/* Anggaran */
.pk-budget { display: grid; grid-template-columns: minmax(0, 1fr) 300px; grid-template-areas: "ledger meter" "foot foot"; gap: 0 20px; align-items: start; }
.pk-budget > .pk-meter { grid-area: meter; position: sticky; top: 76px; }
.pk-budget > .pk-ledger-wrap { grid-area: ledger; margin-top: 0; }
.pk-budget > .pk-foot { grid-area: foot; }
@media (max-width: 991.98px) { .pk-budget { grid-template-columns: minmax(0, 1fr); grid-template-areas: "meter" "ledger" "foot"; } .pk-budget > .pk-meter { position: static; } .pk-budget > .pk-ledger-wrap { margin-top: 16px; } }
.pk-meter { padding: 18px 20px; border: 1px solid var(--wf-border); border-radius: 4px; background: var(--wf-surface); }
.pk-meter-top { display: flex; flex-direction: column; gap: 10px; }
.pk-meter-right { order: 2; }
.pk-meter-l { display: block; font-size: 13px; color: var(--wf-muted); }
.pk-meter-v { display: block; font-size: 22px; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
.pk-meter-v.is-sm { font-size: 16px; font-weight: 600; }
.pk-meter.is-over .pk-meter-top > div:first-child .pk-meter-v { color: var(--wf-danger); }
.pk-meter-bar { position: relative; height: 10px; margin: 14px 0 10px; border-radius: 5px; background: var(--wf-surface-2); }
.pk-meter-in { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 5px; background: var(--unit, var(--wf-accent)); }
.pk-meter.is-over .pk-meter-in { border-radius: 5px 0 0 5px; }
.pk-meter-out { position: absolute; top: 0; bottom: 0; border-radius: 0 5px 5px 0; background: var(--wf-danger);
    background-image: repeating-linear-gradient(135deg, transparent 0 4px, rgba(255,255,255,.28) 4px 8px); }
.pk-meter-mark { position: absolute; top: -4px; bottom: -4px; width: 2px; margin-left: -1px; background: var(--wf-text); border-radius: 1px; }
.pk-meter-note { margin: 0; font-size: 13px; color: var(--wf-muted); }
.pk-meter-note .pk-over { font-weight: 600; }

.pk-ledger-wrap { margin-top: 16px; border: 1px solid var(--wf-border); border-radius: 4px; overflow-x: auto; background: var(--wf-surface); }
.pk-ledger { width: 100%; border-collapse: collapse; font-size: 14px; }
.pk-ledger th { padding: 10px 20px; font-size: 12px; font-weight: 500; color: var(--wf-muted); border-bottom: 1px solid var(--wf-border); text-align: left; }
.pk-ledger td { padding: 6px 20px; color: var(--wf-text); vertical-align: baseline; }
.pk-ledger .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; width: 150px; }
.pk-ledger td.is-nil { color: var(--wf-muted); }
.pk-ledger .pk-led-sub { display: block; font-size: 12px; color: var(--wf-muted); margin-top: 1px; }
.pk-ledger tr.pk-led-head td { padding-top: 16px; padding-bottom: 4px; }
.pk-ledger tbody tr.pk-led-head:not(:first-child) td { border-top: 1px solid var(--wf-border); }
.pk-ledger tr.pk-led-head .pk-led-name { font-weight: 700; }
.pk-ledger tr.pk-led-head .pk-led-name a { color: inherit; }
.pk-ledger tr.pk-led-head .pk-led-name a:hover { color: var(--wf-accent); text-decoration: underline; }
.pk-ledger tr.pk-led-head .pk-led-sub { display: inline; margin-left: 8px; }
.pk-ledger tr.pk-led-group td { padding-top: 8px; font-size: 13px; font-weight: 600; color: var(--wf-muted); }
.pk-ledger tr.pk-led-group td:first-child, .pk-ledger tr.pk-led-line td:first-child, .pk-ledger tr.pk-led-empty td { padding-left: 36px; }
.pk-ledger tr.pk-led-line.is-deep td:first-child { padding-left: 52px; }
.pk-ledger tr.pk-led-line td { padding-top: 5px; padding-bottom: 5px; }
.pk-ledger tbody tr:last-child td { padding-bottom: 16px; }
.pk-ledger tr.pk-led-empty td { color: var(--wf-muted); font-size: 13px; }
.pk-ledger tr.is-off td, .pk-ledger tr.is-off a { color: var(--wf-muted); }
.pk-ledger tr.is-off .pk-led-name { text-decoration: line-through; }
.pk-ledger tfoot td { padding: 12px 20px; font-size: 14px; border-top: 1px solid var(--wf-border); background: var(--wf-surface-2); }
@media (max-width: 575.98px) {
    .pk-ledger th, .pk-ledger td, .pk-ledger tfoot td { padding-left: 12px; padding-right: 12px; }
    .pk-ledger tr.pk-led-group td:first-child, .pk-ledger tr.pk-led-line td:first-child, .pk-ledger tr.pk-led-empty td { padding-left: 24px; }
    .pk-ledger tr.pk-led-line.is-deep td:first-child { padding-left: 36px; }
    .pk-ledger .num { width: auto; }
    .pk-ledger tr.pk-led-head .pk-led-sub { display: block; margin-left: 0; }
}
.pk-meter-bar { order: 1; }
.pk-ledger tr.pk-led-line .pk-led-name, .pk-ledger tr.pk-led-line td.num { font-weight: 400; }
.pk-ledger tr.pk-led-line td.num { color: var(--wf-muted); }
.pk-ledger tr.pk-led-head td.num b, .pk-ledger tfoot td b { font-weight: 700; }
@media (max-width: 575.98px) {
    .pk-tabs { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
    .pk-tabs .pk-tab { white-space: nowrap; flex: 0 0 auto; }
}

/* Rencana kontribusi on the campaign page */
.pk-form-sec #cfKontribusi td { vertical-align: middle; } .pk-form-sec #cfKontribusi td.num { padding-top: 5px; }

/* time-passed line on an achievement bar + its legend in the list header */
.pg-bar-mark { position: relative; }
.pg-bar-mark > i { position: absolute; top: -4px; bottom: -4px; width: 2px; margin-left: -1px; border-radius: 1px; background: var(--wf-text); }
.pk-cap-legend { display: block; font-weight: 400; color: var(--wf-muted); white-space: nowrap; }
.pk-cap-legend i { display: inline-block; width: 2px; height: 11px; margin-right: 4px; vertical-align: -1px; background: var(--wf-text); }
/* numbers of the program list that open a tab of the program page */
.pk-num-link { color: inherit; text-decoration: underline; text-decoration-color: var(--wf-muted); text-underline-offset: 3px; }
.pk-num-link:hover, .pk-num-link:focus { color: var(--wf-accent); text-decoration-color: currentColor; }
/* campaign names in the program list */
.pk-cg-cell { min-width: 170px; max-width: 200px; }
.pk-cg-link { display: flex; align-items: center; gap: 7px; font-size: 13px; line-height: 1.6; color: inherit; }
.pk-cg-link i { flex: none; width: 14px; font-size: 13px; text-align: center; }
.pk-cg-link span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pk-cg-link:hover, .pk-cg-link:focus { color: var(--wf-accent); }

/* ---- one font and one scale for this module; the theme gives links their own font and .form-control-sm its own size ---- */
.page-wrapper { min-width: 0; } /* flex child: without it a wide table pushes the whole page, buttons included, off the screen */
.pd-page a, .pd-page .btn, .pd-page :is(input, select, textarea, table), .pk-pane a, .pk-pane .btn, .pk-pane :is(input, select, textarea, table), .pl-filterbar :is(.btn, select),
.pk-modal a, .pk-modal .btn, .pk-modal :is(input, select, textarea, table), .wf-pagetabs a { font-family: 'GT America', sans-serif; }
.pd-page small, .pk-pane small, .pk-modal small { font-size: 12px; }
.pd-page .form-control, .pk-modal .form-control { font-size: 14px; } .pd-page .form-control-sm, .pk-pane .form-control-sm, .pl-filterbar .form-control-sm, .pk-modal .form-control-sm { font-size: 13px; }
.pk-dt, .pk-dt tbody td, .pk-list-table td, .pk-modal .modal-body { font-size: 13px; } .pk-modal .modal-title { font-size: 16px; font-weight: 700; }
.pk-list-table .pk-cell-name, .pk-dt .pk-cell-name { font-size: 14px; }

/* outline buttons: full text colour, so an active button never looks disabled */
.pd-page .btn-outline-secondary, .pk-pane .btn-outline-secondary, .pl-filterbar .btn-outline-secondary, .pk-modal .btn-outline-secondary { color: var(--wf-text); border-color: #9ba7ca; background: transparent; }
.pd-page .btn-outline-secondary:hover, .pk-pane .btn-outline-secondary:hover, .pl-filterbar .btn-outline-secondary:hover, .pk-modal .btn-outline-secondary:hover { background: var(--wf-surface-2); border-color: var(--wf-muted); }
.pk-modal .btn-outline-secondary.active, #rtMode .btn-outline-secondary.active { background: #1761fd !important; border-color: #1761fd !important; color: #fff !important; }
.pd-page .text-danger, .pk-modal .text-danger { color: var(--wf-danger) !important; }
/* Batal in the question windows is not a dangerous choice: grey, not red */
.swal2-popup:not(.swal2-toast) .swal2-cancel { background: var(--wf-surface-2) !important; background-color: #e9ecef !important; color: #212529 !important; }
html.theme-dark .swal2-popup:not(.swal2-toast) :is(.swal2-title, .swal2-html-container, .swal2-content) { color: var(--wf-text) !important; }
.swal2-popup label, .swal2-popup .swal2-input-label, .pk-modal label { text-transform: none; letter-spacing: 0; }
.pk-modal label { font-size: 13px; font-weight: 600; }

.pd-page .wf-timeline .wf-tl-head, .pd-page .wf-timeline .wf-tl-note { font-size: 13px; } .pd-page .wf-timeline .wf-meta, .pd-page .wf-meta { font-size: 12px; }

/* field errors: only the field that needs it */
.is-bad-field.form-control, .is-bad-field .select2-selection { border-color: var(--wf-danger) !important; }
.is-bad-field.pk-unit-pick .pk-unit-opt { border-color: var(--wf-danger); }
.pk-ferr { display: block; margin-top: 4px; color: var(--wf-danger); font-weight: 600; font-size: 12px; } .pk-ferr[hidden] { display: none; }

#pfTargetsLock { background: var(--wf-surface-2); border-color: var(--wf-border); color: var(--wf-text); }
.pk-edit-table thead th { color: var(--wf-text) !important; }

/* closing window */
.pk-hs-sum-h small { color: var(--wf-muted); }
.pk-hs-ikut { border: 1px solid var(--st-amber-fg); border-radius: 4px; padding: 10px 12px; margin-bottom: 12px; } .pk-hs-ikut ul { margin: 6px 0 8px; padding-left: 18px; } .pk-hs-ikut small { color: var(--wf-muted); }
.pk-check { display: flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; }
.pk-hs-group { font-weight: 700; font-size: 14px; margin: 16px 0 2px; } .pk-hs-hint + .pk-hs-group { margin-top: 4px; }
.pk-eval-sum { white-space: pre-wrap; margin: 0 0 10px; padding: 10px 14px; border-radius: 4px; background: var(--wf-surface-2); color: var(--wf-text); font-family: inherit; font-size: 13px; max-width: 75ch; }
.pk-next-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; }

/* selects in the item window as high as its other fields */
.pk-modal .pk-edit-table .select2-selection--single { height: 32px; border-color: var(--wf-border); } .pk-modal .pk-edit-table .form-control-sm { height: 32px; }
.pk-modal .pk-edit-table .select2-selection--single .select2-selection__rendered { line-height: 30px; font-size: 13px; } .pk-modal .pk-edit-table .select2-selection--single .select2-selection__arrow { height: 30px; }

#promoModal .select2-selection--single { height: 33px; } #promoModal .select2-selection--single .select2-selection__rendered { line-height: 31px; font-size: 13px; } #promoModal .select2-selection--single .select2-selection__arrow { height: 31px; }

@media (min-width: 768px) and (max-width: 1400px) { .pk-list-table .btn i { display: none; } .pk-list-table .pk-col-program { min-width: 150px; } .pk-list-table td, .pk-list-table th { padding-left: 6px !important; } }
.wf-pagetabs a span[hidden] { display: none; }

/* a table wider than its card scrolls inside the card; on a phone each row is a card */
.pk-scrollx, .pk-dtwrap { position: relative; overflow-x: auto; }
@media (max-width: 767.98px) {
    .pk-stack, .pk-stack tbody { display: block; width: 100% !important; border: 0; } .pk-stack thead { display: none; }
    .pk-stack tbody tr { display: block; overflow: hidden; border: 1px solid var(--wf-border); border-radius: 4px; padding: 6px 0; margin-bottom: 10px; }
    .pk-stack tbody td { display: block; position: relative; min-height: 34px; min-width: 0 !important; max-width: none !important; width: auto !important; border: 0 !important; padding: 7px 12px 7px 118px !important; text-align: left !important; white-space: normal !important; }
    .pk-stack tbody td::before { line-height: 1.3; content: attr(data-label); position: absolute; left: 12px; top: 7px; width: 98px; color: var(--wf-muted); font-size: 12px; }
    .pk-stack tbody td:not([data-label]) { padding-left: 12px !important; }
}
