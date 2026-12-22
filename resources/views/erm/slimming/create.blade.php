@extends('layouts.erm.app')

@section('title', 'ERM | Slimming')
@section('navbar')
    @include('layouts.erm.navbardetail')
@endsection

@php
    $pasienBirthDate = optional($visitation->pasien)->tanggal_lahir;
    $pasienAge = $pasienBirthDate ? \Carbon\Carbon::parse($pasienBirthDate)->age : null;
    $pasienGender = strtolower(trim((string) optional($visitation->pasien)->gender));
    // tanggal_visitation is a plain string (no cast): optional()->format() gave null, so tindakan defaulted to today
    try {
        $visitDate = $visitation->tanggal_visitation ? \Carbon\Carbon::parse($visitation->tanggal_visitation)->format('Y-m-d') : now()->format('Y-m-d');
    } catch (\Throwable $e) {
        $visitDate = now()->format('Y-m-d');
    }
    $pasienPhone = preg_replace('/\D+/', '', (string) optional($visitation->pasien)->no_hp);
    if (str_starts_with($pasienPhone, '0')) {
        $pasienPhone = '62' . substr($pasienPhone, 1);
    }
@endphp

@section('content')
@include('erm.partials.modal-alergipasien')
<style>
    .slimming-shell {
        display: grid;
        gap: 1rem;
    }
    .slimming-card {
        border: 1px solid #e5e7eb;
        border-radius: .5rem;
        background: #fff;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .slimming-card-header {
        background: #f8fafc;
        color: #1f2937;
        padding: .85rem 1rem;
        font-size: .92rem;
        font-weight: 700;
        text-transform: uppercase;
        border-bottom: 1px solid #e5e7eb;
    }
    .slimming-card-header--with-action {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
    }
    .slimming-toolbar {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: 1rem;
    }
    .slimming-toolbar-title {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 700;
        color: #111827;
    }
    .slimming-toolbar-note {
        margin: .25rem 0 0;
        font-size: .9rem;
        color: #6b7280;
    }
    .slimming-analysis-stack {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .slimming-overview-row {
        display: grid;
        grid-template-columns: minmax(0, .95fr) minmax(0, 1.45fr) 180px;
        gap: 1rem;
        align-items: start;
    }
    .slimming-section-layout {
        display: block;
    }
    .slimming-section-main {
        min-width: 0;
    }
    .slimming-section-sidebar {
        display: grid;
        gap: .75rem;
        position: sticky;
        top: 1rem;
    }
    .slimming-section-switch {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        width: 100%;
        padding: .85rem .95rem;
        border: 1px solid #dbe3ef;
        border-radius: .75rem;
        background: #fff;
        color: #334155;
        font-size: .9rem;
        font-weight: 700;
        text-align: left;
        transition: background-color .2s ease, color .2s ease, border-color .2s ease, box-shadow .2s ease;
    }
    .slimming-section-switch:hover {
        border-color: #93c5fd;
        color: #1d4ed8;
    }
    .slimming-section-switch.is-active {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border-color: #60a5fa;
        color: #1d4ed8;
        box-shadow: 0 10px 24px rgba(59, 130, 246, 0.14);
    }
    .slimming-section-panel {
        display: none;
    }
    .slimming-section-panel.is-active {
        display: grid;
        gap: 1rem;
    }
    .slimming-segmental-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .slimming-analysis-table {
        width: 100%;
        border-collapse: collapse;
    }
    .slimming-analysis-table th,
    .slimming-analysis-table td {
        border: 1px solid #e5e7eb;
        padding: .65rem .75rem;
        font-size: .92rem;
    }
    .slimming-analysis-table th {
        background: #f8fafc;
        color: #111827;
        font-weight: 700;
        text-align: center;
    }
    .slimming-analysis-table td:first-child {
        width: 34%;
        font-weight: 600;
    }
    .slimming-analysis-table td:nth-child(2),
    .slimming-analysis-table td:nth-child(3),
    .slimming-analysis-table td:nth-child(4) {
        text-align: center;
    }
    .slimming-analysis-table td.slimming-status-cell {
        font-weight: 700;
        transition: background-color .2s ease, color .2s ease;
    }
    .slimming-analysis-table td.status-ideal,
    .slimming-analysis-table td.status-normal,
    .slimming-analysis-table td.status-baik,
    .slimming-analysis-table td.status-sangat-baik,
    .slimming-analysis-table td.status-atlet {
        background: #dcfce7;
        color: #166534;
    }
    .slimming-analysis-table td.status-borderline,
    .slimming-analysis-table td.status-overweight,
    .slimming-analysis-table td.status-tinggi {
        background: #fef3c7;
        color: #92400e;
    }
    .slimming-analysis-table td.status-obes-1,
    .slimming-analysis-table td.status-obes-2,
    .slimming-analysis-table td.status-obesitas,
    .slimming-analysis-table td.status-sangat-tinggi,
    .slimming-analysis-table td.status-buruk {
        background: #fee2e2;
        color: #991b1b;
    }
    .slimming-analysis-table td.status-rendah,
    .slimming-analysis-table td.status-underweight,
    .slimming-analysis-table td.status-kurang {
        background: #e0f2fe;
        color: #075985;
    }
    .slimming-metric-value {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: .45rem;
    }
    .slimming-trend {
        display: inline-flex;
        align-items: center;
        gap: .2rem;
        padding: .15rem .45rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 700;
        line-height: 1;
        white-space: nowrap;
    }
    .slimming-trend--up {
        background: #fee2e2;
        color: #b91c1c;
    }
    .slimming-trend--down {
        background: #dcfce7;
        color: #15803d;
    }
    .slimming-trend--same,
    .slimming-trend--none {
        background: #e5e7eb;
        color: #4b5563;
    }
    .slimming-visit-cell {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
    }
    .slimming-current-visit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: .28rem .7rem;
        background: rgba(37, 99, 235, 0.12);
        color: #2563eb;
        font-size: .7rem;
        font-weight: 700;
        line-height: 1;
        text-transform: uppercase;
        letter-spacing: .04em;
        animation: slimming-blink 1.4s ease-in-out infinite;
    }
    .slimming-action-cell {
        white-space: nowrap;
    }
    .slimming-data-summary {
        padding: 1rem;
        display: grid;
        gap: .8rem;
    }
    .slimming-data-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .75rem;
    }
    .slimming-data-summary-item {
        padding: .8rem .9rem;
        border: 1px solid #e5e7eb;
        border-radius: .75rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }
    .slimming-data-summary-item--wide {
        grid-column: 1 / -1;
    }
    .slimming-data-summary-label {
        display: block;
        margin-bottom: .35rem;
        font-size: .72rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: .05em;
    }
    .slimming-data-summary-value {
        font-size: 1.02rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
    }
    .slimming-placeholder-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .slimming-placeholder-card {
        border: 1px solid #e5e7eb;
        border-radius: .75rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: 1rem;
        display: grid;
        gap: .75rem;
    }
    .slimming-placeholder-card--wide {
        grid-column: 1 / -1;
    }
    .slimming-placeholder-title {
        margin: 0;
        font-size: .95rem;
        font-weight: 700;
        color: #0f172a;
    }
    .slimming-placeholder-note {
        margin: 0;
        color: #64748b;
        font-size: .88rem;
        line-height: 1.55;
    }
    .slimming-mealplan-shell {
        display: grid;
        gap: 1rem;
    }
    .slimming-mealplan-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .75rem;
    }
    .slimming-quota {
        margin-top: .5rem;
        padding-top: .5rem;
        border-top: 1px dashed #e2e8f0;
        font-size: .82rem;
    }
    .slimming-quota-summary {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
        margin-bottom: .4rem;
    }
    .slimming-quota-pill {
        background: #f1f5f9;
        border-radius: 999px;
        padding: .1rem .6rem;
    }
    .slimming-quota-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }
    .slimming-quota-form label {
        display: flex;
        align-items: center;
        gap: .3rem;
        margin: 0;
    }
    .slimming-quota-form input {
        width: 4.5rem;
    }
    .slimming-chart-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr));
        gap: 1rem;
    }
    .slimming-chart {
        min-height: 260px;
    }
    .slimming-projection-summary {
        grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
        margin-bottom: .5rem;
    }
    .slimming-projection-scroll {
        max-height: 28rem;
        overflow-y: auto;
    }
    .slimming-projection-scroll table {
        font-size: .8rem;
        white-space: nowrap;
    }
    .slimming-projection-scroll thead th {
        position: sticky;
        top: 0;
        background: #f1f5f9;
        z-index: 1;
    }
    .slimming-mealplan-summary-item {
        border: 1px solid #dbe3ef;
        border-radius: .75rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: .9rem 1rem;
    }
    .slimming-mealplan-summary-label {
        display: block;
        font-size: .74rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: .05em;
        margin-bottom: .3rem;
    }
    .slimming-mealplan-summary-value {
        font-size: 1.18rem;
        font-weight: 800;
        color: #0f172a;
    }
    .slimming-mealplan-summary-value--accent {
        color: #b91c1c;
    }
    .slimming-mealplan-table {
        width: 100%;
        border-collapse: collapse;
    }
    .slimming-mealplan-table td {
        border-bottom: 1px solid #dbe3ef;
        padding: .55rem .65rem;
        vertical-align: top;
        font-size: .92rem;
        color: #1f2937;
    }
    .slimming-mealplan-table tr:last-child td {
        border-bottom: 0;
    }
    .slimming-mealplan-table .slimming-mealplan-section-row td {
        padding: .9rem .65rem .55rem;
        font-size: .97rem;
        font-weight: 700;
        color: #111827;
        border-bottom: 1px solid #94a3b8;
    }
    .slimming-mealplan-table .slimming-mealplan-label {
        width: 210px;
        background: #d9cbe6;
        color: #312e81;
        font-weight: 600;
    }
    .slimming-mealplan-table .slimming-mealplan-separator {
        width: 24px;
        text-align: center;
        color: #475569;
        font-weight: 700;
    }
    .slimming-mealplan-table .slimming-mealplan-content {
        color: #111827;
        line-height: 1.55;
    }
    .slimming-mealplan-option-atau {
        font-weight: 700;
        color: #111827;
        margin: 0 .4rem;
    }
    .slimming-mealplan-footnote {
        margin: 0;
        color: #64748b;
        font-size: .85rem;
        line-height: 1.55;
    }
    .slimming-list {
        display: grid;
        gap: .75rem;
    }
    .slimming-list-item {
        border: 1px solid #e5e7eb;
        border-radius: .75rem;
        padding: .9rem 1rem;
        background: #fff;
    }
    .slimming-list-item-title {
        margin: 0;
        font-size: .92rem;
        font-weight: 700;
        color: #0f172a;
    }
    .slimming-list-item-meta {
        margin-top: .3rem;
        color: #64748b;
        font-size: .84rem;
    }
    .slimming-tindakan-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, .9fr);
        gap: 1rem;
    }
    .slimming-tindakan-card {
        border: 1px solid #dbe3ef;
        border-radius: 1rem;
        background: #fff;
        overflow: hidden;
    }
    .slimming-tindakan-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .9rem 1rem;
        border-bottom: 1px solid #dbe3ef;
        background: #f8fafc;
    }
    .slimming-tindakan-card-title {
        margin: 0;
        font-size: .95rem;
        font-weight: 700;
        color: #0f172a;
    }
    .slimming-tindakan-toolbar {
        display: flex;
        align-items: center;
        gap: .75rem;
        flex-wrap: wrap;
    }
    .slimming-tindakan-toolbar label {
        margin: 0;
        font-size: .8rem;
        font-weight: 600;
        color: #475569;
    }
    .slimming-tindakan-date {
        min-width: 180px;
    }
    .slimming-tindakan-table {
        width: 100%;
        border-collapse: collapse;
    }
    .slimming-tindakan-table th,
    .slimming-tindakan-table td {
        padding: .8rem 1rem;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }
    .slimming-tindakan-table th {
        background: #eef2ff;
        color: #3730a3;
        font-size: .78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
    }
    .slimming-tindakan-table tr:last-child td {
        border-bottom: 0;
    }
    .slimming-tindakan-name {
        font-weight: 700;
        color: #0f172a;
        margin-bottom: .2rem;
    }
    .slimming-tindakan-price {
        color: #475569;
        font-size: .83rem;
        line-height: 1.5;
    }
    .slimming-tindakan-actions {
        display: flex;
        gap: .5rem;
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .slimming-tindakan-actions form {
        margin: 0;
    }
    .slimming-tindakan-history {
        display: grid;
        gap: .75rem;
        padding: 1rem;
    }
    .slimming-tindakan-history-item {
        border: 1px solid #dbe3ef;
        border-radius: .85rem;
        padding: .85rem .95rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }
    .slimming-tindakan-history-meta {
        display: flex;
        justify-content: space-between;
        gap: .75rem;
        align-items: center;
        color: #64748b;
        font-size: .82rem;
        margin-top: .35rem;
        flex-wrap: wrap;
    }
    .slimming-tindakan-cta {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
    }
    .slimming-empty-state {
        padding: 1.1rem 1rem;
        border: 1px dashed #cbd5e1;
        border-radius: .75rem;
        background: #f8fafc;
        color: #64748b;
        font-size: .9rem;
    }
    .slimming-segmental-card {
        position: relative;
        min-height: 29rem;
        padding: 1rem;
        background: linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
    }
    .slimming-segmental-canvas {
        position: relative;
        width: 100%;
        max-width: 760px;
        min-height: 30rem;
        margin: 0 auto;
        border-radius: .75rem;
        overflow: hidden;
        background-color: rgba(255, 255, 255, .82);
        background-repeat: no-repeat;
        background-position: center;
        background-size: auto 96%;
        border: 1px solid #e5e7eb;
    }
    .slimming-segmental-canvas--fat {
        background-image: linear-gradient(rgba(255, 255, 255, .18), rgba(255, 255, 255, .18)), url('{{ asset('img/asesmen/slimming_segmentalfat.png') }}');
    }
    .slimming-segmental-canvas--skeletal {
        background-image: linear-gradient(rgba(255, 255, 255, .18), rgba(255, 255, 255, .18)), url('{{ asset('img/asesmen/slimming_segmentalskeletal.png') }}');
    }
    .slimming-segmental-marker {
        position: absolute;
        display: grid;
        gap: .2rem;
        min-width: 9rem;
        max-width: 10rem;
        padding: .4rem .55rem;
        border-radius: .7rem;
        background: rgba(255, 255, 255, .78);
        border: 1px solid rgba(226, 232, 240, .95);
        box-shadow: 0 10px 20px rgba(15, 23, 42, 0.06);
        backdrop-filter: blur(4px);
        text-align: center;
    }
    .slimming-segmental-marker strong {
        font-size: .88rem;
        color: #111827;
        font-weight: 700;
    }
    .slimming-segmental-marker span {
        font-size: .82rem;
        color: #1f2937;
    }
    .slimming-segmental-marker--arm {
        top: 4.2rem;
        left: 30%;
        transform: translateX(-50%);
    }
    .slimming-segmental-marker--trunk {
        top: 10.8rem;
        left: 50%;
        transform: translateX(-50%);
    }
    .slimming-segmental-marker--waist {
        top: 16rem;
        left: 50%;
        transform: translateX(-50%);
    }
    .slimming-segmental-marker--leg {
        bottom: 5rem;
        left: 50%;
        transform: translateX(-50%);
    }
    .slimming-segmental-circumference {
        position: absolute;
        display: grid;
        gap: .15rem;
        min-width: 7rem;
        padding: .45rem .55rem;
        border-radius: .7rem;
        background: rgba(255, 255, 255, .84);
        border: 1px solid rgba(226, 232, 240, .95);
        box-shadow: 0 10px 20px rgba(15, 23, 42, 0.06);
        text-align: center;
    }
    .slimming-segmental-circumference small {
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .slimming-segmental-circumference span {
        color: #0f172a;
        font-size: .88rem;
        font-weight: 700;
    }
    .slimming-segmental-circumference--arm-left {
        top: 3.7rem;
        left: 1.1rem;
    }
    .slimming-segmental-circumference--arm-right {
        top: 3.7rem;
        right: 1.1rem;
    }
    .slimming-segmental-circumference--leg-left {
        bottom: 2.4rem;
        left: 1.1rem;
    }
    .slimming-segmental-circumference--leg-right {
        bottom: 2.4rem;
        right: 1.1rem;
    }
    .slimming-segmental-pill {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        padding: .18rem .55rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .slimming-segmental-pill--normal,
    .slimming-segmental-pill--baik,
    .slimming-segmental-pill--sangat-baik {
        background: #dcfce7;
        color: #166534;
    }
    .slimming-segmental-pill--rendah {
        background: #e0f2fe;
        color: #075985;
    }
    .slimming-segmental-pill--over,
    .slimming-segmental-pill--tinggi,
    .slimming-segmental-pill--borderline {
        background: #fef3c7;
        color: #92400e;
    }
    .slimming-segmental-pill--danger,
    .slimming-segmental-pill--obesitas,
    .slimming-segmental-pill--sangat-tinggi {
        background: #fee2e2;
        color: #991b1b;
    }
    @keyframes slimming-blink {
        0%,
        100% {
            box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.28);
            opacity: 1;
        }
        50% {
            box-shadow: 0 0 0 .4rem rgba(37, 99, 235, 0);
            opacity: .72;
        }
    }
    .slimming-data-card {
        padding: 1rem;
    }
    .slimming-modal .modal-body {
        padding: 1rem 1.25rem;
    }
    .slimming-modal .form-group label {
        font-weight: 600;
        color: #374151;
        margin-bottom: .35rem;
    }
    .slimming-modal-section + .slimming-modal-section {
        margin-top: 1.25rem;
        padding-top: 1.25rem;
        border-top: 1px solid #e5e7eb;
    }
    @media (max-width: 991.98px) {
        .slimming-overview-row {
            grid-template-columns: 1fr;
        }
        .slimming-analysis-stack {
            grid-template-columns: 1fr;
        }
        .slimming-segmental-grid {
            grid-template-columns: 1fr;
        }
        .slimming-placeholder-grid {
            grid-template-columns: 1fr;
        }
        .slimming-mealplan-summary {
            grid-template-columns: 1fr;
        }
        .slimming-tindakan-layout {
            grid-template-columns: 1fr;
        }
        .slimming-toolbar {
            flex-direction: column;
            align-items: flex-start;
        }
        .slimming-tindakan-card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .slimming-tindakan-actions {
            justify-content: flex-start;
        }
        .slimming-section-sidebar {
            position: static;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .slimming-segmental-canvas {
            min-height: 26rem;
            background-size: contain;
        }
        .slimming-segmental-marker {
            min-width: 7.5rem;
            max-width: 8rem;
            padding: .35rem .45rem;
        }
        .slimming-segmental-marker--arm {
            top: 4.5rem;
            left: 31%;
        }
        .slimming-segmental-marker--trunk {
            top: 10.2rem;
        }
        .slimming-segmental-marker--waist {
            top: 14.9rem;
        }
        .slimming-segmental-marker--leg {
            bottom: 4.6rem;
        }
    }
    @media (max-width: 767.98px) {
        .slimming-segmental-card {
            padding: .75rem;
        }
        .slimming-data-summary-grid {
            grid-template-columns: 1fr;
        }
        .slimming-section-sidebar {
            grid-template-columns: 1fr 1fr;
        }
        .slimming-segmental-canvas {
            min-height: 22rem;
        }
        .slimming-segmental-circumference {
            min-width: 6.25rem;
            padding: .35rem .4rem;
        }
        .slimming-segmental-circumference small {
            font-size: .66rem;
        }
        .slimming-segmental-circumference span,
        .slimming-segmental-marker strong {
            font-size: .8rem;
        }
        .slimming-segmental-marker span {
            font-size: .74rem;
        }
        .slimming-segmental-marker--arm {
            top: 3.8rem;
            left: 32%;
        }
        .slimming-segmental-marker--trunk {
            top: 8.8rem;
        }
        .slimming-segmental-marker--waist {
            top: 12.7rem;
        }
        .slimming-segmental-marker--leg {
            bottom: 3.8rem;
        }
    }
    /* ---- Tabs above the panels (were a column on the right) ---- */
    .slimming-shell .slimming-overview-row {
        grid-template-columns: minmax(0, .95fr) minmax(0, 1.45fr);
    }
    .slimming-shell .slimming-section-sidebar {
        display: flex;
        grid-template-columns: none;
        gap: .5rem;
        position: static;
        overflow-x: auto;
        margin-bottom: 1rem;
        padding-bottom: .25rem;
        scrollbar-width: thin;
    }
    .slimming-shell .slimming-section-switch {
        width: auto;
        flex: 0 0 auto;
        gap: .45rem;
        padding: .55rem 1rem;
        white-space: nowrap;
        box-shadow: none;
    }
    .slimming-shell .slimming-section-switch.is-active {
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.14);
    }
    /* ---- "Menampilkan data" bar ---- */
    .slimming-viewing-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .6rem;
        padding: .55rem .9rem;
        border: 1px solid #bfdbfe;
        border-radius: .75rem;
        background: #eff6ff;
        color: #1e3a8a;
        font-size: .9rem;
    }
    .slimming-viewing-bar.is-old {
        border-color: #fcd34d;
        background: #fffbeb;
        color: #92400e;
    }
    .slimming-viewing-badge {
        border-radius: 999px;
        padding: .1rem .6rem;
        font-size: .75rem;
        font-weight: 700;
        background: rgba(37, 99, 235, .14);
    }
    .slimming-viewing-bar.is-old .slimming-viewing-badge {
        background: rgba(217, 119, 6, .16);
    }
    /* ---- First visit: one clear call to action ---- */
    .slimming-empty-cta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.25rem 1.5rem;
        border: 2px dashed #93c5fd;
        border-radius: 1rem;
        background: #f8fbff;
    }
    /* ---- Input form ---- */
    .slimming-modal-section-title {
        font-weight: 700;
        color: #1e293b;
        margin-bottom: .6rem;
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: .5rem;
    }
    .slimming-modal .slimming-field-label {
        text-transform: none;
        font-size: .82rem;
        margin-bottom: .2rem;
    }
    .slimming-modal .form-text {
        font-size: .72rem;
        line-height: 1.25;
    }
    .slimming-delta-down { color: #15803d; font-weight: 700; }
    .slimming-delta-up { color: #b91c1c; font-weight: 700; }
    @media (max-width: 991.98px) {
        .slimming-shell .slimming-overview-row {
            grid-template-columns: 1fr;
        }
    }
    /* ---- Segmental figures on phones: labels as a list under a faded figure (no overlapping) ---- */
    @media (max-width: 575.98px) {
        .slimming-shell .slimming-segmental-card {
            min-height: 0;
        }
        .slimming-shell .slimming-segmental-canvas {
            min-height: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .4rem;
            padding: .75rem;
            background-size: auto 100%;
            background-color: rgba(255, 255, 255, .93);
            background-blend-mode: lighten;
        }
        .slimming-shell .slimming-segmental-marker,
        .slimming-shell .slimming-segmental-circumference {
            position: static;
            transform: none;
            min-width: 0;
            width: auto;
        }
        .slimming-shell .slimming-segmental-marker--waist {
            grid-column: 1 / -1;
        }
    }
    /* ---- Dark theme (html.theme-dark, as the rest of ERM) ---- */
    html.theme-dark .slimming-card,
    html.theme-dark .slimming-tindakan-card,
    html.theme-dark .slimming-list-item,
    html.theme-dark .slimming-section-switch {
        background: #262b3f;
        border-color: #3a4160;
        color: #e5e7eb;
    }
    html.theme-dark .slimming-card-header,
    html.theme-dark .slimming-tindakan-card-header,
    html.theme-dark .slimming-analysis-table th,
    html.theme-dark .slimming-projection-scroll thead th,
    html.theme-dark .slimming-tindakan-table th {
        background: #2f3550;
        color: #f1f5f9;
    }
    html.theme-dark .slimming-analysis-table td {
        border-color: #3a4160;
    }
    html.theme-dark .slimming-data-summary-item,
    html.theme-dark .slimming-mealplan-summary-item,
    html.theme-dark .slimming-tindakan-history-item,
    html.theme-dark .slimming-placeholder-card,
    html.theme-dark .slimming-segmental-card,
    html.theme-dark .slimming-empty-state,
    html.theme-dark .slimming-empty-cta,
    html.theme-dark .slimming-quota-pill {
        background: #2a3047;
        border-color: #3a4160;
        color: #e5e7eb;
    }
    html.theme-dark .slimming-data-summary-value,
    html.theme-dark .slimming-mealplan-summary-value,
    html.theme-dark .slimming-list-item-title,
    html.theme-dark .slimming-tindakan-card-title,
    html.theme-dark .slimming-tindakan-name,
    html.theme-dark .slimming-placeholder-title,
    html.theme-dark .slimming-mealplan-table td,
    html.theme-dark .slimming-mealplan-table .slimming-mealplan-content,
    html.theme-dark .slimming-mealplan-table .slimming-mealplan-section-row td,
    html.theme-dark .slimming-mealplan-option-atau,
    html.theme-dark .slimming-modal-section-title {
        color: #f1f5f9;
    }
    html.theme-dark .slimming-data-summary-label,
    html.theme-dark .slimming-mealplan-summary-label,
    html.theme-dark .slimming-mealplan-footnote,
    html.theme-dark .slimming-tindakan-history-meta,
    html.theme-dark .slimming-tindakan-price,
    html.theme-dark .slimming-tindakan-toolbar label {
        color: #a5b0c8;
    }
    html.theme-dark .slimming-section-switch.is-active {
        background: #1e3a8a;
        border-color: #3b82f6;
        color: #fff;
    }
    html.theme-dark .slimming-viewing-bar {
        background: #1e2a4a;
        border-color: #2f4a8a;
        color: #c7d7fe;
    }
    html.theme-dark .slimming-viewing-bar.is-old {
        background: #3a2f12;
        border-color: #a16207;
        color: #fde68a;
    }
    html.theme-dark .slimming-mealplan-table .slimming-mealplan-label {
        background: #3b3560;
        color: #e0dcff;
    }
    /* ---- Edukasi slide viewer ---- */
    .edukasi-viewer { outline: none; }
    .edukasi-stage {
        position: relative;
        background: #0f172a;
        border-radius: .75rem;
        overflow: hidden;
        aspect-ratio: 16 / 9;
        display: flex;
        align-items: center;
        justify-content: center;
        user-select: none;
    }
    .edukasi-stage img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }
    .edukasi-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 2.75rem;
        height: 2.75rem;
        border: 0;
        border-radius: 999px;
        background: rgba(15, 23, 42, .55);
        color: #fff;
        font-size: 1.1rem;
        cursor: pointer;
        transition: background .2s ease;
    }
    .edukasi-nav:hover { background: rgba(15, 23, 42, .85); }
    .edukasi-nav:disabled { opacity: .25; cursor: default; }
    .edukasi-nav--prev { left: .75rem; }
    .edukasi-nav--next { right: .75rem; }
    .edukasi-counter {
        position: absolute;
        right: .75rem;
        bottom: .6rem;
        padding: .15rem .6rem;
        border-radius: 999px;
        background: rgba(15, 23, 42, .6);
        color: #fff;
        font-size: .8rem;
    }
    .edukasi-exit {
        display: none;
        position: absolute;
        top: .75rem;
        right: .75rem;
        border: 0;
        border-radius: .5rem;
        padding: .35rem .6rem;
        background: rgba(15, 23, 42, .6);
        color: #fff;
    }
    .edukasi-thumbs {
        display: flex;
        gap: .5rem;
        overflow-x: auto;
        padding: .6rem 0 .25rem;
        scrollbar-width: thin;
    }
    .edukasi-thumb {
        flex: 0 0 auto;
        width: 7.5rem;
        padding: 0;
        border: 2px solid transparent;
        border-radius: .45rem;
        overflow: hidden;
        background: none;
        opacity: .65;
        cursor: pointer;
    }
    .edukasi-thumb img { width: 100%; display: block; aspect-ratio: 16 / 9; object-fit: cover; }
    .edukasi-thumb.is-active { border-color: #2563eb; opacity: 1; }
    /* Fullscreen: just the slide, black around it */
    .edukasi-viewer:fullscreen { background: #000; padding: 0; }
    .edukasi-viewer:fullscreen .edukasi-stage { width: 100vw; height: 100vh; aspect-ratio: auto; border-radius: 0; background: #000; }
    .edukasi-viewer:fullscreen .edukasi-thumbs,
    .edukasi-viewer:fullscreen small { display: none !important; }
    .edukasi-viewer:fullscreen .edukasi-exit { display: block; }
    /* ================= Compact layout (2026-12-22): less scrolling for perawat / dokter ================= */
    .slimming-shell { gap: .75rem; }
    .slimming-shell .slimming-section-panel.is-active { gap: .75rem; }
    .slimming-shell .slimming-overview-row,
    .slimming-shell .slimming-analysis-stack,
    .slimming-shell .slimming-segmental-grid { gap: .75rem; }
    .slimming-shell .slimming-card-header {
        padding: .5rem .85rem;
        font-size: .8rem;
        letter-spacing: .02em;
    }
    .slimming-shell .slimming-data-card { padding: .75rem; }
    /* Data: 3 columns of small tiles, Target over two */
    .slimming-shell .slimming-data-summary { padding: .65rem; }
    .slimming-shell .slimming-data-summary-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .45rem;
    }
    .slimming-shell .slimming-data-summary-item {
        padding: .4rem .6rem;
        border-radius: .5rem;
    }
    .slimming-shell .slimming-data-summary-item--wide { grid-column: auto; }
    .slimming-shell .slimming-data-summary-item:last-child { grid-column: span 2; }
    .slimming-shell .slimming-data-summary-label {
        margin-bottom: .1rem;
        font-size: .66rem;
    }
    .slimming-shell .slimming-data-summary-value { font-size: .9rem; }
    .slimming-shell .slimming-viewing-bar {
        padding: .3rem .75rem;
        font-size: .82rem;
    }
    /* Riwayat table */
    .slimming-shell #slimmingTable td,
    .slimming-shell #slimmingTable th {
        padding: .35rem .5rem;
        font-size: .82rem;
        vertical-align: middle;
    }
    .slimming-shell #slimmingTable .btn-sm { padding: .15rem .45rem; font-size: .75rem; }
    .slimming-shell .dataTables_wrapper .dataTables_paginate { margin-top: .4rem; }
    /* Analysis tables */
    .slimming-shell .slimming-analysis-table th,
    .slimming-shell .slimming-analysis-table td {
        padding: .38rem .55rem;
        font-size: .84rem;
    }
    /* Segmental: shorter figures, labels that do not collide */
    @media (min-width: 576px) {
        .slimming-shell .slimming-segmental-card { min-height: 0; padding: .6rem; }
        .slimming-shell .slimming-segmental-canvas { min-height: 23rem; }
        .slimming-shell .slimming-segmental-marker {
            min-width: 6.5rem;
            max-width: 8rem;
            padding: .25rem .45rem;
            gap: .1rem;
        }
        .slimming-shell .slimming-segmental-marker strong { font-size: .78rem; }
        .slimming-shell .slimming-segmental-marker span { font-size: .72rem; }
        .slimming-shell .slimming-segmental-marker--arm { top: 4.4rem; left: 50%; margin-left: -6.5rem; transform: translateX(-50%); }
        .slimming-shell .slimming-segmental-marker--trunk { top: 8.6rem; }
        .slimming-shell .slimming-segmental-marker--waist { top: 12.6rem; }
        .slimming-shell .slimming-segmental-marker--leg { bottom: 3.6rem; }
        .slimming-shell .slimming-segmental-circumference {
            min-width: 5.5rem;
            padding: .25rem .45rem;
        }
        .slimming-shell .slimming-segmental-circumference small { font-size: .6rem; }
        .slimming-shell .slimming-segmental-circumference span { font-size: .78rem; }
        .slimming-shell .slimming-segmental-circumference--arm-left,
        .slimming-shell .slimming-segmental-circumference--arm-right { top: .5rem; }
        .slimming-shell .slimming-segmental-circumference--leg-left,
        .slimming-shell .slimming-segmental-circumference--leg-right { bottom: .5rem; }
    }
    /* Meal plan */
    .slimming-shell .slimming-mealplan-summary { gap: .5rem; margin-bottom: .5rem; }
    .slimming-shell .slimming-mealplan-summary-item { padding: .4rem .65rem; border-radius: .5rem; }
    .slimming-shell .slimming-mealplan-summary-label { font-size: .66rem; }
    .slimming-shell .slimming-mealplan-summary-value { font-size: .95rem; }
    .slimming-shell .slimming-mealplan-table td {
        padding: .28rem .55rem;
        font-size: .84rem;
    }
    .slimming-shell .slimming-mealplan-table .slimming-mealplan-section-row td {
        padding: .55rem .55rem .3rem;
        font-size: .86rem;
    }
    .slimming-shell .slimming-mealplan-table .slimming-mealplan-label { width: 150px; }
    .slimming-shell .slimming-mealplan-table .slimming-mealplan-separator { width: 1rem; padding-left: 0; padding-right: 0; }
    /* Tindakan */
    .slimming-shell .slimming-tindakan-card-header { padding: .55rem .75rem; }
    .slimming-shell .slimming-tindakan-history { gap: .45rem; padding: .6rem; }
    .slimming-shell .slimming-tindakan-history-item { padding: .45rem .65rem; border-radius: .55rem; }
    .slimming-shell .slimming-list-item-title { font-size: .86rem; margin-bottom: 0; }
    .slimming-shell .slimming-tindakan-history-meta { margin-top: .15rem; }
    .slimming-shell .slimming-tindakan-history-meta .btn-sm { padding: .12rem .45rem; font-size: .74rem; }
    .slimming-shell .slimming-quota { margin-top: .3rem; padding-top: .3rem; }
    .slimming-shell .slimming-tindakan-table th,
    .slimming-shell .slimming-tindakan-table td { padding: .4rem .6rem; font-size: .84rem; }
    /* Progress */
    .slimming-shell .slimming-chart { min-height: 220px; }
    .slimming-shell .slimming-projection-summary .slimming-mealplan-summary-item { padding: .35rem .6rem; }
    .slimming-projection-details > summary {
        cursor: pointer;
        font-weight: 700;
        font-size: .86rem;
        padding: .35rem 0;
        list-style: revert;
    }
    /* Edukasi: slide never taller than ~65% of the screen inline (Layar Penuh for the big view) */
    .slimming-shell .edukasi-stage { max-width: min(100%, calc(65vh * 16 / 9)); margin: 0 auto; }
    .slimming-shell .edukasi-thumb { width: 6rem; }
    .slimming-shell #slimmingTable .slimming-visit-cell { white-space: nowrap; }
    .slimming-shell #slimmingTable .slimming-current-visit { font-size: .62rem; padding: .05rem .35rem; }
    .slimming-shell #slimmingTable td.slimming-dokter-cell { max-width: 11rem; }
    .slimming-shell #slimmingTable td.slimming-dokter-cell span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .slimming-tindakan-history-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; flex-wrap: wrap; }
    .slimming-tindakan-history-main { min-width: 0; }
    .slimming-shell .slimming-tindakan-history-meta { justify-content: flex-start; gap: .35rem; }
    .slimming-shell .slimming-tindakan-history-head { flex-wrap: nowrap; }
    .slimming-shell .slimming-tindakan-history-main { flex: 1 1 auto; }
    .slimming-shell .slimming-tindakan-history-head .slimming-tindakan-actions { flex-shrink: 0; flex-wrap: nowrap; gap: .3rem; }
    .slimming-shell .slimming-tindakan-history-head .btn-sm { padding: .15rem .45rem; font-size: .74rem; }
    html.theme-dark .slimming-shell .slimming-current-visit { background: rgba(96, 165, 250, .22); color: #bfdbfe; border-color: rgba(147, 197, 253, .45); }
    @media (max-width: 575.98px) { .slimming-shell .slimming-tindakan-history-head { flex-wrap: wrap; } }
    @media (max-width: 1199.98px) {
        .slimming-shell .slimming-data-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .slimming-shell .slimming-data-summary-item:last-child { grid-column: 1 / -1; }
        .slimming-shell #slimmingTable .slimming-btn-label { display: none; }
        .slimming-shell #slimmingTable td.slimming-dokter-cell { max-width: 8rem; }
    }
    #slimmingAjaxFlash:empty { display: none; }
    .slimming-shell .pasien-card { margin-bottom: 0; }
    .slimming-shell .erm-page-head { margin-bottom: 0; }
    /* ================= Readability (2026-12-22, WCAG AA 4.5:1 for text, min ~12px) ================= */
    .slimming-shell, #slimmingInputModal {
        --sl-muted: #566079;
        --sl-text: #1f2937;
        --sl-link: #1d4ed8;
        --sl-success: #15803d;
        --sl-danger: #c81e3a;
        --sl-secondary: #475569;
    }
    html.theme-dark .slimming-shell, html.theme-dark #slimmingInputModal {
        --sl-muted: #aab3ca;
        --sl-text: #dde3f0;
        --sl-link: #93b8ff;
        --sl-success: #4ade80;
        --sl-danger: #ff9090;
        --sl-secondary: #c5cde0;
    }
    .slimming-shell .text-muted, #slimmingInputModal .text-muted { color: var(--sl-muted) !important; }
    .slimming-shell small, #slimmingInputModal small,
    .slimming-shell .form-text, #slimmingInputModal .form-text { font-size: .8rem; }
    .slimming-shell .text-success, .slimming-shell .slimming-delta-down { color: var(--sl-success) !important; }
    .slimming-shell .text-danger, .slimming-shell .slimming-delta-up { color: var(--sl-danger) !important; }
    /* Table text: theme draws striped rows in a dim gray */
    .slimming-shell .table td, .slimming-shell .slimming-analysis-table td { color: var(--sl-text); }
    .slimming-shell .slimming-analysis-table td.slimming-status-cell { color: #111827; }
    /* Buttons whose theme colours fall under 4.5:1 */
    .slimming-shell .btn-outline-primary, .slimming-shell .btn-link,
    #slimmingInputModal .btn-link { color: var(--sl-link); border-color: currentColor; }
    .slimming-shell .btn-outline-primary:hover { color: #fff; background: #1d4ed8; border-color: #1d4ed8; }
    .slimming-shell .btn-outline-secondary { color: var(--sl-secondary); border-color: currentColor; }
    .slimming-shell .btn-outline-success { color: var(--sl-success); border-color: currentColor; }
    .slimming-shell .btn-outline-danger { color: var(--sl-danger); border-color: currentColor; }
    .slimming-shell .btn-outline-primary:hover, .slimming-shell .btn-outline-secondary:hover,
    .slimming-shell .btn-outline-success:hover, .slimming-shell .btn-outline-danger:hover { color: #fff; }
    .slimming-shell .btn-outline-secondary:hover { background: #475569; border-color: #475569; }
    .slimming-shell .btn-outline-success:hover { background: #15803d; border-color: #15803d; }
    .slimming-shell .btn-outline-danger:hover { background: #c81e3a; border-color: #c81e3a; }
    .slimming-shell .btn-success, #slimmingInputModal .btn-success { background: #15803d; border-color: #15803d; color: #fff; }
    #slimmingInputModal .btn-secondary { background: #64748b; border-color: #64748b; color: #fff; }
    #slimmingInputModal kbd { background: #1e293b; color: #fff; border: 1px solid #475569; }
    /* Labels and badges: no text under ~11-12px */
    .slimming-shell .slimming-data-summary-label,
    .slimming-shell .slimming-mealplan-summary-label { font-size: .74rem; color: var(--sl-muted); }
    .slimming-shell .slimming-current-visit,
    .slimming-shell #slimmingTable .slimming-current-visit { font-size: .72rem; }
    .slimming-shell .slimming-current-visit { color: #1e40af; background: #dbe7fb; }
    html.theme-dark .slimming-shell .slimming-current-visit { color: #dbeafe; background: rgba(96, 165, 250, .28); }
    .slimming-shell .slimming-segmental-circumference small { font-size: .7rem; color: #475569; }
    .slimming-shell #slimmingTable td, .slimming-shell #slimmingTable th { font-size: .86rem; }
    .slimming-shell .slimming-mealplan-table td { font-size: .88rem; }
    .slimming-shell .slimming-analysis-table th, .slimming-shell .slimming-analysis-table td { font-size: .88rem; }
    #slimmingDummyButton { color: #1f2937 !important; }
    #slimmingInputModal .close { opacity: .9; }
    .slimming-shell .slimming-current-visit { opacity: 1; }
    /* Theme sets inputs and small buttons at 11.36px: too small to read numbers */
    #slimmingInputModal .form-control { font-size: .92rem; height: calc(1.6em + .6rem + 2px); }
    #slimmingInputModal .input-group-text { font-size: .8rem; }
    #slimmingInputModal label { font-size: .86rem; }
    .slimming-shell .form-control { font-size: .88rem; }
    .slimming-shell .btn-sm, .slimming-shell #slimmingTable .btn-sm, .slimming-shell .slimming-tindakan-history-head .btn-sm { font-size: .78rem; }
    /* ================= Font weight (2026-12-22): GT America has only 400 + 700, so 600 renders bold too.
       Rule: labels regular + muted, values / headings bold. Hierarchy from size, colour and capitals. ================= */
    .slimming-shell .slimming-data-summary-label,
    .slimming-shell .slimming-mealplan-summary-label,
    .slimming-shell .slimming-segmental-circumference small,
    .slimming-shell .pc-pane-title { font-weight: 400; letter-spacing: .06em; }
    .slimming-shell .slimming-mealplan-summary-value { font-weight: 700; }
    /* Tabs: only the open one is bold */
    .slimming-shell .slimming-section-switch { font-weight: 400; }
    .slimming-shell .slimming-section-switch.is-active { font-weight: 700; }
    /* Tables: header + status bold, parameter names and numbers regular */
    .slimming-shell .slimming-analysis-table td:first-child { font-weight: 400; }
    .slimming-shell .slimming-mealplan-table .slimming-mealplan-label { font-weight: 400; }
    .slimming-shell .slimming-mealplan-table .slimming-mealplan-separator { font-weight: 400; }
    .slimming-shell .slimming-mealplan-option-atau {
        font-weight: 400;
        font-size: .72rem;
        letter-spacing: .06em;
        color: var(--sl-muted);
    }
    .slimming-shell .slimming-delta-down, .slimming-shell .slimming-delta-up { font-weight: 400; }
    /* Badges and pills: colour already sets them apart */
    .slimming-shell .slimming-current-visit,
    .slimming-shell .slimming-viewing-badge,
    .slimming-shell .slimming-segmental-pill,
    .slimming-shell .badge { font-weight: 400; }
    /* Segmental figure: value bold, label regular */
    .slimming-shell .slimming-segmental-marker strong { font-weight: 700; }
    .slimming-shell .slimming-segmental-circumference span { font-weight: 700; }
    .slimming-shell .slimming-projection-details > summary,
    .slimming-shell .slimming-tindakan-toolbar label { font-weight: 400; }
    #slimmingInputModal label { font-weight: 400; }
    #slimmingInputModal .slimming-modal-section-title { font-weight: 700; }
    /* ================= Data card (2026-12-22): main numbers large, the rest a plain list ================= */
    .slimming-shell .sl-data { display: grid; gap: .65rem; padding: .85rem 1rem; }
    .sl-data-hero {
        display: grid;
        grid-template-columns: minmax(0, .9fr) minmax(0, 1fr) minmax(0, 1.3fr);
        gap: .5rem;
    }
    .sl-data-hero-item {
        padding: .55rem .75rem;
        border-radius: .55rem;
        background: #f1f5f9;
    }
    .sl-data-hero-item--target { background: #ecfdf5; }
    .sl-data-hero-label { font-size: .8rem; color: var(--sl-muted); margin-bottom: .1rem; }
    .sl-data-hero-value { font-size: 1.2rem; font-weight: 700; line-height: 1.3; color: var(--sl-text); }
    .sl-data-hero-sub { display: block; font-size: .8rem; font-weight: 400; color: var(--sl-muted); }
    .sl-data-badge {
        display: inline-block;
        padding: .05rem .45rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 400;
        vertical-align: middle;
    }
    .sl-data-badge--danger { background: #fee2e2; color: #991b1b; }
    .sl-data-badge--warning { background: #fef3c7; color: #92400e; }
    .sl-data-badge--success { background: #dcfce7; color: #166534; }
    .sl-data-badge--info { background: #dbeafe; color: #1e40af; }
    .sl-data-list { margin: 0; display: grid; }
    .sl-data-list > div {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 1rem;
        padding: .38rem .15rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .sl-data-list > div:last-child { border-bottom: 0; }
    .sl-data-list dt { font-weight: 400; font-size: .9rem; color: var(--sl-muted); }
    .sl-data-list dd { margin: 0; font-size: .95rem; font-weight: 700; color: var(--sl-text); text-align: right; }
    .sl-data-list dd.is-accent { color: var(--sl-success); }
    .sl-data-hint { font-size: .78rem; }
    html.theme-dark .sl-data-hero-item { background: rgba(148, 163, 184, .1); }
    html.theme-dark .sl-data-hero-item--target { background: rgba(74, 222, 128, .1); }
    html.theme-dark .sl-data-list > div { border-bottom-color: rgba(148, 163, 184, .18); }
    html.theme-dark .sl-data-badge--danger { background: rgba(248, 113, 113, .2); color: #fecaca; }
    html.theme-dark .sl-data-badge--warning { background: rgba(251, 191, 36, .2); color: #fde68a; }
    html.theme-dark .sl-data-badge--success { background: rgba(74, 222, 128, .18); color: #bbf7d0; }
    html.theme-dark .sl-data-badge--info { background: rgba(96, 165, 250, .2); color: #bfdbfe; }
    @media (max-width: 1199.98px) {
        .sl-data-hero { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sl-data-hero-item--target { grid-column: 1 / -1; }
    }
</style>

<div class="container-fluid slimming-shell">
    @include('erm.partials.page-header', ['title' => 'Slimming'])
    @include('erm.partials.card-identitaspasien')

    <div id="slimmingAjaxFlash"></div>

    @if($errors->any())
        <div class="alert alert-danger mb-0">
            <ul class="mb-0 pl-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- <div class="slimming-card">
        <div class="slimming-toolbar">
            <div>
                <h4 class="slimming-toolbar-title">Slimming Analysis</h4>
                <p class="slimming-toolbar-note">Ringkasan data slimming pasien dan histori input.</p>
            </div>
        </div>
    </div> --}}

    {{-- Which measurement every card and tab below is showing --}}
    <div id="slimmingViewingBar" class="slimming-viewing-bar" style="display:none">
        <i class="fas fa-eye"></i>
        <span>Menampilkan data: <strong id="slimmingViewingDate">-</strong></span>
        <span id="slimmingViewingBadge" class="slimming-viewing-badge">-</span>
        <button type="button" id="slimmingViewingBack" class="btn btn-link btn-sm p-0 ml-auto" style="display:none">Kembali ke kunjungan ini</button>
    </div>

    <div id="slimmingEmptyCta" class="slimming-empty-cta" style="display:none">
        <div>
            <h5 class="mb-1">Belum ada data slimming untuk pasien ini</h5>
            <p class="mb-0 text-muted">Isi hasil Karada dan ukuran lingkar tubuh untuk melihat analisis, meal plan dan proyeksi.</p>
        </div>
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#slimmingInputModal"><i class="fas fa-plus"></i> Input Data</button>
    </div>

    <div class="slimming-overview-row">
        <div class="slimming-card">
            <div class="slimming-card-header slimming-card-header--with-action">
                <span>Data</span>
                @if($pasienPhone !== '')
                    <span class="d-inline-flex" style="gap:.35rem">
                        <button type="button" id="slimmingRapor" class="btn btn-outline-primary btn-sm" data-url="{{ route('erm.slimming.rapor', $visitation->id) }}" title="Rapor program: progress, riwayat tindakan, suplemen, meal plan (Print / Simpan PDF)"><i class="fas fa-file-medical-alt"></i> Rapor</button>
                        <button type="button" id="slimmingShareWa" class="btn btn-outline-success btn-sm" title="Kirim ringkasan hasil ke WhatsApp pasien"><i class="fab fa-whatsapp"></i> Kirim ke Pasien</button>
                    </span>
                @endif
            </div>
            <div class="slimming-data-summary sl-data">
                {{-- Main numbers first, large; the rest as a plain label / value list --}}
                <div class="sl-data-hero">
                    <div class="sl-data-hero-item">
                        <div class="sl-data-hero-label">Berat badan</div>
                        <div id="summary_data_weight" class="sl-data-hero-value">-</div>
                    </div>
                    <div class="sl-data-hero-item">
                        <div class="sl-data-hero-label">BMI</div>
                        <div id="summary_data_bmi" class="sl-data-hero-value">-</div>
                    </div>
                    <div class="sl-data-hero-item sl-data-hero-item--target">
                        <div class="sl-data-hero-label" id="summary_target_label">Target</div>
                        <div id="summary_target_ideal_date" class="sl-data-hero-value">-</div>
                    </div>
                </div>
                <dl class="sl-data-list">
                    <div><dt>Tinggi badan</dt><dd id="summary_data_height">-</dd></div>
                    <div><dt>BB ideal <span class="sl-data-hint">(BMI 22)</span></dt><dd id="summary_ideal_weight">-</dd></div>
                    <div><dt>Kebutuhan kalori</dt><dd id="summary_base_kcal">-</dd></div>
                    <div><dt>Saran diet <span class="sl-data-hint">(kalori &minus; 500)</span></dt><dd id="summary_diet_kcal" class="is-accent">-</dd></div>
                    <div><dt>Kunjungan pertama</dt><dd id="summary_first_visit">-</dd></div>
                </dl>
            </div>
        </div>

        <div class="slimming-card">
            <div class="slimming-card-header slimming-card-header--with-action">
                <span>Riwayat Slimming</span>
                <button type="button" id="slimmingInputButton" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#slimmingInputModal">
                    Input Data
                </button>
            </div>
            <div class="slimming-data-card">
                <div class="table-responsive">
                    <table id="slimmingTable" class="table table-bordered table-striped w-100 mb-0">
                        <thead>
                            <tr>
                                <th>Kunjungan</th>
                                <th class="text-right">BB</th>
                                <th class="text-right">&Delta;</th>
                                <th>Dokter</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <div class="slimming-section-layout">
        <div class="slimming-section-sidebar" role="tablist">
            <button type="button" class="slimming-section-switch is-active" data-section-switch="analysis"><i class="fas fa-user"></i> Body Index</button>
            <button type="button" class="slimming-section-switch" data-section-switch="meal-plan"><i class="fas fa-utensils"></i> Meal Plan</button>
            <button type="button" class="slimming-section-switch" data-section-switch="projection"><i class="fas fa-chart-line"></i> Progress</button>
            <button type="button" class="slimming-section-switch" data-section-switch="tindakan"><i class="fas fa-hand-holding-medical"></i> Tindakan</button>
            <button type="button" class="slimming-section-switch" data-section-switch="supplement"><i class="fas fa-capsules"></i> Suplemen</button>
            <button type="button" class="slimming-section-switch" data-section-switch="edukasi"><i class="fas fa-chalkboard-teacher"></i> Edukasi</button>
        </div>
        <div class="slimming-section-main">
            <div class="slimming-section-panel is-active" data-section-panel="analysis">
                <div class="slimming-analysis-stack">
                    <div class="slimming-card">
                        <div class="slimming-card-header">Body Composition Analysis</div>
                        <table class="slimming-analysis-table">
                            <thead>
                                <tr>
                                    <th>Parameter</th>
                                    <th>Hasil</th>
                                    <th>Normal</th>
                                    <th>Interpretasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Berat Badan</td>
                                    <td id="summary_base_weight">-</td>
                                    <td id="summary_base_weight_normal">-</td>
                                    <td id="summary_base_weight_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                                <tr>
                                    <td>BMI</td>
                                    <td id="summary_base_bmi">-</td>
                                    <td id="summary_base_bmi_normal">18,5 - 22,9</td>
                                    <td id="summary_base_bmi_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                                <tr>
                                    <td>Body Age</td>
                                    <td id="summary_base_body_age">-</td>
                                    <td id="summary_base_body_age_normal">-</td>
                                    <td id="summary_base_body_age_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="slimming-card">
                        <div class="slimming-card-header">Body Index Analysis</div>
                        <table class="slimming-analysis-table">
                            <thead>
                                <tr>
                                    <th>Parameter</th>
                                    <th>Hasil</th>
                                    <th>Normal</th>
                                    <th>Interpretasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Whole Body Fat</td>
                                    <td id="summary_base_fat">-</td>
                                    <td id="summary_base_fat_normal">-</td>
                                    <td id="summary_base_fat_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                                <tr>
                                    <td>Subcutaneous Body Fat</td>
                                    <td id="summary_subcutaneous_whole_body">-</td>
                                    <td id="summary_subcutaneous_whole_body_normal">-</td>
                                    <td id="summary_subcutaneous_whole_body_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                                <tr>
                                    <td>Visceral Fat</td>
                                    <td id="summary_base_visceral_fat">-</td>
                                    <td id="summary_base_visceral_fat_normal">1 - 9</td>
                                    <td id="summary_base_visceral_fat_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                                <tr>
                                    <td>Skeletal Whole Body</td>
                                    <td id="summary_skeletal_whole_body">-</td>
                                    <td id="summary_skeletal_whole_body_normal">-</td>
                                    <td id="summary_skeletal_whole_body_interpretation" class="slimming-status-cell">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="slimming-segmental-grid">
                    <div class="slimming-card">
                        <div class="slimming-card-header">Segmental Fat Analysis</div>
                        <div class="slimming-segmental-card">
                            <div class="slimming-segmental-canvas slimming-segmental-canvas--fat">
                                <div class="slimming-segmental-circumference slimming-segmental-circumference--arm-left">
                                    <small>Lengan Kiri</small>
                                    <span id="segmental_arm_left_size">-</span>
                                </div>
                                <div class="slimming-segmental-circumference slimming-segmental-circumference--arm-right">
                                    <small>Lengan Kanan</small>
                                    <span id="segmental_arm_right_size">-</span>
                                </div>
                                <div class="slimming-segmental-circumference slimming-segmental-circumference--leg-left">
                                    <small>Paha Kiri</small>
                                    <span id="segmental_leg_left_size">-</span>
                                </div>
                                <div class="slimming-segmental-circumference slimming-segmental-circumference--leg-right">
                                    <small>Paha Kanan</small>
                                    <span id="segmental_leg_right_size">-</span>
                                </div>

                                <div class="slimming-segmental-marker slimming-segmental-marker--arm">
                                    <strong id="segmental_fat_arm_value">Arm: -</strong>
                                    <span id="segmental_fat_arm_status">-</span>
                                </div>
                                <div class="slimming-segmental-marker slimming-segmental-marker--trunk">
                                    <strong id="segmental_fat_trunk_value">Trunk: -</strong>
                                    <span id="segmental_fat_trunk_status">-</span>
                                </div>
                                <div class="slimming-segmental-marker slimming-segmental-marker--waist">
                                    <strong id="segmental_waist_value">Lingkar Perut: -</strong>
                                </div>
                                <div class="slimming-segmental-marker slimming-segmental-marker--leg">
                                    <strong id="segmental_fat_leg_value">Legs: -</strong>
                                    <span id="segmental_fat_leg_status">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="slimming-card">
                        <div class="slimming-card-header">Segmental Skeletal Analysis</div>
                        <div class="slimming-segmental-card">
                            <div class="slimming-segmental-canvas slimming-segmental-canvas--skeletal">
                                <div class="slimming-segmental-marker slimming-segmental-marker--arm">
                                    <strong id="segmental_skeletal_arm_value">Arm: -</strong>
                                    <span id="segmental_skeletal_arm_status">-</span>
                                </div>
                                <div class="slimming-segmental-marker slimming-segmental-marker--trunk">
                                    <strong id="segmental_skeletal_trunk_value">Trunk: -</strong>
                                    <span id="segmental_skeletal_trunk_status">-</span>
                                </div>
                                <div class="slimming-segmental-marker slimming-segmental-marker--leg">
                                    <strong id="segmental_skeletal_leg_value">Legs: -</strong>
                                    <span id="segmental_skeletal_leg_status">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slimming-section-panel" data-section-panel="meal-plan">
                <div class="slimming-card">
                    <div class="slimming-card-header">Meal Plan</div>
                    <div class="slimming-data-card">
                        <div class="slimming-mealplan-shell">
                            <div class="slimming-mealplan-summary">
                                <div class="slimming-mealplan-summary-item">
                                    <span class="slimming-mealplan-summary-label">Kalori Acuan</span>
                                    <div id="meal_plan_reference_kcal" class="slimming-mealplan-summary-value">-</div>
                                </div>
                                <div class="slimming-mealplan-summary-item">
                                    <span class="slimming-mealplan-summary-label">Kalori Diet Pasien</span>
                                    <div id="meal_plan_base_kcal" class="slimming-mealplan-summary-value slimming-mealplan-summary-value--accent">-</div>
                                </div>
                            </div>

                            <table class="slimming-mealplan-table">
                                <tbody>
                                    <tr class="slimming-mealplan-section-row">
                                        <td colspan="3">Makan pagi (07.00-09.00)</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Protein hewani</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_breakfast_protein" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Sayur</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_breakfast_vegetable" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Lemak</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_breakfast_fat" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Buah</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_breakfast_fruit" class="slimming-mealplan-content">-</td>
                                    </tr>

                                    <tr class="slimming-mealplan-section-row">
                                        <td colspan="3">Selingan pagi (10.00-11.00)</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Buah</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_snack_morning" class="slimming-mealplan-content">-</td>
                                    </tr>

                                    <tr class="slimming-mealplan-section-row">
                                        <td colspan="3">Makan siang (12.00-14.00)</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Karbohidrat</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_lunch_carb" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Protein hewani</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_lunch_animal_protein" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Protein nabati</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_lunch_plant_protein" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Sayur</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_lunch_vegetable" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Lemak</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_lunch_fat" class="slimming-mealplan-content">-</td>
                                    </tr>

                                    <tr class="slimming-mealplan-section-row">
                                        <td colspan="3">Selingan sore (15.00-16.00)</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Buah</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_snack_afternoon" class="slimming-mealplan-content">-</td>
                                    </tr>

                                    <tr class="slimming-mealplan-section-row">
                                        <td colspan="3">Makan malam (18.00-20.00)</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Karbohidrat</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_dinner_carb" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Protein hewani</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_dinner_animal_protein" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Sayur</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_dinner_vegetable" class="slimming-mealplan-content">-</td>
                                    </tr>
                                    <tr>
                                        <td class="slimming-mealplan-label">Lemak</td>
                                        <td class="slimming-mealplan-separator">:</td>
                                        <td id="meal_plan_dinner_fat" class="slimming-mealplan-content">-</td>
                                    </tr>
                                </tbody>
                            </table>

                            <p id="meal_plan_note" class="slimming-mealplan-footnote">Pilih data kunjungan untuk melihat rekomendasi meal plan.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slimming-section-panel" data-section-panel="projection">
                <div class="slimming-card">
                    <div class="slimming-card-header">Progress &amp; Proyeksi</div>
                    <div class="slimming-data-card">
                        <div class="slimming-chart-grid mb-3">
                            <div>
                                <h6 class="font-weight-bold mb-1">Berat Badan</h6>
                                <div id="slimmingWeightChart" class="slimming-chart"></div>
                            </div>
                            <div>
                                <h6 class="font-weight-bold mb-1">Lemak, Visceral &amp; Lingkar Perut</h6>
                                <div id="slimmingCompositionChart" class="slimming-chart"></div>
                            </div>
                        </div>
                        <div class="slimming-mealplan-summary slimming-projection-summary">
                            <div class="slimming-mealplan-summary-item">
                                <span class="slimming-mealplan-summary-label">BMR Sekarang</span>
                                <div id="projection_bmr" class="slimming-mealplan-summary-value">-</div>
                            </div>
                            <div class="slimming-mealplan-summary-item">
                                <span class="slimming-mealplan-summary-label">Kalori Harian Anjuran</span>
                                <div id="projection_diet" class="slimming-mealplan-summary-value slimming-mealplan-summary-value--accent">-</div>
                            </div>
                            <div class="slimming-mealplan-summary-item">
                                <span class="slimming-mealplan-summary-label">Olahraga</span>
                                <div id="projection_exercise" class="slimming-mealplan-summary-value">-</div>
                            </div>
                            <div class="slimming-mealplan-summary-item">
                                <span class="slimming-mealplan-summary-label">Turun / Hari</span>
                                <div id="projection_daily" class="slimming-mealplan-summary-value">-</div>
                            </div>
                            <div class="slimming-mealplan-summary-item">
                                <span class="slimming-mealplan-summary-label">Turun / Bulan</span>
                                <div id="projection_monthly" class="slimming-mealplan-summary-value">-</div>
                            </div>
                        </div>
                        <p class="slimming-mealplan-footnote mb-3">Proyeksi dari data kunjungan yang dipilih: defisit 500 kkal (diet) + 350 kkal (olahraga) per hari, 1 kg = 7.700 kkal.</p>

                        <h6 class="font-weight-bold">Aktual vs Proyeksi</h6>
                        <div class="table-responsive mb-3">
                            <table id="projection_actual" class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Kunjungan</th>
                                        <th>Proyeksi</th>
                                        <th>Aktual</th>
                                        <th>Selisih</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <details class="slimming-projection-details">
                            <summary>Proyeksi Harian (5 bulan) &mdash; lihat tabel</summary>
                            <div class="table-responsive slimming-projection-scroll mt-2">
                                <table id="projection_table" class="table table-sm table-bordered table-striped mb-0">
                                    <thead><tr></tr></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </details>
                    </div>
                </div>
            </div>

            <div class="slimming-section-panel" data-section-panel="tindakan">
                <div class="slimming-card">
                    <div class="slimming-card-header">Tindakan Slimming</div>
                    <div class="slimming-data-card">
                        <div class="slimming-tindakan-layout">
                            <div class="slimming-tindakan-card">
                                <div class="slimming-tindakan-card-header">
                                    <h5 class="slimming-tindakan-card-title">Daftar Tindakan Slimming</h5>
                                    <div id="slimmingTindakanDateWarning" class="alert alert-warning py-1 px-2 mb-2 small" style="display:none">
                                        <i class="fas fa-exclamation-triangle"></i> Tanggal tindakan berbeda dari tanggal kunjungan ({{ \Carbon\Carbon::parse($visitDate)->format('d/m/Y') }}). Semua tombol Tambah di bawah memakai tanggal ini.
                                    </div>
                                    <div class="slimming-tindakan-toolbar">
                                        <label for="slimmingTindakanDate">Tanggal tindakan</label>
                                        <input type="date" id="slimmingTindakanDate" class="form-control slimming-tindakan-date" value="{{ $visitDate }}" data-visit-date="{{ $visitDate }}">
                                        <a href="{{ route('erm.tindakan.create', $visitation->id) }}" class="btn btn-outline-primary btn-sm slimming-tindakan-cta">
                                            <i class="fas fa-external-link-alt"></i>
                                            <span>Halaman Tindakan</span>
                                        </a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="slimming-tindakan-table">
                                        <thead>
                                            <tr>
                                                <th>Tindakan</th>
                                                <th>Harga</th>
                                                <th class="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($availableSlimmingTindakan as $tindakanSlimming)
                                                @php
                                                    $multiVisitTotal = max((int) ($tindakanSlimming->multi_visit_total ?: 3), 2);
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <div class="slimming-tindakan-name">{{ $tindakanSlimming->nama }}</div>
                                                    </td>
                                                    <td>
                                                        <div class="slimming-tindakan-price">Normal: Rp {{ number_format((float) ($tindakanSlimming->harga ?? 0), 0, ',', '.') }}</div>
                                                        @if(!empty($tindakanSlimming->harga_paket_visit))
                                                            <div class="slimming-tindakan-price">{{ $multiVisitTotal }}x Visit: Rp {{ number_format((float) $tindakanSlimming->harga_paket_visit, 0, ',', '.') }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="slimming-tindakan-actions">
                                                            <form method="POST" action="{{ route('erm.tindakan.inform-consent.save') }}" class="js-slimming-tindakan-form">
                                                                @csrf
                                                                <input type="hidden" name="visitation_id" value="{{ $visitation->id }}">
                                                                <input type="hidden" name="tindakan_id" value="{{ $tindakanSlimming->id }}">
                                                                <input type="hidden" name="tanggal" value="{{ $visitDate }}" class="js-slimming-tindakan-date-target">
                                                                <input type="hidden" name="harga_type" value="normal">
                                                                <input type="hidden" name="reuse_existing_inform_consent" value="1">
                                                                <input type="hidden" name="return_url" value="{{ route('erm.slimming.create', [$visitation->id, 'section' => 'tindakan']) }}">
                                                                <button type="submit" class="btn btn-success btn-sm">Tambah Tindakan</button>
                                                            </form>
                                                            @if(!empty($tindakanSlimming->harga_paket_visit))
                                                                <form method="POST" action="{{ route('erm.tindakan.inform-consent.save') }}" class="js-slimming-tindakan-form">
                                                                    @csrf
                                                                    <input type="hidden" name="visitation_id" value="{{ $visitation->id }}">
                                                                    <input type="hidden" name="tindakan_id" value="{{ $tindakanSlimming->id }}">
                                                                    <input type="hidden" name="tanggal" value="{{ $visitDate }}" class="js-slimming-tindakan-date-target">
                                                                    <input type="hidden" name="harga_type" value="3x">
                                                                    <input type="hidden" name="reuse_existing_inform_consent" value="1">
                                                                    <input type="hidden" name="return_url" value="{{ route('erm.slimming.create', [$visitation->id, 'section' => 'tindakan']) }}">
                                                                    <button type="submit" class="btn btn-primary btn-sm">Tambah {{ $multiVisitTotal }}x</button>
                                                                </form>
                                                            @endif
                                                            <a href="{{ route('erm.tindakan.inform-consent', ['id' => $tindakanSlimming->id, 'visitation_id' => $visitation->id]) }}" target="_blank" class="btn btn-outline-secondary btn-sm">Inform Consent</a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3">
                                                        <div class="slimming-empty-state mb-0">Belum ada master tindakan slimming aktif untuk spesialisasi kunjungan ini.</div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="slimming-tindakan-card">
                                <div class="slimming-tindakan-card-header">
                                    <h5 class="slimming-tindakan-card-title">Riwayat Tindakan Slimming <small class="text-muted">(semua kunjungan)</small></h5>
                                </div>
                                <div id="slimming_tindakan_list" class="slimming-tindakan-history">
                                    @include('erm.slimming.partials.riwayat-list')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slimming-section-panel" data-section-panel="edukasi">
                <div class="slimming-card">
                    <div class="slimming-card-header slimming-card-header--with-action">
                        <span>Edukasi Diet</span>
                        @if(count($edukasiSlides))
                            <button type="button" id="edukasiFullscreen" class="btn btn-outline-primary btn-sm" title="Layar penuh untuk ditunjukkan ke pasien (F)"><i class="fas fa-expand"></i> Layar Penuh</button>
                        @endif
                    </div>
                    <div class="slimming-data-card">
                        @if(count($edukasiSlides) === 0)
                            <div class="slimming-empty-state mb-0">Belum ada slide edukasi. Letakkan gambar slide di folder public/img/edukasi/slimming.</div>
                        @else
                            <div id="edukasiViewer" class="edukasi-viewer" tabindex="0">
                                <div class="edukasi-stage">
                                    <img id="edukasiSlide" src="{{ $edukasiSlides[0] }}" alt="Slide edukasi 1">
                                    <button type="button" class="edukasi-nav edukasi-nav--prev" id="edukasiPrev" aria-label="Slide sebelumnya"><i class="fas fa-chevron-left"></i></button>
                                    <button type="button" class="edukasi-nav edukasi-nav--next" id="edukasiNext" aria-label="Slide berikutnya"><i class="fas fa-chevron-right"></i></button>
                                    <span class="edukasi-counter"><span id="edukasiIndex">1</span> / {{ count($edukasiSlides) }}</span>
                                    <button type="button" class="edukasi-exit" id="edukasiExit" aria-label="Keluar layar penuh"><i class="fas fa-compress"></i></button>
                                </div>
                                <div class="edukasi-thumbs" id="edukasiThumbs">
                                    @foreach($edukasiSlides as $index => $slide)
                                        <button type="button" class="edukasi-thumb {{ $index === 0 ? 'is-active' : '' }}" data-index="{{ $index }}" aria-label="Slide {{ $index + 1 }}">
                                            <img src="{{ $slide }}" alt="" loading="lazy">
                                        </button>
                                    @endforeach
                                </div>
                                <small class="text-muted d-block mt-2">Geser dengan tombol panah, keyboard &larr; &rarr;, atau usap di layar sentuh. Tekan F untuk layar penuh.</small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="slimming-section-panel" data-section-panel="supplement">
                <div class="slimming-card">
                    <div class="slimming-card-header">Suplemen</div>
                    <div class="slimming-data-card">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Obat / suplemen yang diberikan farmasi pada kunjungan slimming pasien ini.</small>
                            <a href="{{ route('erm.eresep.create', $visitation->id) }}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-prescription"></i> E-Resep kunjungan ini</a>
                        </div>
                        @if($suplemen->isEmpty())
                            <div class="slimming-empty-state mb-0">Belum ada obat / suplemen dari e-resep farmasi pada kunjungan slimming pasien ini.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kunjungan</th>
                                            <th>Obat / Suplemen</th>
                                            <th class="text-right">Jumlah</th>
                                            <th>Aturan Pakai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($suplemen as $item)
                                            <tr>
                                                <td>{{ $item['tanggal'] ? \Carbon\Carbon::parse($item['tanggal'])->format('d/m/Y') : '-' }}</td>
                                                <td>{{ $item['nama'] }} @if($item['racikan'])<small class="text-muted">({{ $item['racikan'] }})</small>@endif</td>
                                                <td class="text-right">{{ $item['jumlah'] ?? '-' }}</td>
                                                <td>{{ $item['aturan_pakai'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('erm.partials.modal-pdf-preview')
<link rel="stylesheet" href="{{ asset('css/erm-penunjang.css') }}?v={{ filemtime(public_path('css/erm-penunjang.css')) }}">

<div class="modal fade slimming-modal" id="slimmingInputModal" tabindex="-1" role="dialog" aria-labelledby="slimmingInputModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('erm.slimming.store') }}">
                @csrf
                <input type="hidden" name="visitation_id" value="{{ $visitation->id }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="slimmingInputModalLabel">Input Data Slimming</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @php
                        // Same order as the Karada print-out, so the perawat copies it top to bottom
                        $slimmingFormSections = [
                            ['Data Pasien', null, [
                                ['usia', 'Usia', 'tahun', '1', old('usia', $pasienAge), null],
                                ['tb', 'Tinggi Badan', 'cm', '0.1', old('tb'), null],
                                ['bb', 'BB Timbangan', 'kg', '0.1', old('bb'), 'Timbangan biasa. Boleh kosong bila sama dengan Weight Karada.'],
                            ]],
                            ['Hasil Karada', 'Ikuti urutan struk Karada.', [
                                ['base_weight', 'Weight', 'kg', '0.1', old('base_weight'), 'Dipakai untuk semua hitungan (kosong = BB timbangan).'],
                                ['base_fat', 'Fat', '%', '0.1', old('base_fat'), null],
                                ['base_visceral_fat', 'Visceral Fat', 'level', '0.5', old('base_visceral_fat'), null],
                                ['base_kcal', 'Kcal', 'kkal', '1', old('base_kcal'), 'Kosong = dihitung rumus Harris-Benedict.'],
                                ['base_bmi', 'BMI', 'kg/m²', '0.01', old('base_bmi'), 'Terisi otomatis dari TB dan Weight.'],
                                ['base_body_age', 'Body Age', 'tahun', '1', old('base_body_age'), null],
                            ]],
                            ['Subcutaneous Fat', 'Persen (%).', [
                                ['subcutaneous_whole_body', 'Whole Body', '%', '0.1', old('subcutaneous_whole_body'), null],
                                ['subcutaneous_trunk', 'Trunk', '%', '0.1', old('subcutaneous_trunk'), null],
                                ['subcutaneous_arms', 'Arms', '%', '0.1', old('subcutaneous_arms'), null],
                                ['subcutaneous_legs', 'Legs', '%', '0.1', old('subcutaneous_legs'), null],
                            ]],
                            ['Skeletal Muscle', 'Persen (%).', [
                                ['skeletal_whole_body', 'Whole Body', '%', '0.1', old('skeletal_whole_body'), null],
                                ['skeletal_trunk', 'Trunk', '%', '0.1', old('skeletal_trunk'), null],
                                ['skeletal_arms', 'Arms', '%', '0.1', old('skeletal_arms'), null],
                                ['skeletal_legs', 'Legs', '%', '0.1', old('skeletal_legs'), null],
                            ]],
                            ['Ukur Lingkar', 'Meteran, dalam cm.', [
                                ['lingkar_lengan_kiri', 'Lengan Kiri', 'cm', '0.1', old('lingkar_lengan_kiri'), null],
                                ['lingkar_lengan_kanan', 'Lengan Kanan', 'cm', '0.1', old('lingkar_lengan_kanan'), null],
                                ['lingkar_paha_kiri', 'Paha Kiri', 'cm', '0.1', old('lingkar_paha_kiri'), null],
                                ['lingkar_paha_kanan', 'Paha Kanan', 'cm', '0.1', old('lingkar_paha_kanan'), null],
                                ['lingkar_perut', 'Perut', 'cm', '0.1', old('lingkar_perut'), null],
                            ]],
                        ];
                    @endphp

                    @foreach($slimmingFormSections as [$sectionTitle, $sectionHint, $fields])
                        <div class="slimming-modal-section">
                            <div class="slimming-modal-section-title">
                                {{ $sectionTitle }}
                                @if($sectionHint)<small class="text-muted">{{ $sectionHint }}</small>@endif
                            </div>
                            <div class="row">
                                @foreach($fields as [$name, $label, $unit, $step, $value, $help])
                                    <div class="{{ count($fields) === 3 ? 'col-md-4' : (count($fields) === 6 ? 'col-md-4 col-lg-2' : 'col-md-3') }} {{ count($fields) === 5 ? 'col-lg' : '' }}">
                                        <div class="form-group">
                                            <label for="{{ $name }}" class="slimming-field-label">{{ $label }}</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="{{ $step }}" min="0" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}">
                                                <div class="input-group-append"><span class="input-group-text">{{ $unit }}</span></div>
                                            </div>
                                            @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            @if($help)<small class="form-text text-muted">{{ $help }}</small>@endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="slimming-modal-section">
                        <div class="slimming-modal-section-title">Target <small class="text-muted">Opsional, diisi dokter. Berlaku sampai diubah.</small></div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="target_bb" class="slimming-field-label">Target BB</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.1" min="0" class="form-control @error('target_bb') is-invalid @enderror" id="target_bb" name="target_bb" value="{{ old('target_bb') }}" placeholder="Kosong = BB ideal">
                                        <div class="input-group-append"><span class="input-group-text">kg</span></div>
                                    </div>
                                    @error('target_bb')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="target_tanggal" class="slimming-field-label">Target Tanggal</label>
                                    <input type="date" class="form-control form-control-sm @error('target_tanggal') is-invalid @enderror" id="target_tanggal" name="target_tanggal" value="{{ old('target_tanggal') }}">
                                    @error('target_tanggal')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <small class="text-muted">Kosong: target = BB ideal (BMI 22), tanggal = kunjungan pertama + 5 bulan.</small>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted"><kbd>Enter</kbd> pindah ke isian berikutnya.</small>
                </div>
                <div class="modal-footer">
                    <small id="slimmingInputModeNote" class="text-muted mr-auto"></small>
                    @if(auth()->user() && auth()->user()->hasRole('Admin'))
                        {{-- Testing aid, Admin only: fills every field with plausible values --}}
                        <button type="button" id="slimmingDummyButton" class="btn btn-warning text-dark" title="Isi semua field dengan data contoh (hanya Admin)">
                            <i class="fas fa-magic"></i> Isi Dummy
                        </button>
                    @endif
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/erm-pdf-preview.js') }}?v={{ filemtime(public_path('js/erm-pdf-preview.js')) }}"></script>
@include('erm.slimming.partials.calc-js')
<script>
    $(function () {
        const slimmingDataUrl = '{{ route('erm.slimming.data', $visitation->id) }}';
        const currentVisitationId = @json((string) $visitation->id);
        const pasienGender = @json($pasienGender);
        const pasienUsia = @json($pasienAge);
        const initialSection = @json(request('section', 'analysis'));
        const SlimmingCalc = window.SlimmingCalc;
        const {
            formatDecimal, formatRange, formatVisitDate, parseVisitDate, formatMealPlanNumber, idealWeight,
            bmiInterpretation, visceralFatInterpretation, weightRange, weightInterpretation,
            segmentalFatInterpretation, segmentalSkeletalInterpretation
        } = SlimmingCalc;
        const mealPlanReferenceCalories = SlimmingCalc.MEAL_PLAN_REFERENCE_KCAL;
        const printUrlTemplate = '{{ route('erm.slimming.print', '__ID__') }}';
        const summaryUnits = {
            base_weight: ' kg',
            base_bmi: '',
            base_body_age: '',
            base_fat: '',
            base_visceral_fat: '',
            skeletal_whole_body: ''
        };
        let recordsCache = [];
        let activeSlimmingIndex = null;

        function formatSummaryValue(value, unit) {
            if (value === null || value === undefined || value === '') {
                return '-';
            }

            return formatDecimal(value) + unit;
        }

        function setInterpretationCell(selector, label) {
            const cell = $(selector);
            const statusClass = 'status-' + String(label || '-')
                .toLowerCase()
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9-]/g, '');

            cell.removeClass(function (index, className) {
                return (className.match(/(^|\s)status-[^\s]+/g) || []).join(' ');
            });

            cell.text(label || '-');

            if (label && label !== '-') {
                cell.addClass(statusClass);
            }
        }

        function buildTrendMarkup(currentValue, previousValue) {
            if (currentValue === null || previousValue === null || Number.isNaN(currentValue) || Number.isNaN(previousValue)) {
                return '';
            }

            const difference = currentValue - previousValue;
            if (difference === 0) {
                return '<span class="slimming-trend slimming-trend--same">= 0,00</span>';
            }

            const direction = difference > 0 ? 'up' : 'down';
            const arrow = difference > 0 ? '▲' : '▼';
            return '<span class="slimming-trend slimming-trend--' + direction + '">' + arrow + ' ' + formatDecimal(Math.abs(difference)) + '</span>';
        }

        function isCurrentVisit(record) {
            return record && String(record.visitation_id) === currentVisitationId;
        }

        function resolveActiveIndex(records) {
            if (!Array.isArray(records) || records.length === 0) {
                return null;
            }

            if (activeSlimmingIndex !== null && records[activeSlimmingIndex]) {
                return activeSlimmingIndex;
            }

            const currentVisitIndex = records.findIndex(function (record) {
                return isCurrentVisit(record);
            });

            return currentVisitIndex >= 0 ? currentVisitIndex : 0;
        }

        function renderVisitCell(record) {
            const parsedVisit = parseVisitDate(record.visitation_date);
            const formattedVisitDate = parsedVisit ? SlimmingCalc.formatShortDate(parsedVisit) : formatVisitDate(record.visitation_date);
            const currentVisitBadge = isCurrentVisit(record)
                ? '<span class="slimming-current-visit" title="Kunjungan ini">Ini</span>'
                : '';

            return '<span class="slimming-visit-cell">' +
                '<span>' + formattedVisitDate + '</span>' +
                currentVisitBadge +
            '</span>';
        }

        function formatSummaryBlockValue(selector, value) {
            $(selector).text(value || '-');
        }

        function escapeHtml(value) {
            return $('<div>').text(value || '').html();
        }

        function showSlimmingAjaxFlash(type, message) {
            const alertClass = type === 'error' ? 'alert-danger' : 'alert-success';

            $('#slimmingAjaxFlash').html(
                '<div class="alert ' + alertClass + '">' + escapeHtml(message || '-') + '</div>'
            );
        }

        function showSlimmingSuccessSwal(message) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: message || 'Tindakan slimming berhasil ditambahkan.',
                    timer: 1800,
                    showConfirmButton: false
                });
                return;
            }

            showSlimmingAjaxFlash('success', message || 'Tindakan slimming berhasil ditambahkan.');
        }

        function showSlimmingErrorSwal(message) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: message || 'Gagal memproses data.'
                });
                return;
            }

            showSlimmingAjaxFlash('error', message || 'Gagal memproses data.');
        }

        function renderSlimmingTindakanHistoryItem(riwayatId, multiVisitUsageId, name, dateLabel, informConsentUrl) {
            const safeName = escapeHtml(name || 'Tindakan Slimming');
            const safeDateLabel = escapeHtml(dateLabel || '-');
            const safeInformConsentUrl = escapeHtml(informConsentUrl || '#');
            const safeRiwayatId = escapeHtml(riwayatId || '');
            const safeMultiVisitUsageId = multiVisitUsageId === null || multiVisitUsageId === undefined ? '' : escapeHtml(multiVisitUsageId);

            return '' +
                '<div class="slimming-tindakan-history-item" data-riwayat-id="' + safeRiwayatId + '" data-multi-visit-usage-id="' + safeMultiVisitUsageId + '">' +
                    '<h5 class="slimming-list-item-title">' + safeName + '</h5>' +
                    '<div class="slimming-tindakan-history-meta">' +
                        '<span>' + safeDateLabel + '</span>' +
                        '<div class="slimming-tindakan-actions">' +
                            '<a href="' + safeInformConsentUrl + '" target="_blank" class="btn btn-outline-secondary btn-sm">Inform Consent</a>' +
                            '<button type="button" class="btn btn-outline-danger btn-sm js-cancel-slimming-riwayat" data-riwayat-id="' + safeRiwayatId + '" data-multi-visit-usage-id="' + safeMultiVisitUsageId + '">Batal</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        }

        function ensureSlimmingTindakanEmptyState() {
            const $historyList = $('#slimming_tindakan_list');

            if ($historyList.find('.slimming-tindakan-history-item').length === 0 && $historyList.find('.slimming-empty-state').length === 0) {
                $historyList.html('<div class="slimming-empty-state">Belum ada riwayat tindakan slimming untuk pasien ini.</div>');
            }
        }

        function setMealPlanField(selector, value) {
            $(selector).html(value || '-');
        }

        function setMetricCell(selector, value, unit, previousValue) {
            const cell = $(selector);
            const hasValue = value !== null && value !== undefined && value !== '' && !Number.isNaN(Number(value));

            if (!hasValue) {
                cell.html('-');
                return;
            }

            const currentNumber = Number(value);
            const previousNumber = previousValue !== null && previousValue !== undefined && previousValue !== '' && !Number.isNaN(Number(previousValue))
                ? Number(previousValue)
                : null;

            cell.html(
                '<span class="slimming-metric-value">' +
                    '<span>' + formatDecimal(currentNumber) + unit + '</span>' +
                    buildTrendMarkup(currentNumber, previousNumber) +
                '</span>'
            );
        }

        function formatSegmentalValue(value, unit, fallbackLabel) {
            if (value === null || value === undefined || value === '' || Number.isNaN(Number(value))) {
                return fallbackLabel || '-';
            }

            return formatDecimal(value) + unit;
        }

        function buildSegmentalStatus(label) {
            if (!label || label === '-') {
                return '-';
            }

            const statusClass = 'slimming-segmental-pill--' + String(label)
                .toLowerCase()
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9-]/g, '');

            return '<span class="slimming-segmental-pill ' + statusClass + '">' + label + '</span>';
        }

        function setSegmentalMetric(valueSelector, statusSelector, label, value, unit, interpretation) {
            $(valueSelector).text(label + ': ' + formatSegmentalValue(value, unit, '-'));
            if (statusSelector) {
                $(statusSelector).html(buildSegmentalStatus(interpretation));
            }
        }

        function setSegmentalSingle(selector, label, value, unit) {
            $(selector).text(label + ': ' + formatSegmentalValue(value, unit, '-'));
        }

        function formatKcal(value) {
            return value === null || value === undefined || isNaN(value) ? '-' : Math.round(value).toLocaleString('id-ID') + ' kkal';
        }

        function updateDataOverview(records, selectedRecord) {
            records = Array.isArray(records) ? records : [];
            const firstRecord = records.length > 0 ? records[records.length - 1] : null;
            const heightCm = selectedRecord ? SlimmingCalc.num(selectedRecord.tb) : null;
            const weightKg = SlimmingCalc.recordWeight(selectedRecord);
            const bmiValue = selectedRecord ? SlimmingCalc.num(selectedRecord.base_bmi) : null;
            const kcal = SlimmingCalc.effectiveKcal(selectedRecord, pasienGender);
            const ideal = idealWeight(heightCm);
            const target = activeTarget(records, selectedRecord);
            const targetIdealDate = target.tanggal
                ? SlimmingCalc.parseVisitDate(target.tanggal)
                : (firstRecord ? SlimmingCalc.goalDate(firstRecord.visitation_date) : null);
            const targetWeight = target.bb !== null ? target.bb : ideal;
            const toLose = weightKg !== null && targetWeight !== null ? weightKg - targetWeight : null;

            formatSummaryBlockValue('#summary_first_visit', firstRecord ? formatVisitDate(firstRecord.visitation_date) : '-');
            formatSummaryBlockValue('#summary_data_weight', formatSegmentalValue(weightKg, ' kg', '-'));
            formatSummaryBlockValue('#summary_data_height', formatSegmentalValue(heightCm, ' cm', '-'));
            if (bmiValue !== null) {
                const bmiLabel = bmiInterpretation(bmiValue);
                const bmiTone = /^Obes/.test(bmiLabel) ? 'danger' : (bmiLabel === 'Overweight' ? 'warning' : (bmiLabel === 'Normal' ? 'success' : 'info'));
                $('#summary_data_bmi').html(escapeHtml(formatSegmentalValue(bmiValue, '', '-'))
                    + ' <span class="sl-data-badge sl-data-badge--' + bmiTone + '">' + escapeHtml(bmiLabel) + '</span>');
            } else {
                $('#summary_data_bmi').text('-');
            }
            formatSummaryBlockValue('#summary_ideal_weight', formatSegmentalValue(ideal, ' kg', '-'));
            formatSummaryBlockValue('#summary_base_kcal', kcal.value !== null
                ? formatKcal(kcal.value) + (kcal.source === 'harris-benedict' ? ' (rumus)' : '')
                : '-');
            formatSummaryBlockValue('#summary_diet_kcal', formatKcal(SlimmingCalc.dietKcal(kcal.value)));
            $('#summary_target_label').text(target.bb !== null || target.tanggal ? 'Target dokter' : 'Target (BB ideal)');
            if (targetWeight !== null || targetIdealDate) {
                const targetSub = [];
                if (toLose > 0) { targetSub.push('turun ' + formatDecimal(toLose) + ' kg'); }
                if (targetIdealDate) { targetSub.push('s/d ' + SlimmingCalc.formatShortDate(targetIdealDate)); }
                $('#summary_target_ideal_date').html(escapeHtml(formatSegmentalValue(targetWeight, ' kg', '-'))
                    + (targetSub.length ? '<span class="sl-data-hero-sub">' + escapeHtml(targetSub.join(' \u00b7 ')) + '</span>' : ''));
            } else {
                $('#summary_target_ideal_date').text('-');
            }
            $('#summary_base_kcal').attr('title', kcal.source === 'harris-benedict'
                ? 'Kcal Karada kosong: dihitung dengan rumus Harris-Benedict dari BB, TB, usia dan jenis kelamin'
                : '');
        }

        // Target in force on the selected measurement: its own, else the latest one set on an earlier visit
        function activeTarget(records, selectedRecord) {
            const start = Math.max(records.indexOf(selectedRecord), 0);
            for (let i = start; i < records.length; i++) {
                const bb = SlimmingCalc.num(records[i].target_bb);
                if (bb !== null || records[i].target_tanggal) {
                    return { bb: bb, tanggal: records[i].target_tanggal || null };
                }
            }
            return { bb: null, tanggal: null };
        }

        let weightChart = null;
        let compositionChart = null;

        function updateCharts(records, selectedRecord) {
            if (typeof window.ApexCharts !== 'function') {
                $('#slimmingWeightChart, #slimmingCompositionChart').html('<div class="slimming-empty-state mb-0">Grafik tidak tersedia.</div>');
                return;
            }

            const ascending = records.slice().reverse().filter(function (record) {
                return SlimmingCalc.parseVisitDate(record.visitation_date);
            });
            const time = function (record) { return SlimmingCalc.parseVisitDate(record.visitation_date).getTime(); };
            const point = function (key) {
                return ascending
                    .filter(function (record) { return SlimmingCalc.num(record[key]) !== null; })
                    .map(function (record) { return { x: time(record), y: SlimmingCalc.num(record[key]) }; });
            };
            const actual = ascending
                .filter(function (record) { return SlimmingCalc.recordWeight(record) !== null; })
                .map(function (record) { return { x: time(record), y: SlimmingCalc.recordWeight(record) }; });

            // Projection from the first measurement (programme start), one point a week
            const projectionPoints = [];
            const firstWithWeight = ascending.find(function (record) { return SlimmingCalc.recordWeight(record) !== null; });
            if (firstWithWeight) {
                const plan = SlimmingCalc.projection(firstWithWeight.visitation_date, SlimmingCalc.recordWeight(firstWithWeight));
                if (plan) {
                    plan.months.flat().forEach(function (day) {
                        if (day.index % 7 === 0 || day.index === 154) {
                            projectionPoints.push({ x: day.date.getTime(), y: Math.round(day.weight * 10) / 10 });
                        }
                    });
                }
            }

            const target = activeTarget(records, records[0] || null);
            const latestHeight = ascending.length ? SlimmingCalc.num(ascending[ascending.length - 1].tb) : null;
            const targetWeight = target.bb !== null ? target.bb : idealWeight(latestHeight);

            function chartTextColor() {
                return document.documentElement.classList.contains('theme-dark') ? '#cbd5e1' : '#334155';
            }

            const weightOptions = {
                chart: { type: 'line', height: 260, foreColor: chartTextColor(), toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false } },
                series: [
                    { name: 'Aktual', data: actual },
                    { name: 'Proyeksi', data: projectionPoints }
                ],
                stroke: { width: [3, 2], dashArray: [0, 5], curve: 'straight' },
                markers: { size: [5, 0] },
                colors: ['#2563eb', '#94a3b8'],
                xaxis: { type: 'datetime', labels: { datetimeUTC: false } },
                yaxis: { labels: { formatter: function (value) { return value === null || value === undefined ? '' : value.toFixed(1); } } },
                tooltip: { x: { format: 'dd MMM yyyy' }, y: { formatter: function (value) { return value === null || value === undefined ? '-' : formatDecimal(value) + ' kg'; } } },
                annotations: targetWeight !== null ? {
                    yaxis: [{ y: targetWeight, borderColor: '#16a34a', strokeDashArray: 4, label: { text: 'Target ' + formatDecimal(targetWeight) + ' kg', style: { background: '#16a34a', color: '#fff' } } }]
                } : {},
                legend: { position: 'top' },
                noData: { text: 'Belum ada data berat badan' }
            };

            const compositionOptions = {
                chart: { type: 'line', height: 260, foreColor: chartTextColor(), toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false } },
                series: [
                    { name: 'Body Fat (%)', data: point('base_fat') },
                    { name: 'Visceral', data: point('base_visceral_fat') },
                    { name: 'Lingkar Perut (cm)', data: point('lingkar_perut') }
                ],
                stroke: { width: 2, curve: 'straight' },
                markers: { size: 4 },
                colors: ['#f97316', '#dc2626', '#0d9488'],
                xaxis: { type: 'datetime', labels: { datetimeUTC: false } },
                yaxis: [
                    { seriesName: 'Body Fat (%)', title: { text: '% / level' }, labels: { formatter: function (value) { return value === null || value === undefined ? '' : value.toFixed(0); } } },
                    { seriesName: 'Body Fat (%)', show: false },
                    { seriesName: 'Lingkar Perut (cm)', opposite: true, title: { text: 'cm' }, labels: { formatter: function (value) { return value === null || value === undefined ? '' : value.toFixed(0); } } }
                ],
                tooltip: { shared: true, x: { format: 'dd MMM yyyy' } },
                legend: { position: 'top' },
                noData: { text: 'Belum ada data' }
            };

            if (weightChart) { weightChart.destroy(); }
            if (compositionChart) { compositionChart.destroy(); }
            $('#slimmingWeightChart, #slimmingCompositionChart').empty();
            weightChart = new ApexCharts(document.querySelector('#slimmingWeightChart'), weightOptions);
            compositionChart = new ApexCharts(document.querySelector('#slimmingCompositionChart'), compositionOptions);
            weightChart.render();
            compositionChart.render();
        }

        const mealPlanFields = [
            'breakfast_protein', 'breakfast_vegetable', 'breakfast_fat', 'breakfast_fruit', 'snack_morning',
            'lunch_carb', 'lunch_animal_protein', 'lunch_plant_protein', 'lunch_vegetable', 'lunch_fat',
            'snack_afternoon', 'dinner_carb', 'dinner_animal_protein', 'dinner_vegetable', 'dinner_fat'
        ];

        function updateMealPlan(selectedRecord) {
            const kcal = SlimmingCalc.effectiveKcal(selectedRecord, pasienGender);
            const dietKcal = SlimmingCalc.dietKcal(kcal.value);
            const plan = SlimmingCalc.mealPlan(dietKcal);

            formatSummaryBlockValue('#meal_plan_reference_kcal', formatSegmentalValue(mealPlanReferenceCalories, ' kkal', '-'));
            formatSummaryBlockValue('#meal_plan_base_kcal', formatSegmentalValue(dietKcal, ' kkal', '-'));

            mealPlanFields.forEach(function (field) {
                setMealPlanField('#meal_plan_' + field, plan ? plan[field] : '-');
            });

            if (!plan) {
                $('#meal_plan_note').text('Kebutuhan kalori belum tersedia pada kunjungan ini (isi Kcal Karada, atau BB, TB dan usia), sehingga meal plan belum dapat dihitung.');
                return;
            }

            $('#meal_plan_note').text(
                'Rumus yang dipakai: kalori diet pasien = kebutuhan kalori'
                + (kcal.source === 'harris-benedict' ? ' (rumus Harris-Benedict, Kcal Karada kosong)' : '')
                + ' - 500, lalu faktor skala = kalori diet pasien / kalori acuan ('
                + formatMealPlanNumber(dietKcal) + ' / ' + formatMealPlanNumber(mealPlanReferenceCalories)
                + '). Satuan rumah tangga dibulatkan ke angka praktis, sedangkan gram protein dan karbohidrat diskalakan proporsional.'
            );
        }

        function updateProjection(records, selectedRecord) {
            const kcal = SlimmingCalc.effectiveKcal(selectedRecord, pasienGender);
            const dietKcal = SlimmingCalc.dietKcal(kcal.value);
            const startWeight = SlimmingCalc.recordWeight(selectedRecord);
            const plan = selectedRecord ? SlimmingCalc.projection(selectedRecord.visitation_date, startWeight) : null;

            formatSummaryBlockValue('#projection_bmr', formatSegmentalValue(kcal.value, ' kkal', '-'));
            formatSummaryBlockValue('#projection_diet', formatSegmentalValue(dietKcal, ' kkal', '-'));
            formatSummaryBlockValue('#projection_exercise', SlimmingCalc.EXERCISE_KCAL + ' kkal');
            formatSummaryBlockValue('#projection_daily', plan ? formatDecimal(plan.dailyLoss) + ' kg' : '-');
            formatSummaryBlockValue('#projection_monthly', plan ? formatDecimal(plan.monthlyLoss) + ' kg' : '-');

            const $head = $('#projection_table thead tr').empty();
            const $body = $('#projection_table tbody').empty();
            const $actual = $('#projection_actual tbody').empty();

            if (!plan) {
                $head.append('<th>Proyeksi</th>');
                $body.append('<tr><td>Isi berat badan pada data kunjungan ini untuk melihat proyeksi.</td></tr>');
                $actual.append('<tr><td colspan="4">-</td></tr>');
                return;
            }

            plan.months.forEach(function (days, m) {
                $head.append('<th colspan="2">Bulan ' + (m + 1) + '</th>');
            });
            for (let d = 0; d < plan.months[0].length; d++) {
                let row = '<tr>';
                plan.months.forEach(function (days) {
                    const day = days[d];
                    row += '<td class="text-muted">' + escapeHtml(SlimmingCalc.formatShortDate(day.date)) + '</td>'
                        + '<td>' + formatDecimal(day.weight) + ' kg</td>';
                });
                $body.append(row + '</tr>');
            }

            // Later measurements against the projection from the selected visit
            const startDate = SlimmingCalc.parseVisitDate(selectedRecord.visitation_date);
            const later = records.filter(function (record) {
                const date = SlimmingCalc.parseVisitDate(record.visitation_date);
                return record !== selectedRecord && date && startDate && date > startDate && SlimmingCalc.recordWeight(record) !== null;
            }).reverse();

            if (later.length === 0) {
                $actual.append('<tr><td colspan="4" class="text-muted">Belum ada pengukuran setelah kunjungan ini.</td></tr>');
                return;
            }

            later.forEach(function (record) {
                const actual = SlimmingCalc.recordWeight(record);
                const projected = plan.weightAt(record.visitation_date);
                const diff = actual - projected;
                const diffClass = diff <= 0 ? 'text-success' : 'text-danger';
                $actual.append('<tr>'
                    + '<td>' + escapeHtml(formatVisitDate(record.visitation_date)) + '</td>'
                    + '<td>' + formatDecimal(projected) + ' kg</td>'
                    + '<td>' + formatDecimal(actual) + ' kg</td>'
                    + '<td class="' + diffClass + '">' + (diff > 0 ? '+' : '') + formatDecimal(diff) + ' kg</td>'
                    + '</tr>');
            });
        }
        function setActiveSection(sectionName) {
            $('[data-section-panel]').removeClass('is-active');
            $('[data-section-switch]').removeClass('is-active');
            $('[data-section-panel="' + sectionName + '"]').addClass('is-active');
            $('[data-section-switch="' + sectionName + '"]').addClass('is-active');
        }


        function updateSegmentalAnalysis(record, profile) {
            record = record || {};

            const subcutaneousArm = record.subcutaneous_arms !== undefined && record.subcutaneous_arms !== null ? parseFloat(record.subcutaneous_arms) : null;
            const subcutaneousTrunk = record.subcutaneous_trunk !== undefined && record.subcutaneous_trunk !== null ? parseFloat(record.subcutaneous_trunk) : null;
            const subcutaneousLeg = record.subcutaneous_legs !== undefined && record.subcutaneous_legs !== null ? parseFloat(record.subcutaneous_legs) : null;
            const skeletalArm = record.skeletal_arms !== undefined && record.skeletal_arms !== null ? parseFloat(record.skeletal_arms) : null;
            const skeletalTrunk = record.skeletal_trunk !== undefined && record.skeletal_trunk !== null ? parseFloat(record.skeletal_trunk) : null;
            const skeletalLeg = record.skeletal_legs !== undefined && record.skeletal_legs !== null ? parseFloat(record.skeletal_legs) : null;

            setSegmentalMetric('#segmental_fat_arm_value', '#segmental_fat_arm_status', 'Arm', subcutaneousArm, '%', segmentalFatInterpretation(subcutaneousArm, profile.segmentalFatThresholds.arm));
            setSegmentalMetric('#segmental_fat_trunk_value', '#segmental_fat_trunk_status', 'Trunk', subcutaneousTrunk, '%', segmentalFatInterpretation(subcutaneousTrunk, profile.segmentalFatThresholds.trunk));
            setSegmentalMetric('#segmental_fat_leg_value', '#segmental_fat_leg_status', 'Legs', subcutaneousLeg, '%', segmentalFatInterpretation(subcutaneousLeg, profile.segmentalFatThresholds.leg));
            setSegmentalSingle('#segmental_waist_value', 'Lingkar Perut', record.lingkar_perut, ' cm');
            $('#segmental_arm_left_size').text(formatSegmentalValue(record.lingkar_lengan_kiri, ' cm', '-'));
            $('#segmental_arm_right_size').text(formatSegmentalValue(record.lingkar_lengan_kanan, ' cm', '-'));
            $('#segmental_leg_left_size').text(formatSegmentalValue(record.lingkar_paha_kiri, ' cm', '-'));
            $('#segmental_leg_right_size').text(formatSegmentalValue(record.lingkar_paha_kanan, ' cm', '-'));

            setSegmentalMetric('#segmental_skeletal_arm_value', '#segmental_skeletal_arm_status', 'Arm', skeletalArm, '%', segmentalSkeletalInterpretation(skeletalArm, profile.segmentalSkeletalThresholds.arm));
            setSegmentalMetric('#segmental_skeletal_trunk_value', '#segmental_skeletal_trunk_status', 'Trunk', skeletalTrunk, '%', segmentalSkeletalInterpretation(skeletalTrunk, profile.segmentalSkeletalThresholds.trunk));
            setSegmentalMetric('#segmental_skeletal_leg_value', '#segmental_skeletal_leg_status', 'Legs', skeletalLeg, '%', segmentalSkeletalInterpretation(skeletalLeg, profile.segmentalSkeletalThresholds.leg));
        }
        function updateSummary(records, selectedIndex) {
            records = Array.isArray(records) ? records : [];
            const profile = SlimmingCalc.genderProfile(pasienGender);
            const activeIndex = selectedIndex !== null && records[selectedIndex] ? selectedIndex : resolveActiveIndex(records);
            const selectedRecord = activeIndex !== null ? records[activeIndex] : null;
            const previousRecord = activeIndex !== null && records[activeIndex + 1] ? records[activeIndex + 1] : null;
            const heightCm = selectedRecord && selectedRecord.tb !== undefined && selectedRecord.tb !== null ? parseFloat(selectedRecord.tb) : null;
            const baseWeight = selectedRecord && selectedRecord.base_weight !== undefined && selectedRecord.base_weight !== null ? parseFloat(selectedRecord.base_weight) : null;
            const baseBmi = selectedRecord && selectedRecord.base_bmi !== undefined && selectedRecord.base_bmi !== null ? parseFloat(selectedRecord.base_bmi) : null;
            const baseBodyAge = selectedRecord && selectedRecord.base_body_age !== undefined && selectedRecord.base_body_age !== null ? parseFloat(selectedRecord.base_body_age) : null;
            const baseFat = selectedRecord && selectedRecord.base_fat !== undefined && selectedRecord.base_fat !== null ? parseFloat(selectedRecord.base_fat) : null;
            const baseVisceralFat = selectedRecord && selectedRecord.base_visceral_fat !== undefined && selectedRecord.base_visceral_fat !== null ? parseFloat(selectedRecord.base_visceral_fat) : null;
            const subcutaneousWholeBody = selectedRecord && selectedRecord.subcutaneous_whole_body !== undefined && selectedRecord.subcutaneous_whole_body !== null ? parseFloat(selectedRecord.subcutaneous_whole_body) : null;
            const skeletalWholeBody = selectedRecord && selectedRecord.skeletal_whole_body !== undefined && selectedRecord.skeletal_whole_body !== null ? parseFloat(selectedRecord.skeletal_whole_body) : null;

            activeSlimmingIndex = activeIndex;
            updateViewingBar(records, activeIndex);

            setMetricCell('#summary_base_weight', selectedRecord ? selectedRecord.base_weight : null, summaryUnits.base_weight, previousRecord ? previousRecord.base_weight : null);
            setMetricCell('#summary_base_bmi', selectedRecord ? selectedRecord.base_bmi : null, summaryUnits.base_bmi, previousRecord ? previousRecord.base_bmi : null);
            setMetricCell('#summary_base_body_age', selectedRecord ? selectedRecord.base_body_age : null, summaryUnits.base_body_age, previousRecord ? previousRecord.base_body_age : null);
            setMetricCell('#summary_base_fat', selectedRecord ? selectedRecord.base_fat : null, '%', previousRecord ? previousRecord.base_fat : null);
            setMetricCell('#summary_base_visceral_fat', selectedRecord ? selectedRecord.base_visceral_fat : null, '', previousRecord ? previousRecord.base_visceral_fat : null);
            setMetricCell('#summary_subcutaneous_whole_body', selectedRecord ? selectedRecord.subcutaneous_whole_body : null, '%', previousRecord ? previousRecord.subcutaneous_whole_body : null);
            setMetricCell('#summary_skeletal_whole_body', selectedRecord ? selectedRecord.skeletal_whole_body : null, '%', previousRecord ? previousRecord.skeletal_whole_body : null);
            $('#summary_base_weight_normal').text(weightRange(heightCm));
            setInterpretationCell('#summary_base_weight_interpretation', weightInterpretation(baseWeight, heightCm));
            setInterpretationCell('#summary_base_bmi_interpretation', bmiInterpretation(baseBmi));
            const recordUsiaRaw = selectedRecord ? SlimmingCalc.num(selectedRecord.usia) : null;
            const recordUsia = recordUsiaRaw !== null ? recordUsiaRaw : pasienUsia;
            $('#summary_base_body_age_normal').text(SlimmingCalc.bodyAgeNormal(recordUsia));
            setInterpretationCell('#summary_base_body_age_interpretation', SlimmingCalc.bodyAgeInterpretation(baseBodyAge, recordUsia));
            $('#summary_base_fat_normal').text(profile.bodyFatNormal);
            setInterpretationCell('#summary_base_fat_interpretation', profile.bodyFatInterpretation(baseFat));
            $('#summary_subcutaneous_whole_body_normal').text(profile.subcutaneousNormal);
            setInterpretationCell('#summary_subcutaneous_whole_body_interpretation', profile.subcutaneousInterpretation(subcutaneousWholeBody));
            setInterpretationCell('#summary_base_visceral_fat_interpretation', visceralFatInterpretation(baseVisceralFat));
            $('#summary_skeletal_whole_body_normal').text(profile.skeletalNormal);
            setInterpretationCell('#summary_skeletal_whole_body_interpretation', profile.skeletalInterpretation(skeletalWholeBody));
            updateDataOverview(records, selectedRecord);
            updateMealPlan(selectedRecord);
            updateSegmentalAnalysis(selectedRecord, profile);
            updateProjection(records, selectedRecord);
            updateCharts(records, selectedRecord);
        }

        const slimmingTable = $('#slimmingTable').DataTable({
            dom: 'tp',
            // One page of rows: no pager
            drawCallback: function () {
                const api = this.api();
                $(api.table().container()).find('.dataTables_paginate').toggle(api.page.info().pages > 1);
            },
            pageLength: 5,
            autoWidth: false,
            processing: true,
            ajax: {
                url: slimmingDataUrl,
                dataSrc: function (json) {
                    recordsCache = json.records || [];
                    updateSummary(recordsCache, activeSlimmingIndex);
                    return recordsCache;
                }
            },
            columns: [
                {
                    data: null,
                    defaultContent: '-',
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            // Sort on the raw date (+ created_at order), not the "12 Desember 2026" label
                            const parsed = parseVisitDate(row.visitation_date);
                            return parsed ? parsed.getTime() : 0;
                        }

                        if (type !== 'display') {
                            return formatVisitDate(row.visitation_date);
                        }

                        return renderVisitCell(row);
                    }
                },
                {
                    data: null,
                    className: 'text-right text-nowrap',
                    render: function (data, type, row) {
                        const weight = SlimmingCalc.recordWeight(row);
                        if (type !== 'display') {
                            return weight === null ? 0 : weight;
                        }
                        return weight === null ? '-' : formatDecimal(weight) + ' kg';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-right text-nowrap',
                    render: function (data, type, row, meta) {
                        // recordsCache is newest first: the next row is the previous measurement
                        const weight = SlimmingCalc.recordWeight(row);
                        const previous = recordsCache[meta.row + 1] ? SlimmingCalc.recordWeight(recordsCache[meta.row + 1]) : null;
                        if (weight === null || previous === null) {
                            return type === 'display' ? '<span class="text-muted">-</span>' : 0;
                        }
                        const delta = weight - previous;
                        if (type !== 'display') {
                            return delta;
                        }
                        if (delta === 0) {
                            return '0,00';
                        }
                        return '<span class="' + (delta < 0 ? 'slimming-delta-down' : 'slimming-delta-up') + '">'
                            + (delta < 0 ? '▼ ' : '▲ ') + formatDecimal(Math.abs(delta)) + '</span>';
                    }
                },
                {
                    data: 'dokter_name',
                    defaultContent: '-',
                    className: 'slimming-dokter-cell',
                    render: function (data, type) {
                        if (type !== 'display' || !data) {
                            return data || '-';
                        }
                        return '<span title="' + escapeHtml(data) + '">' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'slimming-action-cell',
                    render: function (data, type, row, meta) {
                        if (type !== 'display') {
                            return 'Lihat';
                        }

                        const buttonClass = meta.row === activeSlimmingIndex ? 'btn-primary' : 'btn-outline-primary';
                        return '<button type="button" class="btn btn-sm ' + buttonClass + ' js-view-slimming" data-index="' + meta.row + '">Lihat</button> '
                            + '<button type="button" class="btn btn-sm btn-outline-secondary js-print-slimming" data-url="' + escapeHtml(printUrlTemplate.replace('__ID__', encodeURIComponent(row.id))) + '" title="Cetak BIA + Meal Plan"><i class="fas fa-print"></i><span class="slimming-btn-label"> Cetak</span></button> '
                            + '<button type="button" class="btn btn-sm btn-outline-danger js-delete-slimming" data-id="' + escapeHtml(String(row.id)) + '" title="Hapus data ini"><i class="fas fa-trash"></i></button>';
                    }
                }
            ],
            order: [[0, 'desc']]
        });

        $('#slimmingTable').on('click', '.js-view-slimming', function () {
            const selectedIndex = Number($(this).data('index'));

            if (Number.isNaN(selectedIndex) || !recordsCache[selectedIndex]) {
                return;
            }

            updateSummary(recordsCache, selectedIndex);
            slimmingTable.rows().invalidate().draw(false);
        });

        $('[data-section-switch]').on('click', function () {
            const sectionName = $(this).data('sectionSwitch');
            if (!sectionName) {
                return;
            }

            setActiveSection(sectionName);
        });

        $('#slimmingTindakanDate').on('change', function () {
            $('.js-slimming-tindakan-date-target').val($(this).val());
            $('#slimmingTindakanDateWarning').toggle($(this).val() !== String($(this).data('visitDate')));
        }).trigger('change');

        $(document).on('submit', '.js-slimming-tindakan-form', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $dateInput = $('#slimmingTindakanDate');
            // A date other than the visit's must be confirmed once per click
            if (!$form.data('dateConfirmed') && $dateInput.val() !== String($dateInput.data('visitDate'))) {
                confirmAction('Tanggal tindakan berbeda', 'Tindakan akan dicatat pada ' + formatVisitDate($dateInput.val()) + ', bukan tanggal kunjungan. Lanjutkan?', function () {
                    $form.data('dateConfirmed', true).trigger('submit');
                });
                return;
            }
            $form.removeData('dateConfirmed');
            const $button = $form.find('button[type="submit"]');
            const originalLabel = $button.text();
            const tindakanName = $.trim($form.closest('tr').find('.slimming-tindakan-name').text()) || 'Tindakan Slimming';
            const tanggalValue = $form.find('.js-slimming-tindakan-date-target').val();
            const informConsentUrl = $form.closest('tr').find('a.btn-outline-secondary').attr('href') || '#';

            $button.prop('disabled', true).text('Menyimpan...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).done(function (response) {
                const formattedDate = formatVisitDate(tanggalValue);
                const $historyList = $('#slimming_tindakan_list');
                const riwayatId = response && response.riwayatTindakan && response.riwayatTindakan.id ? response.riwayatTindakan.id : '';
                const multiVisitUsageId = response && response.riwayatTindakan ? response.riwayatTindakan.multi_visit_usage_id : '';

                $historyList.find('.slimming-empty-state').remove();
                $historyList.prepend(renderSlimmingTindakanHistoryItem(riwayatId, multiVisitUsageId, tindakanName, formattedDate, informConsentUrl));

                showSlimmingSuccessSwal(response && response.message ? response.message : 'Tindakan slimming berhasil ditambahkan.');
                setActiveSection('tindakan');
                reloadToTindakan();
            }).fail(function (xhr) {
                let errorMessage = 'Gagal menambahkan tindakan slimming.';

                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    if (xhr.responseJSON.errors) {
                        const firstError = Object.values(xhr.responseJSON.errors)[0];
                        if (Array.isArray(firstError) && firstError[0]) {
                            errorMessage = firstError[0];
                        }
                    }
                }

                showSlimmingAjaxFlash('error', errorMessage);
                setActiveSection('tindakan');
            }).always(function () {
                $button.prop('disabled', false).text(originalLabel);
            });
        });

        $(document).on('click', '.js-cancel-slimming-riwayat', function () {
            const $button = $(this);
            const riwayatId = $button.data('riwayatId');
            const multiVisitUsageId = $button.data('multiVisitUsageId');
            const $item = $button.closest('.slimming-tindakan-history-item');
            const tindakanName = $.trim($item.find('.slimming-list-item-title').text()) || 'tindakan ini';
            const confirmText = multiVisitUsageId
                ? 'Tindakan ini terhubung ke paket multi visit. Hanya sesi ini yang dibatalkan dan kuota paket dikembalikan 1 sesi. Sesi pertama paket baru bisa dibatalkan setelah sesi lanjutannya dibatalkan.'
                : 'Riwayat tindakan ini akan dibatalkan.';

            const performCancel = function () {
                const originalLabel = $button.text();
                $button.prop('disabled', true).text('Membatalkan...');

                $.ajax({
                    url: '{{ route('erm.tindakan.riwayat.destroy', '__ID__') }}'.replace('__ID__', riwayatId),
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).done(function (response) {
                    const removedIds = Array.isArray(response && response.removed_riwayat_ids) ? response.removed_riwayat_ids : [riwayatId];

                    removedIds.forEach(function (removedId) {
                        $('#slimming_tindakan_list').find('[data-riwayat-id="' + removedId + '"]').remove();
                    });

                    ensureSlimmingTindakanEmptyState();
                    showSlimmingSuccessSwal(response && response.message ? response.message : 'Riwayat tindakan berhasil dibatalkan.');
                    setActiveSection('tindakan');
                    reloadToTindakan();
                }).fail(function (xhr) {
                    let errorMessage = 'Gagal membatalkan riwayat tindakan.';

                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    showSlimmingErrorSwal(errorMessage);
                    $button.prop('disabled', false).text(originalLabel);
                });
            };

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan tindakan?',
                    text: confirmText,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, batalkan',
                    cancelButtonText: 'Tidak'
                }).then(function (result) {
                    // Swal v9 (ERM layout) sets result.value; v10+ sets isConfirmed
                    if (result && (result.isConfirmed || result.value)) {
                        performCancel();
                    }
                });
                return;
            }

            if (window.confirm('Batalkan ' + tindakanName + '? ' + confirmText)) {
                performCancel();
            }
        });

        // Quota numbers and session numbers change with every add / cancel: reload the Tindakan section
        // Quota and session numbers change with every add / cancel: reload just the list
        function reloadToTindakan() {
            $.get(@json(route('erm.slimming.riwayat-tindakan', $visitation->id))).done(function (html) {
                $('#slimming_tindakan_list').html(html);
            });
        }

        function confirmAction(title, text, onConfirm) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: 'warning',
                    title: title,
                    text: text,
                    showCancelButton: true,
                    confirmButtonText: 'Ya',
                    cancelButtonText: 'Tidak'
                }).then(function (result) {
                    // Swal v9 (ERM layout) sets result.value; v10+ sets isConfirmed
                    if (result && (result.isConfirmed || result.value)) {
                        onConfirm();
                    }
                });
                return;
            }
            if (window.confirm(title + ' ' + text)) {
                onConfirm();
            }
        }

        $('#slimmingTable').on('click', '.js-delete-slimming', function () {
            const id = $(this).data('id');
            confirmAction('Hapus data slimming?', 'Data pengukuran ini akan dihapus permanen.', function () {
                $.ajax({
                    url: @json(route('erm.slimming.destroy', '__ID__')).replace('__ID__', encodeURIComponent(id)),
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' }
                }).done(function (response) {
                    activeSlimmingIndex = null;
                    slimmingTable.ajax.reload(null, false);
                    showSlimmingSuccessSwal(response && response.message ? response.message : 'Data slimming dihapus.');
                }).fail(function (xhr) {
                    showSlimmingErrorSwal(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Gagal menghapus data slimming.');
                });
            });
        });

        // Input Data opens on this visit's measurement when there is one (saving updates it)
        const slimmingFormFields = $('#slimmingInputModal form').find('input[name]').not('[name="_token"], [name="visitation_id"]');

        // Admin testing aid: plausible Karada values. With an earlier measurement it continues from it
        // (a little lighter), so progress, charts and projection have something to show.
        $('#slimmingDummyButton').on('click', function () {
            const rand = function (min, max, decimals) {
                const factor = Math.pow(10, decimals === undefined ? 1 : decimals);
                return Math.round((min + Math.random() * (max - min)) * factor) / factor;
            };
            const previous = recordsCache.find(function (record) { return !isCurrentVisit(record); }) || null;
            const prev = function (key, fallback) {
                const value = previous ? SlimmingCalc.num(previous[key]) : null;
                return value !== null ? value : fallback;
            };
            const male = SlimmingCalc.isMale(pasienGender);
            const usia = pasienUsia !== null ? pasienUsia : Math.round(rand(22, 45, 0));
            const tb = prev('tb', male ? rand(162, 180) : rand(150, 168));
            const weight = Math.round((prev('base_weight', rand(75, 105)) - (previous ? rand(0.8, 2.5) : 0)) * 10) / 10;
            const bmi = Math.round(weight / Math.pow(tb / 100, 2) * 100) / 100;
            const fat = Math.round((prev('base_fat', male ? rand(26, 34) : rand(36, 44)) - (previous ? rand(0.3, 1) : 0)) * 10) / 10;
            const subcut = Math.round((fat - rand(0.5, 1.5)) * 10) / 10;
            const shrink = function (key, fallback, step) {
                return Math.round((prev(key, fallback) - (previous ? rand(step / 2, step) : 0)) * 10) / 10;
            };
            const lengan = shrink('lingkar_lengan_kanan', rand(32, 40), 0.6);
            const paha = shrink('lingkar_paha_kanan', rand(55, 65), 0.8);
            const values = {
                usia: usia,
                tb: tb,
                bb: Math.round((weight + 0.2) * 10) / 10,
                base_weight: weight,
                base_fat: fat,
                base_visceral_fat: shrink('base_visceral_fat', rand(9, 16), 0.5),
                base_kcal: Math.round(SlimmingCalc.harrisBenedict(pasienGender, weight, tb, usia) + rand(-20, 20, 0)),
                base_bmi: bmi,
                base_body_age: Math.round(usia + rand(8, 25, 0)),
                lingkar_perut: shrink('lingkar_perut', rand(95, 115), 1.5),
                lingkar_lengan_kanan: lengan,
                lingkar_lengan_kiri: Math.round((lengan - rand(0, 0.5)) * 10) / 10,
                lingkar_paha_kanan: paha,
                lingkar_paha_kiri: Math.round((paha - rand(0, 0.8)) * 10) / 10,
                subcutaneous_whole_body: subcut,
                subcutaneous_trunk: Math.round((subcut - rand(2, 5)) * 10) / 10,
                subcutaneous_arms: Math.round((subcut + rand(8, 14)) * 10) / 10,
                subcutaneous_legs: Math.round((subcut + rand(10, 16)) * 10) / 10,
                skeletal_whole_body: male ? rand(28, 33) : rand(21, 25),
                skeletal_trunk: male ? rand(20, 26) : rand(14, 18),
                skeletal_arms: male ? rand(30, 36) : rand(14, 20),
                skeletal_legs: male ? rand(40, 48) : rand(32, 38)
            };

            slimmingFormFields.each(function () {
                if (Object.prototype.hasOwnProperty.call(values, this.name)) {
                    $(this).val(values[this.name]);
                }
            });
            $('#slimmingInputModeNote').text('Data dummy terisi' + (previous ? ' (lanjutan dari pengukuran sebelumnya)' : '') + '. Target BB dibiarkan kosong.');
        });
        let keepOldInput = @json($errors->any());

        $('#slimmingInputModal').on('show.bs.modal', function () {
            if (keepOldInput) {
                keepOldInput = false;
                return;
            }
            const current = recordsCache.find(function (record) { return isCurrentVisit(record); });
            slimmingFormFields.each(function () {
                const name = this.name;
                if (current) {
                    const value = current[name];
                    $(this).val(value === null || value === undefined ? '' : value);
                } else {
                    $(this).val(name === 'usia' && pasienUsia !== null ? pasienUsia : '');
                }
            });
            $('#slimmingInputModalLabel').text(current ? 'Edit Data Slimming (kunjungan ini)' : 'Input Data Slimming');
            $('#slimmingInputModeNote').text(current ? 'Kunjungan ini sudah punya data: menyimpan akan memperbarui data tersebut.' : '');
        });

        $(document).on('submit', '.js-slimming-pemakaian-form', function (event) {
            event.preventDefault();
            const $form = $(this);
            const $button = $form.find('button[type="submit"]');
            $button.prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    rf_used: $form.find('[name="rf_used"]').val() || 0,
                    inject_used: $form.find('[name="inject_used"]').val() || 0
                },
                dataType: 'json',
                headers: { 'Accept': 'application/json' }
            }).done(function (response) {
                const quota = response.quota || {};
                (response.package_riwayat_ids || []).forEach(function (id) {
                    const $item = $('#slimming_tindakan_list').find('[data-riwayat-id="' + id + '"]');
                    if (quota.rf_total !== null && quota.rf_total !== undefined) {
                        $item.find('.js-quota-rf').text(quota.rf_used + '/' + quota.rf_total);
                        $item.find('.js-quota-rf-sisa').text(Math.max(quota.rf_total - quota.rf_used, 0));
                    }
                    if (quota.inject_total !== null && quota.inject_total !== undefined) {
                        $item.find('.js-quota-inject').text(quota.inject_used + '/' + quota.inject_total);
                        $item.find('.js-quota-inject-sisa').text(Math.max(quota.inject_total - quota.inject_used, 0));
                    }
                });
                showSlimmingSuccessSwal(response.message || 'Pemakaian tersimpan.');
            }).fail(function (xhr) {
                let message = 'Gagal menyimpan pemakaian.';
                if (xhr.responseJSON) {
                    message = xhr.responseJSON.message || message;
                    if (xhr.responseJSON.errors) {
                        const first = Object.values(xhr.responseJSON.errors)[0];
                        if (Array.isArray(first) && first[0]) { message = first[0]; }
                    }
                }
                showSlimmingErrorSwal(message);
            }).always(function () {
                $button.prop('disabled', false);
            });
        });

        function updateViewingBar(records, activeIndex) {
            const hasRecords = Array.isArray(records) && records.length > 0;
            $('#slimmingEmptyCta').toggle(!hasRecords);
            if (!hasRecords || activeIndex === null || !records[activeIndex]) {
                $('#slimmingViewingBar').hide();
                return;
            }
            const record = records[activeIndex];
            const current = isCurrentVisit(record);
            const hasCurrent = records.some(function (item) { return isCurrentVisit(item); });
            $('#slimmingViewingDate').text(formatVisitDate(record.visitation_date));
            $('#slimmingViewingBadge').text(current ? 'Kunjungan ini' : 'Kunjungan sebelumnya');
            $('#slimmingViewingBar').toggleClass('is-old', !current).show();
            $('#slimmingViewingBack').toggle(!current && hasCurrent);
        }

        $('#slimmingViewingBack').on('click', function () {
            const index = recordsCache.findIndex(function (record) { return isCurrentVisit(record); });
            if (index >= 0) {
                updateSummary(recordsCache, index);
                slimmingTable.rows().invalidate().draw(false);
            }
        });

        // Cetak in the page's preview modal (public/js/erm-pdf-preview.js); new tab when it is missing
        // Rapor program slimming: every measurement of the patient, in the preview modal
        $('#slimmingRapor').on('click', function () {
            const url = $(this).data('url');
            if (window.ErmPdfPreview && typeof window.ErmPdfPreview.openHtml === 'function') {
                window.ErmPdfPreview.openHtml(url + '?embed=1', 'Rapor Program Slimming');
                return;
            }
            window.open(url, '_blank');
        });

        $('#slimmingTable').on('click', '.js-print-slimming', function () {
            const url = $(this).data('url');
            if (window.ErmPdfPreview && typeof window.ErmPdfPreview.openHtml === 'function') {
                window.ErmPdfPreview.openHtml(url + (url.indexOf('?') === -1 ? '?' : '&') + 'embed=1', 'Cetak BIA & Meal Plan');
                return;
            }
            window.open(url, '_blank');
        });

        // Summary to the patient's WhatsApp, opened by the staff (wa.me share link, no bot)
        $('#slimmingShareWa').on('click', function () {
            const record = activeSlimmingIndex !== null ? recordsCache[activeSlimmingIndex] : null;
            if (!record) {
                showSlimmingErrorSwal('Belum ada data slimming untuk dikirim.');
                return;
            }
            const first = recordsCache[recordsCache.length - 1];
            const weight = SlimmingCalc.recordWeight(record);
            const firstWeight = SlimmingCalc.recordWeight(first);
            const target = activeTarget(recordsCache, record);
            const targetWeight = target.bb !== null ? target.bb : idealWeight(SlimmingCalc.num(record.tb));
            const kcal = SlimmingCalc.effectiveKcal(record, pasienGender);
            const diet = SlimmingCalc.dietKcal(kcal.value);
            const lines = [
                'Halo ' + @json(optional($visitation->pasien)->nama) + ', berikut hasil pemeriksaan slimming ' + formatVisitDate(record.visitation_date) + ':',
                '- Berat badan: ' + (weight !== null ? formatDecimal(weight) + ' kg' : '-'),
            ];
            if (record !== first && weight !== null && firstWeight !== null) {
                const change = weight - firstWeight;
                lines.push('- Sejak awal program (' + formatVisitDate(first.visitation_date) + '): ' + (change <= 0 ? 'turun ' : 'naik ') + formatDecimal(Math.abs(change)) + ' kg');
            }
            if (SlimmingCalc.num(record.base_bmi) !== null) {
                lines.push('- BMI: ' + formatDecimal(record.base_bmi) + ' (' + bmiInterpretation(SlimmingCalc.num(record.base_bmi)) + ')');
            }
            if (SlimmingCalc.num(record.base_fat) !== null) {
                lines.push('- Body fat: ' + formatDecimal(record.base_fat) + '%');
            }
            if (targetWeight !== null) {
                lines.push('- Target berat badan: ' + formatDecimal(targetWeight) + ' kg');
            }
            if (diet !== null) {
                lines.push('- Saran kalori harian: ' + formatMealPlanNumber(diet) + ' kkal');
            }
            lines.push('', 'Semangat terus menjalankan programnya!');
            window.open('https://wa.me/' + @json($pasienPhone) + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
        });

        // Enter moves to the next field of the input form (the last one submits)
        $('#slimmingInputModal').on('keydown', 'input:not([type="hidden"])', function (event) {
            if (event.key !== 'Enter') {
                return;
            }
            const inputs = $('#slimmingInputModal').find('input:not([type="hidden"]):visible:not([disabled])');
            const index = inputs.index(this);
            if (index >= 0 && index < inputs.length - 1) {
                event.preventDefault();
                inputs.eq(index + 1).trigger('focus').trigger('select');
            }
        });

        // ---- Edukasi slides ----
        (function () {
            const slides = @json($edukasiSlides);
            const viewer = document.getElementById('edukasiViewer');
            if (!viewer || !slides.length) {
                return;
            }
            let current = 0;
            const $img = $('#edukasiSlide');

            function show(index) {
                current = Math.max(0, Math.min(slides.length - 1, index));
                $img.attr({ src: slides[current], alt: 'Slide edukasi ' + (current + 1) });
                $('#edukasiIndex').text(current + 1);
                $('#edukasiPrev').prop('disabled', current === 0);
                $('#edukasiNext').prop('disabled', current === slides.length - 1);
                const $thumb = $('#edukasiThumbs .edukasi-thumb').removeClass('is-active').eq(current).addClass('is-active');
                if ($thumb.length) {
                    $thumb[0].scrollIntoView({ block: 'nearest', inline: 'center' });
                }
                // Next slide ready before it is asked for
                if (slides[current + 1]) {
                    (new Image()).src = slides[current + 1];
                }
            }

            function toggleFullscreen() {
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else if (viewer.requestFullscreen) {
                    viewer.requestFullscreen();
                }
            }

            $('#edukasiPrev').on('click', function () { show(current - 1); });
            $('#edukasiNext').on('click', function () { show(current + 1); });
            $('#edukasiThumbs').on('click', '.edukasi-thumb', function () { show(Number($(this).data('index'))); });
            $('#edukasiFullscreen, #edukasiExit').on('click', toggleFullscreen);
            $('#edukasiSlide').on('dblclick', toggleFullscreen);

            // Keyboard: only while the Edukasi tab is open and no field has focus
            $(document).on('keydown', function (event) {
                if (!$('[data-section-panel="edukasi"]').hasClass('is-active') || $(event.target).is('input, textarea, select') || $('.modal.show').length) {
                    return;
                }
                if (event.key === 'ArrowRight' || event.key === 'PageDown' || event.key === ' ') {
                    event.preventDefault();
                    show(current + 1);
                } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
                    event.preventDefault();
                    show(current - 1);
                } else if (event.key === 'Home') {
                    show(0);
                } else if (event.key === 'End') {
                    show(slides.length - 1);
                } else if (event.key === 'f' || event.key === 'F') {
                    toggleFullscreen();
                }
            });

            // Swipe on touch screens
            let touchX = null;
            viewer.addEventListener('touchstart', function (event) { touchX = event.touches[0].clientX; }, { passive: true });
            viewer.addEventListener('touchend', function (event) {
                if (touchX === null) {
                    return;
                }
                const dx = event.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 40) {
                    show(current + (dx < 0 ? 1 : -1));
                }
                touchX = null;
            });

            show(0);
        })();

        setActiveSection(initialSection);

        @if(session('success'))
            showSlimmingSuccessSwal(@json(session('success')));
        @endif

        @if($errors->any())
            $('#slimmingInputModal').modal('show');
        @endif

        $('#tb, #bb, #base_weight').on('input', function () {
            const heightCm = parseFloat($('#tb').val());
            const baseWeightInput = parseFloat($('#base_weight').val());
            const bodyWeightInput = parseFloat($('#bb').val());
            const usedWeight = !Number.isNaN(baseWeightInput) ? baseWeightInput : bodyWeightInput;

            if (Number.isNaN(heightCm) || Number.isNaN(usedWeight) || heightCm <= 0 || usedWeight <= 0) {
                return;
            }

            const heightMeters = heightCm / 100;
            if (heightMeters <= 0) {
                return;
            }

            $('#base_bmi').val((usedWeight / (heightMeters * heightMeters)).toFixed(2));
        });
    });
</script>
@endsection
