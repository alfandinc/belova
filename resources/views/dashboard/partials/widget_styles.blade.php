{{-- Shared look of every dashboard widget (components/dash/*). Uses the --dsh-* tokens of dashboard/index. --}}
<style>
    .dsh {
        --dw-series-1: #2a78d6;
        --dw-series-2: #eb6834;
        --dw-series-3: #1baf7a;
        --dw-series-4: #eda100;
        --dw-series-5: #7c5cd6; /* Sumber Omset: Vaksin */
        --dw-series-6: #d1497f; /* Sumber Omset: Slimming */
        --dw-heat-rgb: 42, 120, 214;
        --dw-other: #b8b6ae;
        --dw-bar: #5b6b82; /* single-measure bars: neutral, so categorical hues keep one meaning */
        --dw-good: #0ca30c;
        --dw-good-ink: #006300;
        --dw-good-soft: #ecfdf3;
        --dw-warning: #fab219;
        --dw-warning-ink: #8a5a00;
        --dw-warning-soft: #fff8e6;
        --dw-critical: #d03b3b;
        --dw-critical-ink: #b42323;
        --dw-critical-soft: #fdf0f0;
        --dw-good-line: #b7e4c0;
        --dw-warning-line: #f5dc9d;
        --dw-critical-line: #f3c4c4;
        --dw-info-line: #bfdbfe;
        --dw-grid: #eef0f3;
        /* One fixed color per clinic (AppSupportDashboardClinics), same hues as the login page / sidebar accent */
        --dw-klinik-premiere: #2563eb;
        --dw-klinik-skin: #db2777;
        --dw-klinik-dental: #16a34a;
        --dw-hit: #fde68a; /* dashboard search: matched text */
        --dw-hit-ink: #1e293b;
    }

    /* Dark theme (html.theme-dark, set by the layout's theme toggle): same hues, stepped for the dark surface */
    html.theme-dark .dsh {
        --dsh-ink: #edf0f5;
        --dsh-ink-2: #c6ccda;
        --dsh-muted: #9aa3b8;
        --dsh-faint: #7d869c;
        --dsh-line: #3a4160;
        --dsh-line-soft: #343a52;
        --dsh-surface: #2c3144;
        --dsh-surface-2: #262b3c;
        --dsh-accent: #6ea8f7;
        --dsh-accent-soft: rgba(57, 135, 229, 0.16);
        --dsh-danger: #f07070;
        --dsh-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
        --dw-series-1: #3987e5;
        --dw-series-2: #d95926;
        --dw-series-3: #199e70;
        --dw-series-4: #c98500;
        --dw-series-5: #9a7fe8;
        --dw-series-6: #e0628f;
        --dw-heat-rgb: 57, 135, 229;
        --dw-other: #6b7286;
        --dw-bar: #8d98b0;
        --dw-good-ink: #4cc74c;
        --dw-good-soft: rgba(12, 163, 12, 0.14);
        --dw-warning-ink: #f5c04a;
        --dw-warning-soft: rgba(250, 178, 25, 0.13);
        --dw-critical-ink: #f07a7a;
        --dw-critical-soft: rgba(208, 59, 59, 0.16);
        --dw-good-line: rgba(12, 163, 12, 0.4);
        --dw-warning-line: rgba(250, 178, 25, 0.4);
        --dw-critical-line: rgba(208, 59, 59, 0.45);
        --dw-info-line: rgba(57, 135, 229, 0.45);
        --dw-grid: #383f58;
        --dw-klinik-premiere: #5b93f2;
        --dw-klinik-skin: #ea5d9e;
        --dw-klinik-dental: #32b768;
        --dw-hit: rgba(250, 178, 25, 0.38);
        --dw-hit-ink: #fff7e0;
    }

    html.theme-dark .dsh .dw-select,
    html.theme-dark .dsh .dw-search input,
    html.theme-dark .dsh #dashboard-daterange {
        color: var(--dsh-ink);
    }

    /*
     * Card: a flat report panel. One border, no nested boxes: sections inside are separated by hairlines
     * and whitespace, numbers carry the weight (tabular figures), color is kept for status and clinics.
     */
    .dw {
        display: flex;
        flex-direction: column;
        height: 100%;
        background: var(--dsh-surface);
        border: 1px solid var(--dsh-line);
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        min-width: 0;
        font-variant-numeric: tabular-nums;
    }

    .dw-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 20px;
        /* Header tinted with the chosen clinic theme (ClinicTheme, --wt-* on .dsh), so it stands apart from the body */
        background: rgba(var(--wt-accent-rgb, 37, 99, 235), 0.08);
        border-bottom: 1px solid rgba(var(--wt-accent-rgb, 37, 99, 235), 0.2);
        border-radius: 9px 9px 0 0;
    }

    html.theme-dark .dsh .dw-head {
        background: rgba(var(--wt-accent-rgb, 57, 135, 229), 0.16);
        border-bottom-color: rgba(var(--wt-accent-rgb, 57, 135, 229), 0.32);
    }

    .dsh .dw-head .dw-icon {
        color: var(--wt-accent-text-light, var(--dsh-accent));
    }

    html.theme-dark .dsh .dw-head .dw-icon {
        color: var(--wt-accent-text-dark, var(--dsh-accent));
    }

    .dw-head-main {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
    }

    /* Small line icon beside the title, same color as the text around it: a label, not decoration */
    .dw-icon {
        flex: 0 0 auto;
        width: 16px;
        height: 16px;
        margin-top: 2px;
        color: var(--dsh-muted);
    }

    .dw-head-text {
        min-width: 0;
    }

    .dw-title {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--dsh-ink);
        line-height: 1.35;
    }

    .dw-sub {
        font-size: 0.78rem;
        color: var(--dsh-muted);
        margin-top: 1px;
    }

    .dw-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .dw-body {
        padding: 16px 20px 18px;
        flex: 1 1 auto;
        min-width: 0;
    }

    .dw-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 20px;
        border-top: 1px solid var(--dsh-line-soft);
    }

    .dw-foot-note {
        font-size: 0.78rem;
        color: var(--dsh-muted);
    }

    .dw-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--dsh-accent);
        white-space: nowrap;
    }

    .dw-link:hover {
        color: var(--dsh-accent);
        text-decoration: underline;
    }

    .dw-link .feather {
        width: 14px;
        height: 14px;
    }

    /* Section heading: sentence case, readable, with a hairline that separates it from what came before */
    .dw-section-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--dsh-ink);
        margin: 22px 0 10px;
    }

    .dw-body > .dw-section-label:first-child,
    .dw-body > .dw-section-row:first-child {
        margin-top: 0;
    }

    /*
     * Headline numbers: an open row of figures divided by thin rules (no tiles). The negative margin +
     * overflow hide the rule in front of the first figure of every wrapped line.
     */
    .dw-stats {
        display: flex;
        flex-wrap: wrap;
        row-gap: 14px;
        margin-left: -16px;
        overflow: hidden;
    }

    .dw-stats + .dw-stats {
        margin-top: 16px !important;
        padding-top: 14px;
        border-top: 1px solid var(--dsh-line-soft);
    }

    .dw-stat {
        flex: 1 1 130px;
        margin-left: -1px;
        padding: 0 16px;
        border-left: 1px solid var(--dsh-line);
        min-width: 0;
    }

    .dw-stat-label {
        font-size: 0.76rem;
        font-weight: 500;
        color: var(--dsh-muted);
    }

    .dw-stat-value {
        margin-top: 3px;
        font-size: 1.35rem;
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: -0.01em;
        color: var(--dsh-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-stat.is-hero .dw-stat-value {
        font-size: 1.7rem;
    }

    .dw-stat.is-critical .dw-stat-value { color: var(--dw-critical-ink); }
    .dw-stat.is-warning .dw-stat-value { color: var(--dw-warning-ink); }
    .dw-stat.is-good .dw-stat-value { color: var(--dw-good-ink); }

    .dw-stat-meta {
        font-size: 0.75rem;
        color: var(--dsh-muted);
        margin-top: 2px;
    }

    /* Omset dan Target (partials/omset_target_body): same order in every card so they line up */
    .ot {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .ot-kpis {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        border: 1px solid var(--dsh-line);
        border-radius: 8px;
        background: var(--dsh-surface);
        overflow: hidden;
    }

    .ot.is-wide .ot-kpis {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .ot-kpi {
        padding: 10px 12px;
        min-width: 0;
        border-right: 1px solid var(--dsh-line-soft);
        border-bottom: 1px solid var(--dsh-line-soft);
    }

    .ot-kpi:nth-child(2n) { border-right: 0; }
    .ot-kpi:nth-last-child(-n + 2) { border-bottom: 0; }
    .ot.is-wide .ot-kpi { border-bottom: 0; border-right: 1px solid var(--dsh-line-soft); }
    .ot.is-wide .ot-kpi:last-child { border-right: 0; }

    .ot-kpi-label {
        font-size: 0.72rem;
        color: var(--dsh-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ot-kpi-value {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--dsh-ink);
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ot-kpi-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        font-size: 0.72rem;
        color: var(--dsh-muted);
        line-height: 1.5;
    }

    .ot-kpi-meta .dw-trend { margin-top: 0; font-size: 0.72rem; }

    .ot-targets {
        display: grid;
        gap: 14px;
    }

    .ot.is-wide .ot-targets {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .ot-target-head {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--dsh-ink);
        margin-bottom: 6px;
    }

    .ot-target-head strong { font-size: 0.9rem; }
    .ot-target-head strong.is-done { color: var(--dw-good-ink); }
    .ot-target-head strong.is-behind { color: var(--dw-warning-ink); }

    .ot-bar {
        position: relative;
        height: 8px;
        border-radius: 4px;
        background: var(--dsh-line-soft);
    }

    .ot-bar-fill {
        display: block;
        height: 100%;
        border-radius: 4px;
        background: var(--dw-bar);
    }

    .ot-bar.is-done .ot-bar-fill { background: var(--dw-good); }
    .ot-bar.is-behind .ot-bar-fill { background: var(--dw-warning); }

    .ot-bar-pace {
        position: absolute;
        top: -3px;
        bottom: -3px;
        width: 2px;
        margin-left: -1px;
        background: var(--dsh-ink);
        border-radius: 1px;
    }

    .ot-line {
        margin-top: 6px;
        font-size: 0.76rem;
        color: var(--dsh-ink-2);
    }

    .ot-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }

    .ot-chip {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line);
        color: var(--dsh-ink-2);
    }

    .ot-chip.is-minus { background: var(--dw-critical-soft); border-color: var(--dw-critical-line); color: var(--dw-critical-ink); }
    .ot-chip.is-plus { background: var(--dw-good-soft); border-color: var(--dw-good-line); color: var(--dw-good-ink); }

    .ot .dw-gap { margin-top: 6px; }

    /* Saldo carried from earlier months: secondary info under the month target */
    .ot-carry {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed var(--dsh-line);
    }

    .ot-carry .ot-chips { margin-top: 0; }
    .ot-chip strong.is-done { color: var(--dw-good-ink); }
    .ot-chip strong.is-behind { color: var(--dw-warning-ink); }

    .ot-ledger summary {
        cursor: pointer;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dsh-accent);
        margin-bottom: 6px;
    }

    /* Saldo table: minus = kekurangan (red), plus = kelebihan (green), text and a soft cell tint */
    .dsh .ot-ledger .dw-rank td.is-minus,
    .dsh .ot-ledger .dw-rank td.is-minus strong {
        color: var(--dw-critical-ink) !important;
        background: var(--dw-critical-soft) !important;
    }

    .dsh .ot-ledger .dw-rank td.is-plus,
    .dsh .ot-ledger .dw-rank td.is-plus strong {
        color: var(--dw-good-ink) !important;
        background: var(--dw-good-soft) !important;
    }

    .dsh .ot-ledger .dw-rank td strong { background: transparent !important; }

    @media (max-width: 767.98px) {
        .ot.is-wide .ot-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ot.is-wide .ot-targets { grid-template-columns: 1fr; }
    }

    /* x-dash.hari-praktek: praktek / libur days, click opens the libur dates */
    .dw-hari { margin-top: 8px; font-size: 0.78rem; color: var(--dsh-ink); }
    .ot-hari { margin-bottom: 10px; }
    .ot.is-wide .ot-hari { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 12px; align-items: start; }
    @media (max-width: 767.98px) { .ot.is-wide .ot-hari { grid-template-columns: 1fr; } }
    .dw-hari > summary {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        cursor: pointer;
        list-style: none;
        padding: 6px 8px;
        border: 1px solid var(--dsh-line);
        border-radius: 6px;
        background: var(--dsh-surface);
    }
    .dw-hari > summary::-webkit-details-marker { display: none; }
    .dw-hari > summary:hover { border-color: var(--dsh-accent); }
    .dw-hari > summary .feather { width: 13px; height: 13px; color: var(--dsh-muted); }
    .dw-hari-title { color: var(--dsh-muted); margin-right: 2px; }
    .dw-hari strong.is-libur { color: var(--dw-critical-ink); }
    .dw-hari-more { margin-left: auto; color: var(--dsh-accent); font-size: 0.72rem; }
    .dw-hari[open] .dw-hari-more { display: none; }
    .dw-hari-body { padding: 8px 2px 2px; }
    .dw-hari-split { color: var(--dsh-muted); }
    .dw-hari-split .is-tanpa { color: var(--dw-warning-ink); }
    .dw-hari-section { font-weight: 700; margin: 10px 0 2px; }
    .dw-hari-section:first-child { margin-top: 0; }
    .dw-hari-section span { font-weight: normal; color: var(--dsh-muted); }
    .dw-hari .dw-hari-date.is-tanpa { color: var(--dw-warning-ink); background: var(--dw-warning-soft); border-color: var(--dw-warning-line); }
    .dw-hari-month { font-weight: 600; margin: 6px 0 4px; }
    .dw-hari-month:first-child { margin-top: 0; }
    .dw-hari-month span { font-weight: normal; color: var(--dsh-muted); }
    .dw-hari-dates { display: flex; flex-wrap: wrap; gap: 4px; }
    .dw-hari-date {
        display: inline-flex;
        flex-direction: column;
        padding: 2px 7px;
        border: 1px solid var(--dsh-line);
        border-radius: 4px;
        background: var(--dsh-surface);
        font-size: 0.72rem;
        white-space: nowrap;
    }
    .dw-hari-date small { color: var(--dsh-muted); font-size: 0.66rem; white-space: normal; }
    .dw-hari-date.is-sunday,
    .dw-hari-date.is-holiday { color: var(--dw-critical-ink); background: var(--dw-critical-soft); border-color: var(--dw-critical-line); }

    /* x-dash.target-gap: what a target still needs (total + per day) */
    .dw-gap {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        margin-top: 6px;
        font-size: 0.75rem;
        line-height: 1.4;
        color: var(--dsh-ink-2);
    }

    .dw-gap strong {
        color: var(--dsh-ink);
        white-space: nowrap;
    }

    .dw-gap .feather {
        width: 13px;
        height: 13px;
        flex: 0 0 auto;
        margin-top: 2px;
        color: var(--dw-warning-ink);
    }

    .dw-gap.is-done .feather {
        color: var(--dw-good-ink);
    }

    .dw-trend {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        margin-top: 4px;
        font-size: 0.76rem;
        font-weight: 600;
    }

    .dw-trend .feather {
        width: 14px;
        height: 14px;
    }

    .dw-trend span {
        font-weight: 500;
        color: var(--dsh-muted);
        margin-left: 2px;
    }

    .dw-trend.is-good { color: var(--dw-good-ink); }
    .dw-trend.is-bad { color: var(--dw-critical-ink); }
    .dw-trend.is-flat { color: var(--dsh-muted); }

    /* Bars */
    .dw-bars {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .dw-bar {
        display: block;
        color: inherit;
    }

    a.dw-bar:hover {
        text-decoration: none;
        color: inherit;
    }

    a.dw-bar:hover .dw-bar-label {
        color: var(--dsh-accent);
    }

    .dw-bar-top {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 10px;
        font-size: 0.82rem;
        margin-bottom: 5px;
    }

    .dw-bar-label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: var(--dsh-ink-2);
        font-weight: 500;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dw-bar-value {
        font-weight: 600;
        color: var(--dsh-ink);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dw-bar-track {
        height: 6px;
        border-radius: 3px;
        background: var(--dw-grid);
        overflow: hidden;
    }

    .dw-bar-track.has-marker {
        position: relative;
        overflow: visible;
    }

    .dw-bar-fill {
        height: 100%;
        border-radius: 3px;
        background: var(--dw-bar);
        min-width: 2px;
    }

    .dw-bar-sub {
        font-size: 0.74rem;
        color: var(--dsh-muted);
        margin-top: 3px;
    }

    .dw-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 2px;
        flex: 0 0 8px;
    }

    /* Stacked composition bar: 2px surface gap between segments */
    .dw-stack {
        display: flex;
        gap: 2px;
        height: 10px;
        border-radius: 3px;
        overflow: hidden;
        background: var(--dsh-surface);
    }

    .dw-stack-seg {
        height: 100%;
        min-width: 3px;
    }

    .dw-stack-seg:first-child { border-radius: 3px 0 0 3px; }
    .dw-stack-seg:last-child { border-radius: 0 3px 3px 0; }
    .dw-stack-seg:only-child { border-radius: 3px; }

    .dw-stack-seg.is-empty {
        width: 100%;
        background: var(--dw-grid);
    }

    .dw-legend {
        list-style: none;
        margin: 10px 0 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .dw-legend li {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.8rem;
    }

    .dw-legend-label {
        flex: 1 1 auto;
        color: var(--dsh-ink-2);
        min-width: 0;
    }

    .dw-legend-value {
        font-weight: 600;
        color: var(--dsh-ink);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .dw-legend-pct {
        width: 44px;
        text-align: right;
        color: var(--dsh-muted);
        font-variant-numeric: tabular-nums;
    }

    .dw-legend.is-inline {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 6px 16px;
    }

    /* Lists */
    .dw-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .dw-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-top: 1px solid var(--dsh-line-soft);
        min-width: 0;
    }

    .dw-list > .dw-item:first-child {
        border-top: 0;
    }

    a.dw-item {
        color: inherit;
    }

    a.dw-item:hover {
        text-decoration: none;
        color: inherit;
        background: var(--dsh-surface-2);
        margin: 0 -10px;
        padding-left: 10px;
        padding-right: 10px;
        border-radius: 8px;
    }

    .dw-item-lead {
        flex: 0 0 auto;
        min-width: 44px;
        text-align: center;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dsh-ink-2);
        font-variant-numeric: tabular-nums;
    }

    .dw-item-lead small {
        display: block;
        font-size: 0.66rem;
        font-weight: 600;
        text-transform: uppercase;
        color: var(--dsh-faint);
    }

    .dw-avatar {
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line);
        color: var(--dsh-ink-2);
        font-size: 0.72rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dw-item-icon {
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line-soft);
        color: var(--dsh-ink-2);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dw-item-icon .feather {
        width: 16px;
        height: 16px;
    }

    .dw-item-main {
        flex: 1 1 auto;
        min-width: 0;
    }

    .dw-item-title {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--dsh-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-item-meta {
        font-size: 0.75rem;
        color: var(--dsh-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-item-aside {
        flex: 0 0 auto;
        text-align: right;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--dsh-ink);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dw-count {
        min-width: 26px;
        height: 22px;
        padding: 0 7px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line);
        color: var(--dsh-ink-2);
    }

    .dw-count.is-critical { background: var(--dw-critical-soft); border-color: var(--dw-critical-line); color: var(--dw-critical-ink); }
    .dw-count.is-warning { background: var(--dw-warning-soft); border-color: var(--dw-warning-line); color: var(--dw-warning-ink); }
    .dw-count.is-info { background: var(--dsh-accent-soft); border-color: var(--dw-info-line); color: var(--dsh-accent); }

    /* Status pill */
    .dw-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 4px;
        font-size: 0.72rem;
        font-weight: 600;
        line-height: 1.5;
        white-space: nowrap;
        border: 1px solid var(--dsh-line);
        background: var(--dsh-surface-2);
        color: var(--dsh-ink-2);
    }

    .dw-pill .feather {
        width: 12px;
        height: 12px;
    }

    .dw-pill.is-good { background: var(--dw-good-soft); border-color: var(--dw-good-line); color: var(--dw-good-ink); }
    .dw-pill.is-warning { background: var(--dw-warning-soft); border-color: var(--dw-warning-line); color: var(--dw-warning-ink); }
    .dw-pill.is-critical { background: var(--dw-critical-soft); border-color: var(--dw-critical-line); color: var(--dw-critical-ink); }
    .dw-pill.is-info { background: var(--dsh-accent-soft); border-color: var(--dw-info-line); color: var(--dsh-accent); }

    /* Segmented control (widget-level filter) */
    .dw-seg {
        display: inline-flex;
        padding: 3px;
        border-radius: 10px;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line);
    }

    .dw-seg label {
        margin: 0;
        cursor: pointer;
    }

    .dw-seg input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .dw-seg span {
        display: block;
        padding: 4px 11px;
        border-radius: 7px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dsh-muted);
        white-space: nowrap;
    }

    .dw-seg input:checked + span {
        background: var(--dsh-surface);
        color: var(--dsh-ink);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.1);
    }

    .dw-seg input:focus-visible + span {
        outline: 2px solid var(--dsh-accent);
    }

    .dw-select {
        height: 32px;
        padding: 0 28px 0 10px;
        border-radius: 9px;
        border: 1px solid var(--dsh-line);
        background-color: var(--dsh-surface);
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--dsh-ink-2);
        max-width: 180px;
    }

    /* Tabs + table (Buku Menu) */
    .dw-tabs {
        display: flex;
        gap: 4px;
        border-bottom: 1px solid var(--dsh-line);
        margin-bottom: 10px;
    }

    .dw-tabs a {
        padding: 8px 12px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--dsh-muted);
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
    }

    .dw-tabs a:hover {
        color: var(--dsh-ink);
        text-decoration: none;
    }

    .dw-tabs a.active {
        color: var(--dsh-accent);
        border-bottom-color: var(--dsh-accent);
    }

    .dw-search {
        position: relative;
        margin-bottom: 10px;
    }

    .dw-search .feather {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: var(--dsh-faint);
        pointer-events: none;
    }

    .dw-search input {
        width: 100%;
        height: 36px;
        padding: 0 12px 0 34px;
        border-radius: 10px;
        border: 1px solid var(--dsh-line);
        font-size: 0.85rem;
        background: var(--dsh-surface);
        color: var(--dsh-ink);
    }

    .dw-search input:focus {
        outline: none;
        border-color: var(--dw-info-line);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .dw table.dw-table {
        width: 100% !important;
        margin: 0 !important;
        font-size: 0.82rem;
        border-collapse: collapse !important;
    }

    .dw table.dw-table thead th {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--dsh-muted);
        border: 0 !important;
        border-bottom: 1px solid var(--dsh-line) !important;
        padding: 6px 8px !important;
        background: transparent;
    }

    .dw table.dw-table tbody td {
        border: 0 !important;
        border-bottom: 1px solid var(--dsh-line-soft) !important;
        padding: 8px !important;
        vertical-align: top;
        color: var(--dsh-ink-2);
    }

    .dw table.dw-table td.dw-num {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
        font-weight: 600;
        color: var(--dsh-ink);
    }

    .dw .dataTables_info,
    .dw .dataTables_paginate {
        font-size: 0.76rem;
        padding-top: 8px !important;
    }

    .dw .dataTables_paginate .page-link {
        padding: 3px 9px;
        font-size: 0.76rem;
    }

    /* Group inside a section, e.g. Tindakan medis / Vaksin / Slimming under "Tindakan terlaris" */
    .dw-sublabel {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--dsh-muted);
        margin: 12px 0 6px;
    }

    .dw-section-row + .dw-sublabel {
        margin-top: 0;
    }

    /*
     * Best sellers table (Tindakan / Obat & Produk Terlaris): a bordered table on the plain surface, so it
     * stands out on the tinted clinic card; shaded header row, a line under every row.
     * Columns # · Nama · Jumlah · Omset; Jumlah / Omset headers sort.
     */
    .dw-rank {
        width: 100%;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid var(--dsh-line);
        border-radius: 6px;
        overflow: hidden;
        background: var(--dsh-surface);
        font-size: 0.82rem;
        line-height: 1.35;
    }

    .dw-rank th {
        padding: 6px 8px;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--dsh-ink-2);
        text-align: left;
        background: var(--dsh-surface-2);
        border-bottom: 1px solid var(--dsh-line);
        white-space: nowrap;
    }

    .dw-rank td {
        padding: 6px 8px;
        border-bottom: 1px solid var(--dsh-line-soft);
        color: var(--dsh-ink-2);
        vertical-align: baseline;
    }

    .dw-rank th + th,
    .dw-rank td + td {
        border-left: 1px solid var(--dsh-line-soft);
    }

    .dw-rank tbody tr:last-of-type td,
    .dw-rank tbody tr:has(+ tr[hidden]) td {
        border-bottom: 0;
    }

    .dw-rank tbody tr:hover td {
        background: var(--dsh-surface-2);
    }

    .dw-rank .dw-rank-no {
        width: 30px;
        text-align: center;
        color: var(--dsh-faint);
        font-size: 0.74rem;
    }

    .dw-rank .dw-rank-name {
        color: var(--dsh-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-rank .dw-rank-qty {
        width: 72px;
        text-align: right;
        white-space: nowrap;
    }

    .dw-rank .dw-rank-val {
        width: 88px;
        text-align: right;
        white-space: nowrap;
    }

    /* Statistik Pasien › Sebaran wilayah: level buttons + search, applied in the browser (dashboard/index) */
    .dw-wilayah-tools {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 14px;
        margin-bottom: 14px;
    }

    .dw-wilayah-search {
        flex: 1 1 260px;
        max-width: 420px;
        margin-bottom: 0;
    }

    .dw-seg button {
        display: block;
        padding: 4px 11px;
        border: 0;
        border-radius: 7px;
        background: none;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dsh-muted);
        white-space: nowrap;
        cursor: pointer;
    }

    .dw-seg button.is-active {
        background: var(--dsh-surface);
        color: var(--dsh-ink);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.1);
    }

    .dw-seg button:focus-visible {
        outline: 2px solid var(--dsh-accent);
    }

    /* Names may wrap (Statistik Pasien wilayah: long kab/kota / kecamatan names in narrow clinic cards) */
    .dw-rank.is-wrap .dw-rank-name,
    .dw-rank.is-wrap .dw-rank-parent {
        white-space: normal;
        overflow: visible;
        overflow-wrap: anywhere;
    }

    /* "Lihat semua" rows open the item detail too */
    .dw-grid-table.is-clickable tbody tr {
        cursor: pointer;
    }

    .dw-grid-table.is-clickable tbody tr:hover td,
    .dw-grid-table.is-clickable tbody tr:focus td {
        background: var(--dsh-accent-soft);
    }

    .dw-grid-table.is-clickable tbody tr:focus {
        outline: none;
    }

    .dw-items-group {
        margin-top: 18px;
    }

    /* View switch and jenis filter side by side */
    .dw-items-views,
    .dw-items-jenis {
        margin-right: 10px;
        vertical-align: top;
    }

    /* Daftar: groups of another jenis than the filter */
    .is-jenis-hidden {
        display: none !important;
    }

    /* "Lihat semua" › Per bulan: item × month heat table (number always printed) */
    .dw-month-table td.dw-heat {
        min-width: 46px;
        padding: 8px 4px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        border-left: 2px solid var(--dsh-surface);
    }

    .dw-month-table th.text-center {
        min-width: 46px;
        padding-left: 4px;
        padding-right: 4px;
    }

    /* Per wilayah / Per usia: the items bought most, wrapping */
    .dw-area-items .dw-area-top,
    .dw-age-items .dw-area-top {
        font-size: 0.78rem;
        line-height: 1.45;
        color: var(--dsh-ink-2);
        white-space: normal;
    }

    .dw-age-items .dw-rank-name {
        width: 120px;
    }

    /* Kinerja Dokter: photo (or initials) + name + specialty */
    .dw-dokter {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .dw-dokter-photo {
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        object-fit: cover;
        background: var(--dsh-surface-2);
        border: 1px solid var(--dsh-line);
    }

    .dw-dokter-photo.is-initial {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--dsh-ink-2);
    }

    .dw-dokter-photo.is-large {
        flex-basis: 56px;
        width: 56px;
        height: 56px;
        font-size: 1rem;
    }

    .dw-dokter-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .dw-dokter-name {
        font-weight: 600;
        color: var(--dsh-ink);
        white-space: normal;
    }

    .dw-dokter-head .dw-dokter-name {
        font-size: 1.05rem;
    }

    .dw-dokter-table td.dw-rank-name {
        white-space: normal;
        padding-left: 10px;
    }

    .dw-dokter-table .dw-rank-qty {
        width: 72px;
    }

    .dw-dokter-table .dw-rank-val {
        width: 86px;
    }

    /* Specialty · omset per visit: one line, cut with … (full text in the row title) */
    .dw-dokter-table .dw-dokter-text .dw-rank-parent {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-dokter-table .dw-dokter-name {
        line-height: 1.3;
    }

    .dw-dokter-table.is-clickable tbody tr {
        cursor: pointer;
    }

    .dw-dokter-table.is-clickable tbody tr:hover td,
    .dw-dokter-table.is-clickable tbody tr:focus td {
        background: var(--dsh-accent-soft);
    }

    .dw-dokter-table.is-clickable tbody tr:focus {
        outline: none;
    }

    /*
     * Head to head (partials/dokter_compare): a label column + one column per doctor, the same widths in the
     * picker row, the comparison tables and the item tables. Each doctor keeps its chart color on top.
     */
    .dw-compare-grid {
        display: grid;
        grid-template-columns: 190px repeat(var(--dw-compare-cols, 2), minmax(0, 1fr));
        gap: 14px;
        align-items: start;
    }

    .dw-compare-head {
        padding-top: 10px;
        border-top: 3px solid var(--dw-compare-color);
        min-width: 0;
    }

    .dw-compare-head .dw-select {
        max-width: none;
    }

    .dw-compare-table {
        table-layout: fixed;
    }

    .dw-compare-table td.dw-rank-name {
        width: 190px;
        white-space: normal;
    }

    .dw-compare-table td.dw-compare-cell {
        text-align: right;
        font-weight: 600;
        color: var(--dsh-ink);
        white-space: nowrap;
    }

    .dw-compare-table td.dw-compare-cell .dw-rank-parent {
        font-weight: 400;
    }

    .dw-compare-table td.is-best {
        color: var(--dw-good-ink);
        background: var(--dw-good-soft);
    }

    .dw-compare-star {
        font-size: 0.8em;
    }

    @media (max-width: 767.98px) {
        .dw-compare-grid {
            grid-template-columns: repeat(var(--dw-compare-cols, 2), minmax(0, 1fr));
        }

        .dw-compare-grid > div:first-child {
            display: none;
        }

        .dw-compare-table td.dw-rank-name {
            width: 110px;
        }
    }

    /* Best-seller rows open the item detail modal */
    .dw-rank.is-clickable tbody tr {
        cursor: pointer;
    }

    .dw-rank.is-clickable tbody tr:hover td,
    .dw-rank.is-clickable tbody tr:focus td {
        background: var(--dsh-accent-soft);
    }

    .dw-rank.is-clickable tbody tr:focus {
        outline: none;
    }

    .dw-rank.is-clickable tbody tr:hover .dw-rank-name,
    .dw-rank.is-clickable tbody tr:focus .dw-rank-name {
        color: var(--dsh-accent);
    }

    /* Sebaran wilayah: # · wilayah · pasien (+%) · omset */
    .dw-wilayah-table .dw-rank-no {
        width: 26px;
    }

    .dw-wilayah-table .dw-rank-qty {
        width: 74px;
    }

    .dw-wilayah-table .dw-rank-val {
        width: 80px;
    }

    /* Narrow number columns, so the name column gets the room */
    .dw-rank.is-compact-nums .dw-rank-qty {
        width: 58px;
    }

    .dw-rank.is-compact-nums .dw-rank-val {
        width: 54px;
    }

    .dw-rank.is-compact-nums .dw-rank-no {
        width: 26px;
    }

    /* Second line under a name, e.g. the kab/kota under a kecamatan */
    .dw-rank-parent {
        display: block;
        font-size: 0.72rem;
        color: var(--dsh-muted);
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dw-rank td.dw-rank-val {
        font-weight: 600;
        color: var(--dsh-ink);
    }

    /* Sortable header: a plain text button; the active column is darker and shows an arrow */
    .dw-rank th button {
        border: 0;
        background: none;
        padding: 0;
        font: inherit;
        color: inherit;
        cursor: pointer;
    }

    .dw-rank th button:hover,
    .dw-rank th button:focus-visible {
        color: var(--dsh-accent);
        outline: none;
    }

    .dw-rank th button.is-sorted {
        color: var(--dsh-ink);
    }

    .dw-rank-arrow {
        display: inline-block;
        width: 0.7em;
    }

    .dw-rank-empty {
        margin: 0;
        padding: 4px 0;
        font-size: 0.78rem;
        color: var(--dsh-faint);
    }

    /* Pie (x-dash.pie): chart beside its legend; .is-stacked (narrow clinic cards) puts the legend below */
    .dw-pie {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px 20px;
    }

    .dw-pie-chart {
        flex: 0 0 200px;
        min-height: 200px;
    }

    .dw-pie-legend {
        flex: 1 1 240px;
        margin: 0;
        gap: 9px;
    }

    .dw-pie-legend li.is-zero {
        opacity: 0.55;
    }

    .dw-pie-legend .dw-legend-pct {
        width: 40px;
    }

    .dw-pie-trend {
        width: 72px;
        text-align: right;
    }

    .dw-pie.is-stacked {
        flex-direction: column;
        align-items: stretch;
    }

    .dw-pie.is-stacked .dw-pie-legend {
        flex: 0 0 auto;
    }

    .dw-pie.is-stacked .dw-pie-chart {
        flex-basis: auto;
        align-self: center;
        width: 200px;
    }

    /* Lines the metode-bayar heading up with the category heading that has a button */
    .dw-pie-gap {
        margin-top: 0;
        min-height: 25px;
        display: flex;
        align-items: center;
    }

    /* Chart */
    .dw-chart {
        min-height: 180px;
        margin: 4px -8px 0;
    }

    /* Empty / error */
    .dw-empty {
        text-align: center;
        padding: 24px 12px;
        color: var(--dsh-muted);
    }

    .dw-empty-icon {
        margin: 0 auto 6px;
        color: var(--dsh-faint);
    }

    .dw-empty-icon .feather {
        width: 20px;
        height: 20px;
    }

    .dw-empty-title {
        font-weight: 500;
        font-size: 0.86rem;
        color: var(--dsh-ink-2);
    }

    .dw-empty-text {
        font-size: 0.8rem;
        margin: 2px 0 0;
    }

    .dw-note {
        font-size: 0.76rem;
        color: var(--dsh-muted);
        margin-top: 10px;
    }

    /* Executive tables */
    .dw-table-wrap {
        overflow-x: auto;
        margin: 0 -4px;
    }

    .dw-grid-table {
        width: 100%;
        min-width: 640px;
        border-collapse: collapse;
        font-size: 0.82rem;
    }

    .dw-grid-table th {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--dsh-muted);
        padding: 6px 8px;
        border-bottom: 1px solid var(--dsh-line);
        white-space: nowrap;
    }

    .dw-grid-table td {
        padding: 10px 8px;
        border-bottom: 1px solid var(--dsh-line-soft);
        vertical-align: top;
        color: var(--dsh-ink-2);
    }

    .dw-grid-table tfoot td {
        border-bottom: 0;
        border-top: 1px solid var(--dsh-line);
        background: var(--dsh-surface-2);
    }

    .dw-cell-title {
        font-weight: 600;
        color: var(--dsh-ink);
    }

    .dw-cell-num {
        font-weight: 600;
        color: var(--dsh-ink);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dw-delta {
        margin-top: 2px;
        font-size: 0.72rem;
        white-space: nowrap;
    }

    .dw-delta .feather {
        width: 12px;
        height: 12px;
    }

    .dw-meter {
        min-width: 120px;
    }

    .dw-meter-value {
        display: block;
        font-weight: 600;
        color: var(--dsh-ink);
        font-variant-numeric: tabular-nums;
        margin-bottom: 4px;
    }

    .dw-meter-track {
        position: relative;
        display: block;
        height: 8px;
        border-radius: 4px;
        background: var(--dw-grid);
    }

    .dw-meter-fill {
        display: block;
        height: 100%;
        border-radius: 4px;
        background: var(--dw-bar);
        min-width: 2px;
    }

    .dw-meter.is-done .dw-meter-fill { background: var(--dw-good); }
    .dw-meter.is-done .dw-meter-value { color: var(--dw-good-ink); }
    .dw-meter.is-behind .dw-meter-value { color: var(--dw-warning-ink); }

    /* Where the target should be by today */
    .dw-meter-pace {
        position: absolute;
        top: -3px;
        bottom: -3px;
        width: 2px;
        margin-left: -1px;
        border-radius: 1px;
        background: var(--dsh-ink);
    }

    /* Cohort heatmap: one hue, value always printed */
    .dw-cohort td.dw-heat {
        text-align: center;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        border-left: 2px solid var(--dsh-surface);
    }

    .dw-cohort td.dw-heat.is-na {
        color: var(--dsh-faint);
        font-weight: 500;
    }

    /* Widget still loading: first time a skeleton, on reload the old content dimmed */
    [data-widget-slot] {
        transition: opacity 0.15s ease;
    }

    [data-widget-slot].is-loading {
        opacity: 0.5;
        pointer-events: none;
    }

    .dw-skel-line,
    .dw-skel-block {
        border-radius: 6px;
        background: linear-gradient(90deg, var(--dsh-line-soft) 25%, var(--dsh-surface-2) 50%, var(--dsh-line-soft) 75%);
        background-size: 200% 100%;
        animation: dw-skel 1.2s ease-in-out infinite;
    }

    .dw-skel-line {
        height: 12px;
        margin-bottom: 12px;
    }

    .dw-skel-block {
        height: 120px;
        margin-bottom: 16px;
    }

    @keyframes dw-skel {
        from { background-position: 100% 0; }
        to { background-position: -100% 0; }
    }

    /*
     * One clinic's section (x-dash.clinic): no box. A 2px rule in the clinic color on top, then logo + name,
     * so each clinic's numbers stay together and the clinics are told apart without tinted panels.
     */
    .dw-clinics {
        display: grid;
        gap: 22px;
    }

    .dw-clinics.is-columns {
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 22px 28px;
    }

    /*
     * Clinic card (x-dash.clinic): solid header bar in the clinic's color from Klinik Setting with the full
     * clinic name (text color --dw-clinic-ink = white or dark, picked by contrast in Clinics::inkOn), then
     * the numbers on a light tint of the same color.
     */
    .dw-clinic {
        background: color-mix(in srgb, var(--dw-clinic) 5%, var(--dsh-surface));
        border: 1px solid color-mix(in srgb, var(--dw-clinic) 28%, var(--dsh-line));
        border-radius: 8px;
        overflow: hidden;
        min-width: 0;
    }

    html.theme-dark .dsh .dw-clinic {
        background: color-mix(in srgb, var(--dw-clinic) 10%, var(--dsh-surface));
    }

    .dw-clinic-head {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 14px;
        background: var(--dw-clinic);
        color: var(--dw-clinic-ink, #fff);
    }

    .dw-clinic-body {
        padding: 12px 14px 14px;
    }

    .dw-clinic-logo {
        width: 24px;
        height: 24px;
        flex: 0 0 24px;
        border-radius: 5px;
        object-fit: contain;
        background: #fff;
        padding: 2px;
    }

    .dw-clinic-logo.is-initial {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        color: #1e293b;
        font-size: 0.72rem;
        font-weight: 700;
    }

    .dw-clinic-title {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.3;
    }

    .dw-clinic-name {
        font-size: 0.88rem;
        font-weight: 700;
        color: inherit;
    }

    .dw-clinic-meta {
        font-size: 0.74rem;
        color: inherit;
        opacity: 0.85;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dw-clinic-aside {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex: 0 0 auto;
    }

    /* Green/red would not read on the colored bar: the arrow still shows the direction */
    .dw-clinic-head .dw-trend,
    .dw-clinic-head .dw-trend span {
        color: inherit !important;
    }

    .dw-clinic .dw-stat-value {
        font-size: 1.15rem;
    }

    .dw-clinic .dw-section-label {
        margin: 16px 0 8px;
        font-size: 0.76rem;
        color: var(--dsh-ink-2);
    }

    .dw-clinic .dw-section-row {
        margin: 16px 0 8px;
    }

    /* Insurers under "Asuransi" (x-dash.metode-bayar) */
    .dw-bars-nested {
        padding-left: 14px;
        border-left: 2px solid var(--dsh-line);
    }

    .dw-clinics.is-compact {
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 16px 20px;
    }


    /* Header only (the "Lihat semua" modal): no empty body under the bar */
    .dw-clinic-banner .dw-clinic-body {
        display: none;
    }

    .dw-clinic-empty {
        font-size: 0.8rem;
        color: var(--dsh-faint);
    }

    /* "Lihat semua" modal (dashboard/index): the .dsh tokens on .modal-content, without the page padding */
    .dw-modal.dsh {
        padding: 0;
        background: var(--dsh-surface);
        border: 1px solid var(--dsh-line);
        border-radius: 14px;
    }

    .dw-modal .modal-header {
        border-bottom-color: var(--dsh-line);
    }

    .dw-modal .close {
        color: var(--dsh-ink);
        text-shadow: none;
    }

    .dw-modal [data-sort-col] {
        cursor: pointer;
        user-select: none;
    }

    .dw-modal [data-sort-col].is-sorted {
        color: var(--dsh-accent);
    }

        /* Small "Lihat semua" button next to a section label */
    .dw-section-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin: 16px 0 8px;
    }

    .dw-section-row .dw-section-label {
        margin: 0;
    }

    /* Side-by-side sections inside a full-width widget (e.g. Ringkasan Kos); one column on narrow screens */
    .dw-cols {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 28px;
    }

    .dw-cols.dw-cols-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px 28px;
    }

    .dw-col {
        min-width: 0;
    }

    .dw-col-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--dsh-ink);
        margin-bottom: 6px;
    }

    /* Statistic header inside a widget (x-dash.section-head) */
    .dw-sec-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 28px 0 12px;
        padding-bottom: 8px;
        border-bottom: 2px solid rgba(var(--wt-accent-rgb, 42, 120, 214), 0.22);
    }

    .dw-body > .dw-sec-head:first-child,
    .dw-col > .dw-sec-head:first-child {
        margin-top: 4px;
    }

    .dw-stats + .dw-cols {
        margin-top: 24px;
    }

    .dw-sec-icon {
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(var(--wt-accent-rgb, 42, 120, 214), 0.12);
        color: var(--wt-accent-text-light, var(--wt-accent, #2a78d6));
    }

    .theme-dark .dw-sec-icon {
        color: var(--wt-accent-text-dark, var(--wt-accent, #7fb0ec));
    }

    .dw-sec-icon .feather {
        width: 16px;
        height: 16px;
    }

    .dw-sec-text {
        flex: 1 1 auto;
        min-width: 0;
    }

    .dw-sec-title {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 700;
        line-height: 1.25;
        color: var(--dsh-ink);
    }

    .dw-sec-sub {
        margin-top: 1px;
        font-size: 0.74rem;
        color: var(--dsh-muted);
    }

    .dw-sec-aside {
        flex: 0 0 auto;
        text-align: right;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--dsh-ink);
        white-space: nowrap;
    }

    @media (max-width: 991.98px) {
        .dw-cols,
        .dw-cols.dw-cols-3 {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    /* Best sellers: "top N of M" note under a table and "Lihat selengkapnya" at the bottom of a list */
    .dw-top-note {
        margin: 6px 0 0;
        font-size: 0.72rem;
        color: var(--dsh-muted);
    }

    .dw-more-bottom {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        width: 100%;
        margin-top: 10px;
        padding: 7px 10px;
        border: 1px solid var(--dsh-line);
        border-radius: 6px;
        background: var(--dsh-surface);
        color: var(--dsh-accent);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
    }

    .dw-more-bottom:hover { background: var(--dsh-accent-soft); }
    .dw-more-bottom .feather { width: 14px; height: 14px; }
    .dw-more-bottom.is-all { margin-top: 14px; }

    .dw-more-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 4px;
        border-radius: 4px;
        border: 0;
        background: none;
        color: var(--dsh-accent);
        font-size: 0.76rem;
        font-weight: 600;
        line-height: 1.4;
        cursor: pointer;
        white-space: nowrap;
    }

    .dw-more-btn:hover,
    .dw-more-btn:focus-visible {
        text-decoration: underline;
        outline: none;
    }

    .dw-more-btn .feather {
        width: 13px;
        height: 13px;
    }

    @media (prefers-reduced-motion: reduce) {
        .dw-skel-line,
        .dw-skel-block {
            animation: none;
        }
    }

    @media (max-width: 575.98px) {
        .dw-head {
            flex-wrap: wrap;
        }

        .dw-head,
        .dw-body,
        .dw-foot {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
