@extends('layouts.finance.app')
@section('title', 'Finance | Billing')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')

@include('finance.partials.modal-billing-edititem')

@include('finance.billing.partials.create-styles')

@php
    $isEventBilling = $isEventBilling ?? false;
    $hasVisitation = !empty($visitation);
    $currentVisitationId = $visitation->id ?? null;
    $eventStartUrl = $eventStartUrl ?? null;
    $eventResetUrl = $eventResetUrl ?? null;
    // Event billing is open to every user, so it goes through the event-only endpoints under /events
    // (they accept event visits only); regular billing keeps the role-restricted finance endpoints.
    $billingUrls = $isEventBilling
        ? [
            'data' => $currentVisitationId ? route('events.billing.data', $currentVisitationId) : null,
            'save' => route('events.billing.save'),
            'kodePromo' => route('events.billing.kode-promo'),
            'createInvoice' => route('events.billing.create-invoice'),
            'receivePayment' => route('events.billing.receive-payment'),
            'printNotaBase' => url('/events/billing/invoice'),
            'gudangData' => route('events.billing.gudang-data'),
            'pasienSelect2' => route('events.billing.pasien-select2'),
            'batchDetails' => route('events.billing.batch-details'),
            'riwayatTindakanObats' => route('events.billing.riwayat-tindakan-obats'),
            'tindakanObats' => route('events.billing.tindakan-obats'),
            'labObats' => route('events.billing.lab-obats'),
            'stockInfoModal' => route('events.billing.stock-info-modal'),
            'back' => route('events.index'),
        ]
        : [
            'data' => $currentVisitationId ? route('finance.billing.create', $currentVisitationId) : null,
            'save' => route('finance.billing.save'),
            'kodePromo' => route('finance.billing.kode-promo'),
            'createInvoice' => route('finance.billing.createInvoice'),
            'receivePayment' => route('finance.billing.receivePayment'),
            'cekLayanan' => $currentVisitationId ? route('finance.billing.cekLayanan', $currentVisitationId) : null,
            'printNotaBase' => url('/finance/invoice'),
            'gudangData' => route('finance.billing.gudang-data'),
            'pasienSelect2' => route('erm.pasiens.select2'),
            'batchDetails' => route('erm.stok-gudang.batch-details'),
            'riwayatTindakanObats' => route('finance.billing.riwayat-tindakan-obats'),
            'tindakanObats' => route('finance.billing.tindakan-obats'),
            'labObats' => route('finance.billing.lab-obats'),
            'stockInfoModal' => route('finance.billing.stock-info-modal'),
            'back' => route('finance.billing.index'),
        ];
@endphp

<div class="container-fluid">
    <div id="pageLoadingOverlay" class="page-loading-overlay" aria-live="polite" aria-busy="true">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status" aria-label="Memuat">
                <span class="sr-only">Memuat...</span>
            </div>
            <div class="mt-2 text-muted">Memuat data...</div>
        </div>
    </div>
    @if(request()->boolean('embed'))
    <script>
        // this page's own loading overlay is now visible: let the billing index modal hide its spinner
        try { window.parent.postMessage({ type: 'billing-embed:ready' }, window.location.origin); } catch (err) {}
    </script>
    @endif
    <!-- Prefill billing fields with old invoice data if available -->
    @php
        $latestPiutang = $invoice?->piutangs?->sortByDesc('id')->first();
    @endphp
    <script>
        window.billingPage = {
            isEventBilling: @json($isEventBilling),
            hasVisitation: @json($hasVisitation),
            visitationId: @json($currentVisitationId),
            billingDataUrl: @json($billingUrls['data']),
            // promo code entered for this visit (null: none)
            voucher: @json($promoVoucher ?? null),
            eventId: @json($event->id ?? null),
            eventKode: @json($event->kode_event ?? null),
            eventNama: @json($event->nama_event ?? null),
            eventStartUrl: @json($eventStartUrl),
            eventResetUrl: @json($eventResetUrl),
            eventItemSearchUrl: @json($eventItemSearchUrl ?? null),
            // invoice_item_id => qty returned (approved retur); returned rows stay in Rincian Billing with a marker
            returnedQtyByInvoiceItem: @json((object) ($returnedQtyByInvoiceItem ?? [])),
            // Same roles as the update-batch-exp route: lets the Stok Tersedia modal fix a wrong batch ED in place
            canKoreksiEd: {{ \Illuminate\Support\Js::from(auth()->check() && auth()->user()->hasAnyRole(['Admin', 'Farmasi', 'Beautician', 'Lab'])) }},
            updateBatchExpUrl: @json(route('erm.stok-gudang.update-batch-exp'))
        };

        window.eventPromoDetails = @json($eventPromoDetails ?? []);

        window.oldInvoice = {
            id: @json($invoice?->id ?? null),
            invoice_number: @json($invoice?->invoice_number ?? null),
            total_amount: @json($invoice?->total_amount ?? null),
            global_discount: @json($invoice?->discount_value ?? ''),
            global_discount_type: @json($invoice?->discount_type ?? ''),
            tax_percentage: @json($invoice?->tax_percentage ?? ''),
            transaction_type: @json($invoice?->transaction_type ?? 'Patient'),
            admin_fee: @json($invoice?->items?->first(function($item) { return stripos($item->name ?? '', 'Biaya Administrasi') !== false; })?->unit_price ?? ''),
            shipping_fee: @json($invoice?->items?->where('name', 'Biaya Ongkir')->first()?->unit_price ?? ''),
            amount_paid: @json($invoice?->amount_paid ?? ''),
            retur_amount: @json($invoice?->retur_amount ?? 0),
            payment_method: @json($invoice?->payment_method ?? ''),
            piutang_payment_status: @json($latestPiutang?->payment_status ?? null),
            piutang_id: @json($latestPiutang?->id ?? null),
            piutang_amount: @json($latestPiutang?->amount ?? null),
            piutang_paid_amount: @json($latestPiutang?->paid_amount ?? null),
            change_amount: @json($invoice?->change_amount ?? '')
        };

        window.visitationMetodeBayarName = @json($visitation?->metodeBayar?->nama ?? null);

        // True when there is an existing invoice but billing was changed afterwards (server-side detection).
        window.invoiceNeedsUpdate = @json($invoiceNeedsUpdate ?? false);
        
        // Global variables for gudang data
        window.gudangData = {
            gudangs: [],
            mappings: {},
            loaded: false
        };
        
        // Gudang data rendered with the page (saves a request before the billing rows can load)
        window.__preloadedGudangData = @json($gudangData ?? null);

        // Load gudang data on page load
        function loadGudangData() {
            var pre = window.__preloadedGudangData;
            if (pre) {
                window.gudangData.gudangs = pre.gudangs || [];
                window.gudangData.mappings = pre.mappings || {};
                window.gudangData.eventMappings = pre.event_mappings || {};
                window.gudangData.spesialisasiMappings = pre.spesialisasi_mappings || {};
                window.gudangData.eventSpesialisasiMappings = pre.event_spesialisasi_mappings || {};
                window.gudangData.loaded = true;
                return $.Deferred().resolve(pre).promise();
            }
            return $.ajax({
                url: '{{ $billingUrls['gudangData'] }}',
                type: 'GET',
                data: {
                    visitation_id: window.billingPage && window.billingPage.visitationId ? window.billingPage.visitationId : null
                },
                success: function(response) {
                    window.gudangData.gudangs = response.gudangs || [];
                    window.gudangData.mappings = response.mappings || {};
                    window.gudangData.eventMappings = response.event_mappings || {};
                    window.gudangData.spesialisasiMappings = response.spesialisasi_mappings || {};
                    window.gudangData.eventSpesialisasiMappings = response.event_spesialisasi_mappings || {};
                    window.gudangData.loaded = true;
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load gudang data:', error);
                }
            });
        }

            function setInvoiceHeaderUi(invoiceNumber, invoiceId, amountPaid, totalAmount, paymentMethod, piutangPaymentStatus) {
                try {
                    if (invoiceNumber) {
                        $('.invoice-number').text(String(invoiceNumber));
                    }

                    const $badge = $('#invoiceStatusBadge');
                    if (!$badge.length) return;

                    // If all billings are trashed, status should stay "Terhapus".
                    if (window.allBillingsTrashed) {
                        $badge
                            .show()
                            .text('Terhapus')
                            .css({
                                color: '#fff',
                                background: '#6c757d',
                                padding: '2px 8px',
                                borderRadius: '8px',
                                fontSize: '13px'
                            });
                        return;
                    }

                    let text = 'Belum Transaksi';
                    let bg = '#dc3545';

                    const pm = (paymentMethod || '').toString().trim().toLowerCase();
                    // what is owed after approved returs (they stay in the total as sold)
                    const billAfterRetur = Math.max(0, Number(totalAmount || 0) - Number((window.oldInvoice && window.oldInvoice.retur_amount) || 0));
                    const paid = Number(totalAmount || 0) > 0
                        ? Math.ceil(Number(amountPaid || 0)) >= Math.ceil(billAfterRetur)
                        // zero total (e.g. 100% discount): paid once the payment was processed
                        : pm !== '';
                    const partial = Number(amountPaid || 0) > 0 && Number(totalAmount || 0) > 0 && Number(amountPaid || 0) < billAfterRetur;

                    // Rp 0 on an insurance visit: nothing to claim, so it does not wait for a piutang settlement
                    const isFreeInsurance = pm.startsWith('asuransi_') && Number(totalAmount || 0) <= 0;

                    if (pm === 'piutang' || (pm.startsWith('asuransi_') && !isFreeInsurance)) {
                        const ps = (piutangPaymentStatus || '').toString().trim().toLowerCase();
                        if (ps === 'paid') {
                            text = 'Lunas';
                            bg = '#28a745';
                        } else if (ps === 'partial') {
                            text = 'Belum Lunas';
                            bg = '#ffc107';
                        } else {
                            if (pm === 'piutang') {
                                text = 'Piutang';
                                bg = '#17a2b8';
                            } else {
                                text = 'Belum Lunas';
                                bg = '#ffc107';
                            }
                        }
                    } else {
                        if (paid) {
                            text = 'Lunas';
                            bg = '#28a745';
                        } else if (partial) {
                            text = 'Belum Lunas';
                            bg = '#ffc107';
                        } else {
                            // invoice not paid yet (or no invoice): keep Belum Transaksi
                            text = 'Belum Transaksi';
                            bg = '#dc3545';
                        }
                    }

                    $badge
                        .show()
                        .text(text)
                        .css({
                            color: '#fff',
                            background: bg,
                            padding: '2px 8px',
                            borderRadius: '8px',
                            fontSize: '13px'
                        });
                } catch (e) {
                    // ignore
                }
            }

        // Simple page-ready gate to avoid UI flashing before data is ready
        window.__pageReadyGate = {
            gudangDone: false,
            tableDone: @json(!$hasVisitation),
            hideOverlayIfReady: function() {
                try {
                    if (!this.gudangDone || !this.tableDone) return;
                    var $ov = $('#pageLoadingOverlay');
                    if (!$ov.length) return;
                    $ov.addClass('is-hidden');
                    setTimeout(function() {
                        try { $ov.remove(); } catch (e) {}
                    }, 220);
                } catch (e) {
                    // ignore
                }
            }
        };
    </script>
    

        @if($isEventBilling)
        <div class="row mb-2">
            <div class="col-12">
                <div class="card shadow-sm mt-2">
                    <div class="card-body py-3">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center event-billing-header-row">
                            <div class="event-billing-header-main">
                                <div class="text-muted small mb-1">Event Billing</div>
                                <h5 class="mb-1">{{ $event->nama_event ?? '-' }}</h5>
                            </div>
                            <div class="event-billing-header-action text-center mt-3 mt-md-0">
                                @if($eventResetUrl)
                                    <a href="{{ $eventResetUrl }}" class="btn event-header-reset-btn">
                                        <i class="fas fa-user-plus mr-1"></i> Pasien Event Baru
                                    </a>
                                @endif
                            </div>
                            <div class="text-md-right mt-2 mt-md-0 event-billing-header-date">
                                <div class="text-muted small mb-1">Tanggal Event</div>
                                <div class="font-weight-bold">
                                    @if(!empty($event->tanggal_mulai) && !empty($event->tanggal_selesai))
                                        {{ \Carbon\Carbon::parse($event->tanggal_mulai)->locale('id')->translatedFormat('j F Y H:i') }} - {{ \Carbon\Carbon::parse($event->tanggal_selesai)->locale('id')->translatedFormat('j F Y H:i') }}
                                    @elseif(!empty($event->tanggal_mulai))
                                        {{ \Carbon\Carbon::parse($event->tanggal_mulai)->locale('id')->translatedFormat('j F Y H:i') }}
                                    @elseif(!empty($event->tanggal_selesai))
                                        {{ \Carbon\Carbon::parse($event->tanggal_selesai)->locale('id')->translatedFormat('j F Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

    @php
        // Inside the billing index modal (?embed=1) the patient info card is not shown (the modal title
        // already names the patient). The event "new / existing patient" form is always shown.
        $showPatientCard = !request()->boolean('embed') || ($isEventBilling && !$hasVisitation);
    @endphp
    <div class="row mb-2">
        @if($showPatientCard)
        <div class="col-md-8">
            <div class="card shadow-sm mt-2 data-pasien">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-circle mr-2"></i>Data Pasien
                    </h5>
                    @if($isEventBilling)
                        <div class="d-flex align-items-center">
                            <span class="badge badge-info">Event Billing</span>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @if($isEventBilling && !$hasVisitation)
                    <div class="row">
                        <div class="col-12">
                            <ul class="nav nav-tabs event-patient-tabs mb-3" id="eventPatientTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link active" id="event-patient-new-tab" data-toggle="tab" href="#event-patient-new-pane" role="tab" aria-controls="event-patient-new-pane" aria-selected="true">Pasien Baru</a>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link" id="event-patient-existing-tab" data-toggle="tab" href="#event-patient-existing-pane" role="tab" aria-controls="event-patient-existing-pane" aria-selected="false">Pasien Lama</a>
                                </li>
                            </ul>
                            <input type="hidden" id="event_patient_mode" value="new">
                            <div class="tab-content" id="eventPatientTabsContent">
                                <div class="tab-pane fade show active" id="event-patient-new-pane" role="tabpanel" aria-labelledby="event-patient-new-tab">
                            <div class="form-row align-items-end event-patient-row">
                                <div class="form-group col-md-4 event-patient-field">
                                    <label for="event_pasien_nama"><strong>Nama Pasien</strong></label>
                                    <input type="text" id="event_pasien_nama" class="form-control" placeholder="Masukkan nama pasien">
                                </div>
                                <div class="form-group col-md-3 event-patient-field">
                                    <label><strong>Jenis Kelamin</strong></label>
                                    <input type="hidden" id="event_pasien_gender" value="">
                                    <div class="btn-group event-gender-group" role="group" aria-label="Pilih jenis kelamin pasien event">
                                        <button type="button" class="btn btn-outline-primary event-gender-btn" data-value="Laki-laki" title="Laki-laki" aria-label="Laki-laki">
                                            <i class="fas fa-mars" aria-hidden="true"></i>
                                            <span class="sr-only">Laki-laki</span>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger event-gender-btn" data-value="Perempuan" title="Perempuan" aria-label="Perempuan">
                                            <i class="fas fa-venus" aria-hidden="true"></i>
                                            <span class="sr-only">Perempuan</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group col-md-3 event-patient-field">
                                    <label for="event_pasien_no_hp"><strong>No HP</strong></label>
                                    <input type="text" id="event_pasien_no_hp" class="form-control" placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="form-group col-md-2 event-patient-field event-patient-action">
                                    <label class="event-patient-action-label" aria-hidden="true">&nbsp;</label>
                                    <button id="createEventBillingBtn" type="button" class="btn btn-primary event-create-billing-btn">
                                        <i class="fas fa-user-plus mr-1"></i> Create Billing
                                    </button>
                                </div>
                            </div>
                                </div>
                                <div class="tab-pane fade" id="event-patient-existing-pane" role="tabpanel" aria-labelledby="event-patient-existing-tab">
                                    <div class="form-row align-items-end event-patient-row">
                                        <div class="form-group col-md-10 event-patient-field">
                                            <label for="event_existing_pasien_id"><strong>Pilih Pasien Lama</strong></label>
                                            <select id="event_existing_pasien_id" class="form-control"></select>
                                        </div>
                                        <div class="form-group col-md-2 event-patient-field event-patient-action">
                                            <label class="event-patient-action-label" aria-hidden="true">&nbsp;</label>
                                            <button id="createExistingEventBillingBtn" type="button" class="btn btn-primary event-create-billing-btn">
                                                <i class="fas fa-user-plus mr-1"></i> Create Billing
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="label"><strong>Nama</strong></td>
                                    <td>:
                                        <span class="patient-label">
                                            @if(isset($visitation->pasien->gender) && strtolower($visitation->pasien->gender) === 'laki-laki')
                                                <span class="gender-badge gender-male" title="Laki-laki" aria-label="Laki-laki"><i class="fas fa-mars" aria-hidden="true"></i><span class="sr-only">Laki-laki</span></span>
                                            @elseif(isset($visitation->pasien->gender) && strtolower($visitation->pasien->gender) === 'perempuan')
                                                <span class="gender-badge gender-female" title="Perempuan" aria-label="Perempuan"><i class="fas fa-venus" aria-hidden="true"></i><span class="sr-only">Perempuan</span></span>
                                            @endif
                                            <span class="patient-name">{{ strtoupper($visitation->pasien->nama) }}</span>
                                            <span class="patient-id">/ {{ $visitation->pasien->id }}</span>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label"><strong>Tanggal Lahir</strong></td>
                                    <td>:
                                        <span class="patient-meta">
                                            @if(!empty($visitation->pasien->tanggal_lahir))
                                                {{ \Carbon\Carbon::parse($visitation->pasien->tanggal_lahir)->locale('id')->translatedFormat('j F Y') }}
                                                <span class="patient-age">({{ \Carbon\Carbon::parse($visitation->pasien->tanggal_lahir)->age }} th)</span>
                                            @else
                                                -
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label"><strong>Alamat</strong></td>
                                    <td>: <span class="patient-meta">{{ $visitation->pasien->alamat }}</span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="label"><strong>Tanggal Kunjungan</strong></td>
                                    <td>:
                                        @if(!empty($visitation->tanggal_visitation))
                                            {{ \Carbon\Carbon::parse($visitation->tanggal_visitation)->locale('id')->translatedFormat('j F Y') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label"><strong>Dokter</strong></td>
                                    <td>:
                                        @if($visitation && $visitation->dokter)
                                            @php
                                                $specName = $visitation->listSpesialisasiNama();
                                                $specColors = ['badge-primary','badge-info','badge-success','badge-warning','badge-danger','badge-dark','badge-secondary'];
                                                $specBadgeClass = 'badge-secondary';
                                                if(!empty($specName)) {
                                                    $specBadgeClass = $specColors[abs(crc32($specName)) % count($specColors)];
                                                }
                                            @endphp
                                            {{ optional($visitation->dokter->user)->name ?? $visitation->dokter->nama ?? $visitation->dokter->name ?? '-' }}
                                            @if(!empty($specName))
                                                <span class="badge {{ $specBadgeClass }} ml-2">{{ $specName }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label"><strong>Klinik</strong></td>
                                    <td>: {{ optional($visitation->klinik)->nama ?? optional($visitation->klinik)->name ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
        {{-- without the patient card, promos and "Tambah Biaya Lain-lain" share one row (compact layout) --}}
        <div class="{{ $showPatientCard ? 'col-md-4' : 'col-md-5 col-lg-4 mb-2' }}">
            <div class="card shadow-sm mt-2 {{ $showPatientCard ? '' : 'h-100 mb-0' }}">
                <div class="card-header d-flex align-items-center">
                    <h5 class="card-title mb-0"><i class="fas fa-tags mr-2"></i>{{ $isEventBilling ? 'Promo Event' : 'Promo Aktif' }}</h5>
                </div>
                <div class="card-body">
                    @php
                        $today = \Carbon\Carbon::today()->format('Y-m-d');
                        $activePromosQuery = \App\Models\Marketing\Promo::query()
                            ->where(function($q) use ($today){
                                $q->whereNotNull('start_date')->whereNotNull('end_date')
                                    ->where('start_date','<=',$today)
                                    ->where('end_date','>=',$today);
                            })->orWhere(function($q) use ($today){
                                $q->whereNotNull('start_date')->whereNull('end_date')
                                    ->where('start_date','<=',$today);
                            })->orWhere(function($q) use ($today){
                                $q->whereNull('start_date')->whereNotNull('end_date')
                                    ->where('end_date','>=',$today);
                            });
                        if (!$isEventBilling) {
                            $activePromosQuery->whereDoesntHave('events', function($q) {
                                $q->where('status', 'aktif');
                            });
                        }
                        $activePromos = $activePromosQuery->orderBy('start_date','desc')->take(5)->get();
                        $displayPromos = $activePromos;
                        if ($isEventBilling && !empty($event)) {
                            $displayPromos = $event->promos
                                ->filter(function ($promo) use ($today) {
                                    $startDate = $promo->start_date ? \Carbon\Carbon::parse($promo->start_date)->format('Y-m-d') : null;
                                    $endDate = $promo->end_date ? \Carbon\Carbon::parse($promo->end_date)->format('Y-m-d') : null;

                                    if ($startDate && $endDate) {
                                        return $startDate <= $today && $endDate >= $today;
                                    }
                                    if ($startDate && !$endDate) {
                                        return $startDate <= $today;
                                    }
                                    if (!$startDate && $endDate) {
                                        return $endDate >= $today;
                                    }

                                    return false;
                                })
                                ->take(5)
                                ->values();
                        }
                    @endphp
                    @if($displayPromos->isEmpty())
                        <p class="mb-0 text-muted">{{ $isEventBilling ? 'Belum ada promo aktif yang terhubung ke event ini.' : 'Tidak ada promo aktif' }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless mb-0">
                                <tbody>
                                @foreach($displayPromos as $p)
                                    <tr>
                                        <td>
                                            @php
                                                $promoDetailExists = $isEventBilling && !empty(($eventPromoDetails ?? [])[(string) $p->id]['items'] ?? []);
                                            @endphp
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="pr-3">
                                                    @if($promoDetailExists)
                                                        <button type="button" class="btn btn-link p-0 text-left align-baseline event-promo-detail-trigger" data-promo-id="{{ $p->id }}">
                                                            <strong>{{ $p->name }}</strong>
                                                        </button>
                                                    @else
                                                        <strong>{{ $p->name }}</strong>
                                                    @endif
                                                </div>
                                                <small class="text-muted text-right text-nowrap">@if($p->pakaiKode())<span class="badge badge-light border mr-1">Pakai kode</span>@endif @if($p->start_date){{ \Carbon\Carbon::parse($p->start_date)->locale('id')->translatedFormat('j F Y') }}@endif @if($p->end_date) - {{ \Carbon\Carbon::parse($p->end_date)->locale('id')->translatedFormat('j F Y') }}@endif</small>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @if($showPatientCard)
    </div>

    <div class="row mb-2">
    @endif
        <div class="{{ $showPatientCard ? 'col' : 'col-md-7 col-lg-8 mb-2' }}">
            <div class="card shadow-sm {{ $showPatientCard ? '' : 'mt-2 h-100 mb-0' }}">
                <div class="card-body py-2">
                    @if($isEventBilling)
                        <small class="form-text text-muted mb-2">Untuk event billing, penambahan item menggunakan pencarian promo event di sebelah kiri biaya lain-lain.</small>
                    @endif
                    <div class="row">
                        {{--
                        <div class="col-md-3 mb-2">
                            <label for="select-tindakan">Tambah Tindakan</label>
                            <select id="select-tindakan" class="form-control select2"></select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="select-lab">Tambah Lab</label>
                            <select id="select-lab" class="form-control select2"></select>
                        </div>
                        --}}
                        @php
                            // narrower card in the compact (modal) layout: give the search fields more room
                            $searchColClass = $showPatientCard ? 'col-md-3' : ($isEventBilling ? 'col-md-5' : 'col-md-7');
                            $closeColClass = $showPatientCard
                                ? ($isEventBilling ? 'col-md-6' : 'col-md-9')
                                : ($isEventBilling ? 'col-md-2' : 'col-md-5');
                        @endphp
                        @if($isEventBilling)
                        <div class="{{ $searchColClass }} mb-2">
                            <label for="select-event-item">Cari Item Promo Event</label>
                            <select id="select-event-item" class="form-control select2"></select>
                        </div>
                        @endif
                        <div class="{{ $searchColClass }} mb-2">
                            <label for="select-konsultasi">Tambah Biaya Lain-Lain</label>
                            <select id="select-konsultasi" class="form-control select2"></select>
                        </div>
                        <div class="{{ $closeColClass }} mb-2 text-right d-flex align-items-end justify-content-end">
                            <button id="closeBillingTabBtn" type="button" class="btn btn-outline-secondary px-3" title="Tutup tab">
                                <i class="fas fa-times mr-2"></i> Tutup
                            </button>
                        </div>
                        {{--
                        <div class="col-md-3 mb-2">
                            <label for="select-obat">Tambah Produk/Obat</label>
                            <select id="select-obat" class="form-control select2"></select>
                        </div>
                        --}}
                    </div>
                </div>
                {{--
                <div class="card-body pt-0 pb-3">
                    <small class="form-text text-danger font-weight-bold">*Harap konfirmasi ke unit terkait jika melakukan penambahan item dari halaman billing.</small>
                </div>
                --}}
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-9">
            <div class="card shadow-sm mb-2">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-invoice-dollar mr-2"></i>Rincian Billing
                    </h5>
                    <div>
                        <strong class="invoice-number">{{ $invoice?->invoice_number ?? '-' }}</strong>
                        @php
                            $totalBillings = $hasVisitation ? \App\Models\Finance\Billing::withTrashed()->where('visitation_id', $visitation->id)->count() : 0;
                            $trashedBillings = $hasVisitation ? \App\Models\Finance\Billing::onlyTrashed()->where('visitation_id', $visitation->id)->count() : 0;
                            $allBillingsTrashed = ($totalBillings > 0 && $trashedBillings === $totalBillings);

                            $hasInvoice = !empty($invoice);
                            $amountPaid = $hasInvoice ? floatval($invoice->amount_paid ?? 0) : 0;
                            $totalAmount = $hasInvoice ? floatval($invoice->total_amount ?? 0) : 0;
                            $paymentMethod = $hasInvoice ? strtolower((string)($invoice->payment_method ?? '')) : '';
                            $piutangStatus = null;
                            if ($hasInvoice && $paymentMethod === 'piutang') {
                                try {
                                    $piutang = $invoice->piutangs ? $invoice->piutangs->first() : null;
                                    $piutangStatus = $piutang && isset($piutang->payment_status) ? strtolower((string)$piutang->payment_status) : null;
                                } catch (\Exception $e) {
                                    $piutangStatus = null;
                                }
                            }

                            // Match index page statuses: Terhapus / Belum Transaksi / Belum Lunas / Piutang / Lunas
                            $badgeText = 'Belum Transaksi';
                            $badgeBg = '#dc3545';

                            if ($allBillingsTrashed) {
                                $badgeText = 'Terhapus';
                                $badgeBg = '#6c757d';
                            } elseif (!$hasInvoice) {
                                $badgeText = 'Belum Transaksi';
                                $badgeBg = '#dc3545';
                            } elseif ($totalAmount <= 0 && $invoice->isLunas()) {
                                // Rp 0 already processed (also on an insurance visit): nothing to settle through piutang
                                $badgeText = 'Lunas';
                                $badgeBg = '#28a745';
                            } elseif ($paymentMethod === 'piutang' || str_starts_with($paymentMethod, 'asuransi_')) {
                                if ($piutangStatus === 'paid') {
                                    $badgeText = 'Lunas';
                                    $badgeBg = '#28a745';
                                } elseif ($piutangStatus === 'partial') {
                                    $badgeText = 'Belum Lunas';
                                    $badgeBg = '#ffc107';
                                } else {
                                    if ($paymentMethod === 'piutang') {
                                        $badgeText = 'Piutang';
                                        $badgeBg = '#17a2b8';
                                    } else {
                                        $badgeText = 'Belum Lunas';
                                        $badgeBg = '#ffc107';
                                    }
                                }
                            } else {
                                $isPaid = $invoice->isLunas();
                                $isPartial = ($amountPaid > 0 && $amountPaid < $totalAmount);
                                if ($isPaid) {
                                    $badgeText = 'Lunas';
                                    $badgeBg = '#28a745';
                                } elseif ($isPartial) {
                                    $badgeText = 'Belum Lunas';
                                    $badgeBg = '#ffc107';
                                } else {
                                    $badgeText = 'Belum Transaksi';
                                    $badgeBg = '#dc3545';
                                }
                            }
                        @endphp
                        <script>
                            window.allBillingsTrashed = @json($allBillingsTrashed ?? false);
                        </script>
                        <span id="invoiceStatusBadge" style="color:#fff;background:{{ $badgeBg }};padding:2px 8px;border-radius:8px;font-size:13px;">{{ $badgeText }}</span>
                    </div>
                </div>
                <div class="card-body px-4 py-3">
                    @if(!$hasVisitation)
                        <div class="alert alert-info mb-3">
                            Rincian billing akan aktif setelah data pasien event dibuat.
                        </div>
                    @endif
                    @if(!empty($labDitunggu))
                        <div class="alert alert-warning mb-3" role="alert">
                            @if($labDitunggu === 'belum_keluar')
                                <strong>Pasien masih menunggu hasil lab</strong> dan akan kembali ke dokter.
                            @else
                                <strong>Hasil lab sudah keluar.</strong> Pastikan pasien sudah kembali ke dokter.
                            @endif
                            Setelah pembayaran diproses, resep tidak bisa ditambah lagi.
                        </div>
                    @endif
                    {{-- Billing changed after "Buat Invoice" (e.g. dokter changed the biaya konsultasi): filled by renderInvoiceChanges() --}}
                    <div id="invoiceChangesAlert" class="alert alert-warning mb-3" style="display:none;"></div>
                    <div class="table-responsive">
                        <table id="billingTable" class="table table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 5%">No.</th>
                                    <th style="width: 30%">Nama Item</th>
                                    <th style="width: 8%">Harga</th>
                                    <th style="width: 5%">Qty</th>
                                    <th style="width: 8%">Diskon</th>
                                    <th style="width: 8%">Total</th>
                                    <th style="width: 10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-2">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-undo-alt mr-2"></i>Item Diretur
                    </h5>
                    <span class="badge badge-danger">{{ isset($returnedItems) ? $returnedItems->count() : 0 }} item</span>
                </div>
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table id="returnedItemsTable" class="table table-hover table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 5%">No.</th>
                                    <th style="width: 35%">Nama Item</th>
                                    <th style="width: 10%">Qty Diretur</th>
                                    <th style="width: 15%">Harga</th>
                                    <th style="width: 15%">Total</th>
                                    <th style="width: 20%">No. Retur</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(($returnedItems ?? collect()) as $returnedItem)
                                    <tr>
                                        <td></td>
                                        <td>{{ $returnedItem['name'] ?? '-' }}</td>
                                        <td>{{ rtrim(rtrim(number_format((float) ($returnedItem['quantity_returned'] ?? 0), 2, '.', ''), '0'), '.') }}</td>
                                        <td>Rp {{ number_format((float) ($returnedItem['unit_price'] ?? 0), 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format((float) ($returnedItem['total_amount'] ?? 0), 0, ',', '.') }}</td>
                                        <td>{{ $returnedItem['retur_number'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card shadow-sm mb-2">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calculator mr-2"></i>Total Pembayaran
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Subtotal:</span>
                        <span id="subtotal" class="font-weight-bold">Rp 0</span>
                    </div>
                    @if($kodePromoAktif ?? false)
                    <div class="mb-3" id="kodePromoBox" style="display:none;">
                        <form id="kodePromoForm" autocomplete="off">
                            <label for="kode_promo">Kode Promo</label>
                            <div class="input-group">
                                <input type="text" class="form-control text-uppercase" id="kode_promo" maxlength="60" placeholder="Ketik atau scan kode">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-outline-primary" id="kodePromoPakai">Pakai</button>
                                </div>
                            </div>
                            <small id="kodePromoError" class="text-danger" role="alert"></small>
                        </form>
                        <div id="kodePromoTerpakai">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Kode Promo: <strong id="kodePromoKode"></strong></span>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="kodePromoLepas">Lepas</button>
                            </div>
                            <small id="kodePromoInfo" class="d-block text-muted"></small>
                            <div id="kodePromoCatatan" class="alert alert-warning small px-2 py-2 mt-2 mb-0" role="alert" style="display:none; color:#212529;"></div>
                        </div>
                    </div>
                    @endif
                    
                    <div class="form-group row mb-2">
                        <div class="col-6">
                            <label for="global_discount">Diskon Global</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="global_discount" min="0" value="0" readonly>
                                <div class="input-group-append">
                                    <select class="form-control" id="global_discount_type">
                                        <option value="%">%</option>
                                        <option value="nominal">Rp</option>
                                    </select>
                                </div>
                            </div>
                            <div class="text-right mt-1">
                                <small id="global_discount_amount" class="text-muted">- Rp 0</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <label for="tax_percentage">Pajak (%)</label>
                            <input type="number" class="form-control" id="tax_percentage" min="0" value="0">
                            <div class="text-right mt-1">
                                <small id="tax_amount" class="text-muted">+ Rp 0</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group row mb-2">
                        <div class="col-6">
                            <label for="admin_fee">Biaya Administrasi</label>
                            <select class="form-control" id="admin_fee">
                                <option value="0">Rp 0</option>
                                <option value="10000">Rp 10.000</option>
                                <option value="15000">Rp 15.000</option>
                                <option value="20000">Rp 20.000</option>
                                <option value="25000">Rp 25.000</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="shipping_fee">Biaya Ongkir</label>
                            <input type="number" class="form-control" id="shipping_fee" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="border-top pt-3 mt-3">
                        <div class="d-flex justify-content-between">
                            <h5>Total:</h5>
                            <h5 id="grand_total" class="text-primary font-weight-bold">Rp 0</h5>
                        </div>
                    </div>

                    {{-- hidden from the UI; the value is still used when saving the invoice (defaults to Patient,
                         an existing invoice keeps its type) --}}
                    <div class="form-group mt-3 mb-0 d-none">
                        <label for="transaction_type">Tipe Transaksi</label>
                        <select class="form-control" id="transaction_type">
                            <option value="Patient" selected>Patient</option>
                            <option value="Reseller">Reseller</option>
                            <option value="Employee">Employee</option>
                            <option value="Event">Event</option>
                        </select>
                    </div>
                    
                    <!-- Payment Section -->
                    <div id="paymentSection" style="display:none;">
                        <input type="hidden" id="amount_paid" value="0">
                        <select id="payment_method" style="display:none;">
                            <option value="cash">Tunai</option>
                            <option value="piutang">Piutang</option>
                            <option value="edc_bca">EDC BCA</option>
                            <option value="edc_bni">EDC BNI</option>
                            <option value="edc_bri">EDC BRI</option>
                            <option value="edc_mandiri">EDC Mandiri</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                            <option value="shopee">Shopee</option>
                            <option value="tiktokshop">Tiktokshop</option>
                            <option value="tokopedia">Tokopedia</option>
                            <option value="asuransi_inhealth">Asuransi InHealth</option>
                            <option value="asuransi_brilife">Asuransi Brilife</option>
                            <option value="asuransi_admedika">Asuransi Admedika</option>
                            <option value="asuransi_bcalife">Asuransi BCA Life</option>
                        </select>

                        <span id="change_amount" style="display:none;"></span>
                        <span id="shortage_amount" style="display:none;"></span>
                        <div id="shortage_label" style="display:none;"></div>
                    </div>
                    
                    <div class="mt-4">
                        <div class="row" id="invoiceActionRow">
                            <div class="col-12" id="createInvoiceCol" @if($invoice) style="display:none;" @endif>
                                <button id="createInvoiceBtn" class="btn btn-primary btn-block">
                                    <i class="fas fa-file-invoice mr-1"></i> Buat Invoice
                                </button>
                            </div>
                            <div class="col-6 pr-1" id="terimaPembayaranCol" @if(!$invoice) style="display:none;" @endif>
                                <button id="terimaPembayaranBtn" class="btn btn-success btn-block">
                                    <i class="fas fa-file-invoice mr-1"></i> Pembayaran
                                </button>
                            </div>
                            <div class="col-6 pl-1" id="cetakNotaCol" @if(!$invoice) style="display:none;" @endif>
                                <button id="printNotaBtn" class="btn btn-outline-primary btn-block">
                                    Cetak Nota
                                </button>
                            </div>
                        </div>
                        {{-- payment info (filled by renderPaymentInfo(); hidden until the invoice is paid) --}}
                        <div id="paymentInfoBox" class="mt-3 pt-3 border-top small" style="display:none;">
                            <div class="font-weight-bold mb-2"><i class="fas fa-receipt mr-1"></i>Informasi Pembayaran</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Tanggal Bayar</span>
                                <span id="paymentInfoTanggal" class="font-weight-bold text-right ml-2"></span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Metode</span>
                                <span id="paymentInfoMetode" class="text-right ml-2"></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Kasir</span>
                                <span id="paymentInfoKasir" class="text-right ml-2"></span>
                            </div>
                        </div>
                        @include('finance.billing.partials.layar-pelanggan-panel')
                        {{--<button id="saveAllChangesBtn" class="btn btn-outline-secondary btn-block mt-2">
                            <i class="fas fa-save mr-1"></i> Simpan Billing
                        </button>--}}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="eventPromoDetailModal" tabindex="-1" role="dialog" aria-labelledby="eventPromoDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="eventPromoDetailModalLabel">Detail Promo Event</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="eventPromoDetailMeta" class="mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Jenis</th>
                                <th>Nama Item</th>
                                <th class="text-right">Harga Awal</th>
                                <th class="text-center">Diskon</th>
                                <th class="text-right">Harga Setelah Diskon</th>
                            </tr>
                        </thead>
                        <tbody id="eventPromoDetailTableBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada item promo.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('finance.billing.partials.payment-modal')
@include('finance.billing.partials.modal-terima-pembayaran')
@endsection

@section('scripts')
    @include('finance.billing.partials.stock-info-modal-loader')
    @include('finance.billing.partials.layar-pelanggan-script')
    <script>
        // Embed mode: this page is shown inside the billing index modal (iframe, ?embed=1)
        window.billingEmbed = {{ request()->boolean('embed') ? 'true' : 'false' }};

        // Keep ?embed=1 on same-origin navigations so the page stays in embed layout inside the modal
        window.billingEmbedUrl = function(url) {
            if (!window.billingEmbed || !url) return url;
            try {
                var u = new URL(url, window.location.href);
                if (u.origin !== window.location.origin) return url;
                u.searchParams.set('embed', '1');
                return u.toString();
            } catch (e) {
                return url;
            }
        };

        if (window.billingEmbed) {
            // same-origin links opened in the same frame (e.g. event "reset" button) keep embed mode
            $(document).on('click', 'a[href]', function() {
                var target = (this.getAttribute('target') || '').toLowerCase();
                if (target && target !== '_self') return;
                var href = this.getAttribute('href');
                if (!href || href.charAt(0) === '#' || /^javascript:/i.test(href)) return;
                this.setAttribute('href', window.billingEmbedUrl(href));
            });
        }

        $(document).ready(function() {
        const isEventBilling = !!(window.billingPage && window.billingPage.isEventBilling);
        const hasBillingVisitation = !!(window.billingPage && window.billingPage.visitationId);
        const billingDataUrl = (window.billingPage && window.billingPage.billingDataUrl) ? window.billingPage.billingDataUrl : null;

        // Close button: inside the billing index modal, ask the parent to close it;
        // otherwise try to close the browser tab and fall back to billing index
        $('#closeBillingTabBtn').on('click', function(e) {
            e.preventDefault();
            if (window.billingEmbed) {
                try { window.parent.postMessage({ type: 'billing-embed:close' }, window.location.origin); } catch (err) {}
                return;
            }
            try {
                window.close();
            } catch (err) {
                // ignore
            }
            // If window.close() did not work (most browsers block it), redirect back
            setTimeout(function() {
                window.location.href = "{{ $billingUrls['back'] }}";
            }, 300);
        });

        // Prefill billing fields if old invoice exists
        if (window.oldInvoice) {
            if (window.oldInvoice.global_discount !== '') $('#global_discount').val(window.oldInvoice.global_discount);
            if (window.oldInvoice.global_discount_type !== '') $('#global_discount_type').val(window.oldInvoice.global_discount_type);
            if (window.oldInvoice.tax_percentage !== '') $('#tax_percentage').val(window.oldInvoice.tax_percentage);
            if (window.oldInvoice.transaction_type !== '') $('#transaction_type').val(window.oldInvoice.transaction_type || 'Patient');
            if (window.oldInvoice.admin_fee !== '') {
                let adminFeeValue = window.oldInvoice.admin_fee.toString().replace(/[,\.].*$/, '');
                $('#admin_fee').val(adminFeeValue).trigger('change');
            }
            if (window.oldInvoice.shipping_fee !== '') $('#shipping_fee').val(window.oldInvoice.shipping_fee);
            if (window.oldInvoice.amount_paid !== '') $('#amount_paid').val(window.oldInvoice.amount_paid);
            if (window.oldInvoice.payment_method !== '') $('#payment_method').val(window.oldInvoice.payment_method);
            if (window.oldInvoice.change_amount !== '') $('#change_amount').text('Rp ' + formatCurrency(window.oldInvoice.change_amount));
        }

        // --- 2-step invoice/payment flow UI state ---
        let currentInvoiceId = (window.oldInvoice && window.oldInvoice.id) ? window.oldInvoice.id : null;
        let currentInvoiceIsPaid = false;
        let pendingPrintAfterInvoiceUpdate = false;
        const canDeleteBilling = @json(auth()->check() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('Admin'));
        // Billing becomes locked (non-editable) after payment is processed (including piutang).
        // Backend marks unpaid invoice creation with payment_method = null.
        let billingLocked = false;
        try {
            billingLocked = !!(window.oldInvoice && window.oldInvoice.payment_method);
        } catch (e) {
            billingLocked = false;
        }
        try {
            const paidRaw = parseFloat((window.oldInvoice && window.oldInvoice.amount_paid) ? window.oldInvoice.amount_paid : 0);
            const totalRaw = parseFloat((window.oldInvoice && window.oldInvoice.total_amount) ? window.oldInvoice.total_amount : 0);
            const returRaw = parseFloat((window.oldInvoice && window.oldInvoice.retur_amount) ? window.oldInvoice.retur_amount : 0);
            currentInvoiceIsPaid = (Number(totalRaw) > 0)
                ? (Math.ceil(paidRaw) >= Math.ceil(Math.max(0, totalRaw - returRaw)))
                // zero total (e.g. 100% discount): paid once the payment was processed
                : !!(window.oldInvoice && window.oldInvoice.payment_method);
        } catch (e) {
            currentInvoiceIsPaid = false;
        }

        // For Piutang invoices, payment_status=paid means invoice is effectively paid.
        try {
            const pm = (window.oldInvoice && window.oldInvoice.payment_method) ? String(window.oldInvoice.payment_method).toLowerCase() : '';
            const ps = (window.oldInvoice && window.oldInvoice.piutang_payment_status) ? String(window.oldInvoice.piutang_payment_status).toLowerCase() : '';
            if (currentInvoiceId && (pm === 'piutang' || pm.startsWith('asuransi_')) && ps === 'paid') {
                currentInvoiceIsPaid = true;
            }
        } catch (e) {
            // ignore
        }

        function setInvoiceFlowUi() {
            if (isEventBilling && !hasBillingVisitation) {
                $('#createInvoiceCol').hide();
                $('#terimaPembayaranCol').hide();
                $('#cetakNotaCol').hide();
                return;
            }

            if (currentInvoiceId) {
                // When invoice exists, show actions based on paid status
                $('#createInvoiceCol').hide();
                $('#cetakNotaCol').show();

                if (currentInvoiceIsPaid) {
                    // Lunas: show only Cetak Nota
                    $('#terimaPembayaranCol').hide();
                    $('#cetakNotaCol').removeClass('col-6 pl-1').addClass('col-12');
                } else {
                    // Not lunas: show both buttons side-by-side
                    $('#terimaPembayaranCol').show();
                    $('#cetakNotaCol').removeClass('col-12').addClass('col-6 pl-1');
                }
            } else {
                $('#createInvoiceCol').show();
                $('#terimaPembayaranCol').hide();
                $('#cetakNotaCol').hide();
                // reset layout class in case it was expanded previously
                try {
                    $('#cetakNotaCol').removeClass('col-12').addClass('col-6 pl-1');
                } catch (e) {
                    // ignore
                }
                // ensure unpaid on first creation
                $('#amount_paid').val('0');
            }
        }

        function applyBillingLockUi() {
            const shouldDisableBillingInputs = billingLocked || (isEventBilling && !hasBillingVisitation);
            const shouldDisableKonsultasi = shouldDisableBillingInputs || isEventBilling;

            // Disable add/select inputs
            try {
                ['#select-tindakan', '#select-lab', '#select-obat', '#select-event-item'].forEach(function(sel) {
                    const $el = $(sel);
                    if ($el && $el.length) {
                        $el.prop('disabled', shouldDisableBillingInputs);
                        // select2 needs a change to reflect disabled state
                        try { $el.trigger('change.select2'); } catch (e) { /* ignore */ }
                    }
                });

                const $konsultasi = $('#select-konsultasi');
                if ($konsultasi && $konsultasi.length) {
                    $konsultasi.prop('disabled', shouldDisableKonsultasi);
                    try { $konsultasi.trigger('change.select2'); } catch (e) { /* ignore */ }
                }
            } catch (e) {
                // ignore
            }

            // When invoice is paid (Lunas), prevent changing totals inputs
            try {
                const lockTotalsInputs = !!currentInvoiceId && !!currentInvoiceIsPaid;
                ['#tax_percentage', '#admin_fee', '#shipping_fee'].forEach(function(sel) {
                    const $el = $(sel);
                    if ($el && $el.length) {
                        $el.prop('disabled', lockTotalsInputs);
                        try { $el.trigger('change'); } catch (e) { /* ignore */ }
                    }
                });
            } catch (e) {
                // ignore
            }
        }

        function calculatePaymentSummaryForModal() {
            // Ensure we have the latest grand total
            calculateTotals();
            const grandTotalInt = (window.billingTotals && window.billingTotals.grandTotalInt) ? window.billingTotals.grandTotalInt : 0;
            const modalPaid = parseHarga($('#modal_amount_paid').val() || 0);
            const modalPaidInt = Math.ceil(modalPaid);
            const changeAmount = Math.max(0, modalPaidInt - grandTotalInt);
            const shortageAmount = Math.max(0, grandTotalInt - modalPaidInt);

            $('#modal_change_amount').text('Rp ' + formatCurrency(changeAmount));
            if (shortageAmount > 0) {
                $('#modal_shortage_amount').text('Rp ' + formatCurrency(shortageAmount));
                $('#modal_shortage_label').removeClass('d-none');
                $('#modal_piutang_info').removeClass('d-none');
            } else {
                $('#modal_shortage_amount').text('Rp 0');
                $('#modal_shortage_label').addClass('d-none');
                $('#modal_piutang_info').addClass('d-none');
            }
        }

        function getPaymentActionLabel(methodRaw) {
            const method = (methodRaw || 'cash').toString();
            return method === 'piutang' ? 'Buat Piutang' : 'Pembayaran';
        }

        function updatePaymentActionButtons(methodRaw) {
            // If invoice has an active piutang, primary action should be "Lunasi Pembayaran"
            // (handled via Terima Pembayaran modal like billing index page).
            try {
                const piutangId = window.oldInvoice && window.oldInvoice.piutang_id ? window.oldInvoice.piutang_id : null;
                const piutangStatus = (window.oldInvoice && window.oldInvoice.piutang_payment_status) ? String(window.oldInvoice.piutang_payment_status).toLowerCase() : '';
                const piutangAmount = Number(window.oldInvoice && window.oldInvoice.piutang_amount ? window.oldInvoice.piutang_amount : 0);
                const piutangPaid = Number(window.oldInvoice && window.oldInvoice.piutang_paid_amount ? window.oldInvoice.piutang_paid_amount : 0);
                const remaining = piutangAmount - piutangPaid;
                const hasActivePiutang = !!piutangId && (!piutangStatus || piutangStatus === 'unpaid' || piutangStatus === 'partial') && isFinite(remaining) && remaining > 0;

                if (hasActivePiutang && $('#terimaPembayaranBtn').length) {
                    $('#terimaPembayaranBtn').html('<i class="fas fa-file-invoice mr-1"></i> Lunasi Pembayaran');
                    $('#terimaPembayaranBtn').removeClass('btn-success').addClass('btn-warning');
                    // Keep the modal confirm button label consistent when user opens paymentModal manually.
                    $('#confirmPaymentBtn').text('Lunasi Pembayaran');
                    try {
                        $('#confirmPaymentBtn').removeClass('btn-success').addClass('btn-warning');
                    } catch (e) {
                        // ignore
                    }
                    return;
                }
            } catch (e) {
                // ignore
            }

            // If invoice exists but billing changed, force the primary action to "Update Invoice".
            try {
                if (currentInvoiceId && !currentInvoiceIsPaid && !billingLocked && invoiceNeedsUpdateNow()) {
                    $('#terimaPembayaranBtn').html('<i class="fas fa-file-invoice mr-1"></i> Update Invoice');
                    $('#terimaPembayaranBtn').removeClass('btn-success').addClass('btn-warning');
                    return;
                }
            } catch (e) {
                // ignore
            }

            const label = getPaymentActionLabel(methodRaw);
            const method = (methodRaw || 'cash').toString();
            const isPiutang = method === 'piutang';

            function applyBtnColor($btn) {
                if (!$btn || !$btn.length) return;
                $btn.removeClass('btn-success btn-warning');
                $btn.addClass(isPiutang ? 'btn-warning' : 'btn-success');
            }

            $('#confirmPaymentBtn').text(label);
            applyBtnColor($('#confirmPaymentBtn'));
            if ($('#terimaPembayaranBtn').length) {
                $('#terimaPembayaranBtn').html('<i class="fas fa-file-invoice mr-1"></i> ' + label);
                applyBtnColor($('#terimaPembayaranBtn'));
            }
        }

        let invoiceNeedsUpdateServer = false;
        try {
            invoiceNeedsUpdateServer = (window.invoiceNeedsUpdate === true || window.invoiceNeedsUpdate === 1 || window.invoiceNeedsUpdate === '1');
        } catch (e) {
            invoiceNeedsUpdateServer = false;
        }
        let lastInvoiceSyncFingerprint = null;
        let suppressNextInvoiceNeedsUpdateRefresh = false;

        function getCurrentInvoiceSyncFingerprint() {
            try {
                const rows = (Array.isArray(billingData) ? billingData : [])
                    .filter(function(item) {
                        return !!item && !item.deleted;
                    })
                    .map(function(item) {
                        const qty = parseFloat(item.qty || 1) || 1;
                        const unitPrice = parseFloat(item.jumlah_raw || 0) || 0;
                        const discountValue = parseFloat(item.diskon_raw || 0) || 0;
                        const finalAmount = parseFloat(item.harga_akhir_raw || 0) || 0;
                        const memberIds = Array.isArray(item.group_member_ids)
                            ? item.group_member_ids.map(function(id) { return Number(id); }).filter(function(id) { return !isNaN(id); }).sort(function(a, b) { return a - b; })
                            : [];
                        const groupedBillableIds = Array.isArray(item.grouped_billable_ids)
                            ? item.grouped_billable_ids.map(function(id) { return Number(id); }).filter(function(id) { return !isNaN(id); }).sort(function(a, b) { return a - b; })
                            : [];

                        return {
                            id: String(item.id || ''),
                            billable_type: String(item.billable_type || ''),
                            billable_id: String(item.billable_id || ''),
                            nama_item: String(item.nama_item || ''),
                            deskripsi: String(item.deskripsi || item.keterangan || ''),
                            qty: Number(qty.toFixed(3)),
                            jumlah_raw: Number(unitPrice.toFixed(2)),
                            diskon_raw: Number(discountValue.toFixed(2)),
                            diskon_type: String(item.diskon_type || ''),
                            harga_akhir_raw: Number(finalAmount.toFixed(2)),
                            is_racikan: item.is_racikan ? 1 : 0,
                            is_pharmacy_fee: item.is_pharmacy_fee ? 1 : 0,
                            group_member_ids: memberIds,
                            grouped_billable_ids: groupedBillableIds
                        };
                    })
                    .sort(function(left, right) {
                        const a = JSON.stringify(left);
                        const b = JSON.stringify(right);
                        return a.localeCompare(b);
                    });

                const header = {
                    tax_percentage: Number((parseFloat($('#tax_percentage').val() || 0) || 0).toFixed(4)),
                    admin_fee: Math.ceil(parseHarga($('#admin_fee').val() || 0) || 0),
                    shipping_fee: Math.ceil(parseHarga($('#shipping_fee').val() || 0) || 0),
                    global_discount: Math.ceil(parseHarga($('#global_discount').val() || 0) || 0),
                    global_discount_type: String($('#global_discount_type').val() || ''),
                    transaction_type: String($('#transaction_type').val() || 'Patient')
                };

                return JSON.stringify({ rows: rows, header: header });
            } catch (e) {
                return null;
            }
        }

        function markInvoiceFingerprintSynced() {
            lastInvoiceSyncFingerprint = getCurrentInvoiceSyncFingerprint();
        }

        function clearInvoiceFingerprintSync() {
            lastInvoiceSyncFingerprint = null;
        }

        function shouldSuppressBackendInvoiceNeedsUpdate(backendInvoiceNeedsUpdate) {
            if (!backendInvoiceNeedsUpdate) {
                return false;
            }

            try {
                if (hasLocalBillingChanges()) {
                    return false;
                }

                const currentFingerprint = getCurrentInvoiceSyncFingerprint();
                return !!(currentFingerprint && lastInvoiceSyncFingerprint && currentFingerprint === lastInvoiceSyncFingerprint);
            } catch (e) {
                return false;
            }
        }

        function invoiceNeedsUpdateBeforePrint() {
            if (!(currentInvoiceId && !currentInvoiceIsPaid && !billingLocked)) {
                return false;
            }

            if (invoiceNeedsUpdateNow()) {
                return true;
            }

            const currentFingerprint = getCurrentInvoiceSyncFingerprint();
            if (!currentFingerprint || !lastInvoiceSyncFingerprint) {
                return false;
            }

            return currentFingerprint !== lastInvoiceSyncFingerprint;
        }

        function isKonsultasiBillingType(billableType) {
            return (billableType || '').toString() === 'App\\Models\\ERM\\Konsultasi';
        }

        function canDeleteBillingRow(row) {
            if (isEventBilling) return true;
            if (!row) return !!canDeleteBilling;
            return !!canDeleteBilling || isKonsultasiBillingType(row.billable_type);
        }

        function isTempBillingId(id) {
            try {
                const s = (id || '').toString();
                // Any non-numeric ID can't be a real DB primary key.
                // Treat it as a temp row so it gets sent as `new_items`.
                if (!/^[0-9]+$/.test(s)) {
                    return true;
                }
                // Known temp prefixes (kept for clarity; numeric-only check above is the main guard)
                return s.startsWith('tindakan-') || s.startsWith('lab-') || s.startsWith('konsultasi-') || s.startsWith('obat-') || s.startsWith('racikan-');
            } catch (e) {
                return false;
            }
        }

        function isGroupedExistingBillingRow(item) {
            return !!(item && Array.isArray(item.group_member_ids) && item.group_member_ids.length > 1);
        }

        function getExistingBillingIdsForItem(item) {
            if (!item) return [];
            if (Array.isArray(item.group_member_ids) && item.group_member_ids.length) {
                return item.group_member_ids
                    .map(function(id) { return Number(id); })
                    .filter(function(id) { return !isNaN(id); });
            }
            const idNum = Number(item.id);
            return isNaN(idNum) ? [] : [idNum];
        }

        function getGroupedRiwayatTindakanIds(item) {
            if (!item) return [];
            if (Array.isArray(item.grouped_billable_ids) && item.grouped_billable_ids.length) {
                return item.grouped_billable_ids
                    .map(function(id) { return Number(id); })
                    .filter(function(id) { return !isNaN(id); });
            }
            const billableIdNum = Number(item.billable_id);
            return isNaN(billableIdNum) ? [] : [billableIdNum];
        }

        // Warning above the table when the billing no longer matches the unpaid invoice (server compares them):
        // lists what was added / what is on the invoice but no longer in billing, and points to "Update Invoice"
        function renderInvoiceChanges(changes) {
            const $box = $('#invoiceChangesAlert');
            if (!changes || (!(changes.baru || []).length && !(changes.lama || []).length)) {
                $box.hide().empty();
                return;
            }
            const esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
            const line = function (it) {
                const qty = parseFloat(it.quantity) || 1;
                return esc(it.name) + (qty !== 1 ? ' &times;' + esc(qty) : '') + ' <strong>Rp ' + formatCurrency(it.final_amount || 0) + '</strong>';
            };
            // Old lines (on the invoice) struck through, new lines (billing now) highlighted
            const oldLines = (changes.lama || []).map(function (it) {
                return '<li class="text-muted"><span class="badge badge-secondary mr-1">Di invoice</span><s>' + line(it) + '</s></li>';
            }).join('');
            const newLines = (changes.baru || []).map(function (it) {
                return '<li><span class="badge badge-warning mr-1">Billing sekarang</span>' + line(it) + '</li>';
            }).join('');
            $box.html(
                '<div class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>Billing berubah setelah invoice dibuat</div>'
                + '<ul class="mb-2 pl-3">' + oldLines + newLines + '</ul>'
                + '<div class="small">Klik <strong>Update Invoice</strong> supaya invoice sesuai billing sebelum menerima pembayaran.</div>'
            ).show();
        }

        function hasLocalBillingChanges() {
            try {
                if (!Array.isArray(billingData)) return false;
                const itemsChanged = billingData.some(function(item) {
                    if (!item) return false;
                    return !!item.edited || !!item.deleted || isTempBillingId(item.id);
                }) || (Array.isArray(deletedItems) && deletedItems.length > 0);

                // Also treat header totals inputs as invoice changes (tax/admin/shipping/etc)
                // so user can update invoice without changing table items.
                let totalsChanged = false;
                try {
                    if (currentInvoiceId && window.oldInvoice && !currentInvoiceIsPaid && !billingLocked) {
                        const oldTax = parseFloat((window.oldInvoice.tax_percentage !== null && typeof window.oldInvoice.tax_percentage !== 'undefined' && window.oldInvoice.tax_percentage !== '') ? window.oldInvoice.tax_percentage : 0) || 0;
                        const nowTax = parseFloat($('#tax_percentage').val() || 0) || 0;

                        const oldAdmin = parseHarga((window.oldInvoice.admin_fee !== null && typeof window.oldInvoice.admin_fee !== 'undefined' && window.oldInvoice.admin_fee !== '') ? window.oldInvoice.admin_fee : 0) || 0;
                        const nowAdmin = parseHarga($('#admin_fee').val() || 0) || 0;

                        const oldShip = parseHarga((window.oldInvoice.shipping_fee !== null && typeof window.oldInvoice.shipping_fee !== 'undefined' && window.oldInvoice.shipping_fee !== '') ? window.oldInvoice.shipping_fee : 0) || 0;
                        const nowShip = parseHarga($('#shipping_fee').val() || 0) || 0;

                        const oldDisc = parseHarga((window.oldInvoice.global_discount !== null && typeof window.oldInvoice.global_discount !== 'undefined' && window.oldInvoice.global_discount !== '') ? window.oldInvoice.global_discount : 0) || 0;
                        const nowDisc = parseHarga($('#global_discount').val() || 0) || 0;

                        const oldDiscType = (window.oldInvoice.global_discount_type !== null && typeof window.oldInvoice.global_discount_type !== 'undefined') ? String(window.oldInvoice.global_discount_type) : '';
                        const nowDiscType = String($('#global_discount_type').val() || '');

                        const oldTransactionType = (window.oldInvoice.transaction_type !== null && typeof window.oldInvoice.transaction_type !== 'undefined' && window.oldInvoice.transaction_type !== '')
                            ? String(window.oldInvoice.transaction_type)
                            : 'Patient';
                        const nowTransactionType = String($('#transaction_type').val() || 'Patient');

                        totalsChanged = (Math.abs(oldTax - nowTax) > 0.0001)
                            || (Math.ceil(oldAdmin) !== Math.ceil(nowAdmin))
                            || (Math.ceil(oldShip) !== Math.ceil(nowShip))
                            || (Math.ceil(oldDisc) !== Math.ceil(nowDisc))
                            || (oldDiscType !== nowDiscType)
                            || (oldTransactionType !== nowTransactionType);
                    }
                } catch (e) {
                    totalsChanged = false;
                }

                return !!itemsChanged || !!totalsChanged;
            } catch (e) {
                return false;
            }
        }

        function invoiceNeedsUpdateNow() {
            return !!invoiceNeedsUpdateServer || hasLocalBillingChanges();
        }

        let lastManualCashPaidModal = null;

        function getCurrentGrandTotalInt() {
            calculateTotals();
            return (window.billingTotals && window.billingTotals.grandTotalInt) ? window.billingTotals.grandTotalInt : 0;
        }

        function isInsuranceMethod(methodRaw) {
            const method = (methodRaw || '').toString();
            return method.startsWith('asuransi_');
        }

        function isPiutangLikeMethod(methodRaw) {
            const method = (methodRaw || '').toString();
            return method === 'piutang' || isInsuranceMethod(method);
        }

        function isNonCashNonPiutang(methodRaw) {
            const method = (methodRaw || '').toString();
            return method !== '' && method !== 'cash' && !isPiutangLikeMethod(method);
        }

        function syncModalPaidFromMethod() {
            const method = ($('#modal_payment_method').val() || '').toString();

            // If user picks any non-tunai method except insurance,
            // auto-fill Dibayar to the grand total.
            if (isNonCashNonPiutang(method)) {
                const grandTotalInt = getCurrentGrandTotalInt();
                $('#modal_amount_paid').val(formatCurrency(grandTotalInt));
                return;
            }

            // Insurance still follows piutang behavior: keep Dibayar empty (treated as 0).
            if (isPiutangLikeMethod(method)) {
                $('#modal_amount_paid').val('');
            }
        }

        function syncModalMethodFromPaid() {
            const paid = parseHarga($('#modal_amount_paid').val() || 0);
            const currentMethod = ($('#modal_payment_method').val() || '').toString();

            // If payment method is locked (insurance), never override the method.
            if (lockedPaymentMethod) {
                return;
            }

            // If user already selected a non-cash method, keep it.
            if (isNonCashNonPiutang(currentMethod)) {
                return;
            }

            // Nothing to pay (e.g. 100% discount): nothing can go to piutang, so Tunai with Dibayar 0
            if (getCurrentGrandTotalInt() <= 0) {
                if (!currentMethod || currentMethod === 'piutang') {
                    $('#modal_payment_method').val('cash');
                }
                return;
            }

            // Old rule (still applies for cash/piutang flow):
            // - paid == 0 => piutang
            // - paid > 0 => cash (only if method is empty/piutang)
            if (paid > 0) {
                if (!currentMethod || currentMethod === 'piutang') {
                    $('#modal_payment_method').val('cash');
                }
            } else {
                $('#modal_payment_method').val('piutang');
            }
        }

        function openPrintNota(invoiceId) {
            if (!invoiceId) {
                Swal.fire({
                    title: 'Info',
                    text: 'Invoice belum tersedia untuk dicetak.',
                    icon: 'info'
                });
                return;
            }

            var printUrl = ('{{ $billingUrls['printNotaBase'] }}/' + invoiceId + '/print-nota');
            Swal.fire({
                title: 'Preview Cetak Nota',
                html: '<div style="min-height:70vh"><iframe id="print-frame" src="' + printUrl + '" frameborder="0" style="width:100%;height:68vh"></iframe></div>',
                width: '90%',
                showCloseButton: true,
                showCancelButton: false,
                showConfirmButton: false,
                allowOutsideClick: false,
                allowEscapeKey: false
            });
        }

        function buildEventPromoPeriodLabel(promo) {
            if (!promo) return '';
            if (promo.start_date && promo.end_date) return promo.start_date + ' s/d ' + promo.end_date;
            if (promo.start_date) return 'Mulai ' + promo.start_date;
            if (promo.end_date) return 'Sampai ' + promo.end_date;
            return '';
        }

        function openEventPromoDetailModal(promoId) {
            const promoMap = window.eventPromoDetails || {};
            const promo = promoMap[String(promoId)] || promoMap[promoId] || null;
            if (!promo) return;

            $('#eventPromoDetailModalLabel').text('Detail Promo: ' + (promo.name || 'Promo Event'));

            const metaParts = [];
            if (promo.description) {
                metaParts.push('<div class="mb-1">' + escapeHtml(promo.description) + '</div>');
            }

            const periodLabel = buildEventPromoPeriodLabel(promo);
            if (periodLabel) {
                metaParts.push('<div><small class="text-muted">Periode: ' + escapeHtml(periodLabel) + '</small></div>');
            }
            $('#eventPromoDetailMeta').html(metaParts.join(''));

            const items = Array.isArray(promo.items) ? promo.items : [];
            if (!items.length) {
                $('#eventPromoDetailTableBody').html('<tr><td colspan="5" class="text-center text-muted">Belum ada item promo aktif.</td></tr>');
                $('#eventPromoDetailModal').modal('show');
                return;
            }

            const rowsHtml = items.map(function(item) {
                const basePrice = Number(item.base_price || 0);
                const discountedPrice = Number(item.discounted_price || 0);
                const discountLabel = (item.discount_label || '-').toString();

                return '<tr>'
                    + '<td><span class="badge badge-info">' + escapeHtml(item.type_label || item.type || '-') + '</span></td>'
                    + '<td>' + escapeHtml(item.name || '-') + '</td>'
                    + '<td class="text-right">Rp ' + formatCurrency(basePrice) + '</td>'
                    + '<td class="text-center">' + escapeHtml(discountLabel) + '</td>'
                    + '<td class="text-right font-weight-bold">Rp ' + formatCurrency(discountedPrice) + '</td>'
                    + '</tr>';
            }).join('');

            $('#eventPromoDetailTableBody').html(rowsHtml);
            $('#eventPromoDetailModal').modal('show');
        }

        // Payment info under "Total Pembayaran": { tanggal, kasir, payment_method } or null (not paid yet)
        function renderPaymentInfo(info) {
            const $box = $('#paymentInfoBox');
            if (!info || !info.tanggal) {
                $box.hide();
                return;
            }
            const pm = String(info.payment_method || '');
            const metodeLabel = pm ? ($.trim($('#payment_method option[value="' + pm.replace(/"/g, '') + '"]').text()) || pm) : '-';
            $('#paymentInfoTanggal').text(info.tanggal);
            $('#paymentInfoMetode').text(metodeLabel);
            $('#paymentInfoKasir').text(info.kasir || '-');
            $box.show();
        }

        renderPaymentInfo(@json($paymentInfo ?? null));
        setInvoiceFlowUi();
        applyBillingLockUi();
        // Default: dibayar starts 0 => method piutang (unless locked by insurer)
        try {
            const paidInit = parseHarga($('#amount_paid').val() || 0);
            if (!lockedPaymentMethod && paidInit <= 0) {
                $('#payment_method').val('piutang');
            }
        } catch (e) {
            // ignore
        }

        updatePaymentActionButtons($('#payment_method').val() || 'piutang');
        $('.select2').select2({ width: '100%' });
        applyBillingLockUi();

        if ($('#event_existing_pasien_id').length) {
            $('#event_existing_pasien_id').select2({
                width: '100%',
                placeholder: 'Cari pasien lama...',
                ajax: {
                    url: '{{ $billingUrls['pasienSelect2'] }}',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { q: params.term };
                    },
                    processResults: function(data) {
                        return data && data.results ? data : { results: [] };
                    }
                },
                minimumInputLength: 1
            });
        }

        $('a[data-toggle="tab"][href="#event-patient-new-pane"]').on('shown.bs.tab', function() {
            $('#event_patient_mode').val('new');
        });
        $('a[data-toggle="tab"][href="#event-patient-existing-pane"]').on('shown.bs.tab', function() {
            $('#event_patient_mode').val('existing');
        });

            // Initialize header badge state from server-provided invoice (if any)
            try {
                const invId = (window.oldInvoice && window.oldInvoice.id) ? window.oldInvoice.id : null;
                setInvoiceHeaderUi(
                    (window.oldInvoice && window.oldInvoice.invoice_number) ? window.oldInvoice.invoice_number : null,
                    invId,
                    (window.oldInvoice && typeof window.oldInvoice.amount_paid !== 'undefined') ? window.oldInvoice.amount_paid : 0,
                        (window.oldInvoice && typeof window.oldInvoice.total_amount !== 'undefined') ? window.oldInvoice.total_amount : 0,
                        (window.oldInvoice && typeof window.oldInvoice.payment_method !== 'undefined') ? window.oldInvoice.payment_method : null,
                        (window.oldInvoice && typeof window.oldInvoice.piutang_payment_status !== 'undefined') ? window.oldInvoice.piutang_payment_status : null
                );
            } catch (e) {
                // ignore
            }

        function resolveLockedPaymentMethod(visitationNameRaw) {
            if (!visitationNameRaw) return null;
            const v = visitationNameRaw.toString().trim().toLowerCase();
            if (!v) return null;

            // Match by contains to handle variations like "Asuransi InHealth"
            if (v.includes('inhealth')) return 'asuransi_inhealth';
            if (v.includes('bri') && v.includes('life')) return 'asuransi_brilife';
            if (v.includes('brilife')) return 'asuransi_brilife';
            if (v.includes('admedika')) return 'asuransi_admedika';
            if (v.includes('bca') && v.includes('life')) return 'asuransi_bcalife';
            if (v.includes('bcalife')) return 'asuransi_bcalife';
            return null;
        }

        function applyLockedPaymentMethodToSelect($select, lockedValue) {
            if (!$select || !$select.length) return;
            if (lockedValue) {
                $select.val(lockedValue);
                $select.prop('disabled', true);
            } else {
                $select.prop('disabled', false);
            }
        }

        function isUmumMetodeBayar(visitationNameRaw) {
            if (!visitationNameRaw) return false;
            try {
                const v = visitationNameRaw.toString().trim().toLowerCase();
                return v === 'umum' || v.includes('umum');
            } catch (e) {
                return false;
            }
        }

        function setInsuranceOptionsVisible($select, visible) {
            if (!$select || !$select.length) return;
            const $insuranceOptions = $select.find('option').filter(function() {
                const val = ($(this).attr('value') || '').toString();
                return val.startsWith('asuransi_');
            });

            $insuranceOptions.each(function() {
                // hide + disable so it can't be selected
                $(this).prop('hidden', !visible);
                $(this).prop('disabled', !visible);
            });

            // If current value is now hidden, reset to cash
            const currentVal = $select.val();
            if (!visible && currentVal && currentVal.toString().startsWith('asuransi_')) {
                $select.val('cash');
            }
        }

        const lockedPaymentMethod = resolveLockedPaymentMethod(window.visitationMetodeBayarName);
        const isUmumVisit = isUmumMetodeBayar(window.visitationMetodeBayarName);

        // If visit is Umum, hide all insurance options
        setInsuranceOptionsVisible($('#payment_method'), !isUmumVisit);

        // Keep hidden field aligned too
        applyLockedPaymentMethodToSelect($('#payment_method'), lockedPaymentMethod);
        
        // Load gudang data first (used by stock modal + mappings)
        const gudangLoadXhr = loadGudangData();
        if (gudangLoadXhr && typeof gudangLoadXhr.always === 'function') {
            gudangLoadXhr.always(function() {
                try {
                    if (window.__pageReadyGate) {
                        window.__pageReadyGate.gudangDone = true;
                        window.__pageReadyGate.hideOverlayIfReady();
                    }
                } catch (e) {}
            });
        } else {
            try {
                if (window.__pageReadyGate) {
                    window.__pageReadyGate.gudangDone = true;
                }
            } catch (e) {}
        }
        
        // Store all billing data (with changes) here
        let billingData = [];
        let deletedItems = [];
        let billingTableAutoRefreshIntervalId = null;
        let isManualTableUpdateInProgress = false;
        let isAutoRefreshInFlight = false;
        let lastAutoRefreshAt = 0;

        // When true, the next DataTable AJAX request asks backend for a lighter response.
        // Used only for periodic polling refresh.
        window.__billingLightRefresh = false;

        // Simple in-memory cache for stok per (obat_id + gudang_id)
        const stockCache = new Map();
        const STOCK_CACHE_TTL_MS = 8000; // keep slightly > refresh interval to avoid flicker

        @include('finance.billing.partials.create-script-stockinfo')
        
        // Function to collect gudang selections for invoice creation
        function collectGudangSelections() {
            const selections = {};
            
            $('.gudang-selector').each(function() {
                const itemId = $(this).data('item-id');
                const gudangId = $(this).val();
                if (itemId && gudangId) {
                    selections[itemId] = gudangId;
                }
            });

            // Also include selections stored in billingData (e.g. set by stock modal for tindakan)
            try {
                if (Array.isArray(billingData)) {
                    billingData.forEach(function(item) {
                        if (!item || !item.id) return;
                        if (selections[item.id]) return;
                        if (item.selected_gudang_id) {
                            selections[item.id] = item.selected_gudang_id;
                        }
                    });
                }
            } catch (e) {
                // ignore
            }
            
            return selections;
        }
        
        // Initialize DataTable
        const table = $('#billingTable').DataTable({
            processing: true,
            serverSide: hasBillingVisitation,
            // Rows need gudang data to render, so the first load is started once gudang data
            // has arrived (see below) instead of loading now and reloading again afterwards.
            deferLoading: hasBillingVisitation ? 0 : null,
            responsive: false, // Turn off responsive to avoid column collapsing
            scrollX: false,    // Disable horizontal scrolling
            autoWidth: false,  // Don't automatically calculate column widths
            paging: true,
            // Default to show all items on first load ("Semua")
            pageLength: -1,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
            stripeClasses: ['odd', 'even'], // Add zebra-striping
            ajax: hasBillingVisitation ? {
                url: billingDataUrl,
                type: "GET",
                data: function(d) {
                    try {
                        if (window.__billingLightRefresh) {
                            d.light = 1;
                        }
                    } catch (e) {
                        // ignore
                    }
                },
                dataSrc: function(json) {
                    // When invoice is locked (payment processed), backend serves snapshot rows from invoice items.
                    // Refresh billingData from response so totals and UI reflect frozen invoice data.
                    try {
                        if (json && (json.locked_invoice_items === 1 || json.locked_invoice_items === '1' || json.locked_invoice_items === true)) {
                            // Used by calculateTotals(): locked snapshot rows already include admin/ongkir as items.
                            window.__usingLockedInvoiceItems = true;
                            json.data = (json.data || []).map(function(item) {
                                if (!item) return item;
                                // Ensure raw numeric values exist
                                if (typeof item.harga_akhir_raw === 'undefined' && item.harga_akhir) {
                                    const hargaString = String(item.harga_akhir).replace(/Rp\s?/g, '').replace(/\./g, '');
                                    item.harga_akhir_raw = parseInt(hargaString) || 0;
                                }
                                if (typeof item.jumlah_raw === 'undefined' && item.jumlah) {
                                    const jumlahString = String(item.jumlah).replace(/Rp\s?/g, '').replace(/\./g, '');
                                    item.jumlah_raw = parseInt(jumlahString) || 0;
                                }
                                if (typeof item.diskon_raw === 'undefined') {
                                    item.diskon_raw = 0;
                                }
                                if (typeof item.qty === 'undefined') {
                                    item.qty = 1;
                                }
                                return item;
                            });

                            billingData = json.data;
                        }
                    } catch (e) {
                        // ignore
                    }

                    // Reset flag when not using locked invoice snapshot
                    try {
                        if (!(json && (json.locked_invoice_items === 1 || json.locked_invoice_items === '1' || json.locked_invoice_items === true))) {
                            window.__usingLockedInvoiceItems = false;
                        }
                    } catch (e) {
                        // ignore
                    }

                    // Update invoice-needs-update flag from backend so button can change without page refresh.
                    try {
                        if (typeof json.invoice_needs_update !== 'undefined') {
                            const backendInvoiceNeedsUpdate = (json.invoice_needs_update === true || json.invoice_needs_update === 1 || json.invoice_needs_update === '1');
                            if ((suppressNextInvoiceNeedsUpdateRefresh && !hasLocalBillingChanges()) || shouldSuppressBackendInvoiceNeedsUpdate(backendInvoiceNeedsUpdate)) {
                                invoiceNeedsUpdateServer = false;
                                suppressNextInvoiceNeedsUpdateRefresh = false;
                            } else {
                                invoiceNeedsUpdateServer = backendInvoiceNeedsUpdate;
                            }
                        }
                        renderInvoiceChanges(invoiceNeedsUpdateServer && !currentInvoiceIsPaid && !billingLocked ? json.invoice_changes : null);
                    } catch (e) {
                        // ignore
                    }

                    // Store the initial data
                    if (!billingData.length) {
                        // Process each item to ensure it has proper raw values
                        json.data = json.data.map(function(item) {
                            // Extract raw numeric values from formatted strings
                            if (!item.harga_akhir_raw) {
                                // Remove currency symbol and dot separators, then parse
                                const hargaString = item.harga_akhir.replace(/Rp\s?/g, '').replace(/\./g, '');
                                item.harga_akhir_raw = parseInt(hargaString) || 0;
                                
                                // Also ensure other raw values are set
                                if (!item.jumlah_raw) {
                                    const jumlahString = item.jumlah.replace(/Rp\s?/g, '').replace(/\./g, '');
                                    item.jumlah_raw = parseInt(jumlahString) || 0;
                                }
                            }
                            return item;
                        });
                        
                        billingData = json.data;
                    } else {
                        // Merge new data with existing data that has deletion flags
                        json.data = json.data.map(function(item) {
                            // Find matching item in our existing data
                            const existingItem = billingData.find(i => i.id === item.id);
                            
                            // If it exists and is marked as deleted, keep deleted flag
                            if (existingItem && existingItem.deleted) {
                                item.deleted = true;
                            }
                            
                            // If it exists and has edited values, keep those values
                            if (existingItem && existingItem.edited) {
                                item.jumlah_raw = existingItem.jumlah_raw;
                                item.diskon_raw = existingItem.diskon_raw;
                                item.diskon_type = existingItem.diskon_type;
                                item.harga_akhir_raw = existingItem.harga_akhir_raw;
                                item.jumlah = existingItem.jumlah;
                                item.diskon = existingItem.diskon;
                                item.harga_akhir = existingItem.harga_akhir;
                                item.edited = true;
                            } else if (!item.harga_akhir_raw) {
                                // Extract raw numeric values for new or unchanged items
                                const hargaString = item.harga_akhir.replace(/Rp\s?/g, '').replace(/\./g, '');
                                item.harga_akhir_raw = parseInt(hargaString) || 0;
                                
                                if (!item.jumlah_raw) {
                                    const jumlahString = item.jumlah.replace(/Rp\s?/g, '').replace(/\./g, '');
                                    item.jumlah_raw = parseInt(jumlahString) || 0;
                                }
                            }

                            // Preserve last-known stock hint and selected gudang when backend responds in light mode.
                            if (existingItem) {
                                if (typeof item.is_out_of_stock === 'undefined' && typeof existingItem.is_out_of_stock !== 'undefined') {
                                    item.is_out_of_stock = existingItem.is_out_of_stock;
                                }
                                if (typeof item.pakai_stok_ed === 'undefined' && typeof existingItem.pakai_stok_ed !== 'undefined') {
                                    item.pakai_stok_ed = existingItem.pakai_stok_ed;
                                }
                                if (typeof item.selected_gudang_id === 'undefined' && existingItem.selected_gudang_id) {
                                    item.selected_gudang_id = existingItem.selected_gudang_id;
                                }
                            }
                            
                            return item;
                        });
                        
                        // Update our billingData 
                        billingData = json.data;
                    }
                    
                    // Filter out deleted items from display
                    const visibleData = json.data.filter(item => !item.deleted);
                    
                    // Calculate totals after data is loaded
                    calculateTotals();

                    // Ensure primary action button reflects latest state
                    try {
                        if (currentInvoiceId && !currentInvoiceIsPaid && !billingLocked) {
                            if (invoiceNeedsUpdateServer || hasLocalBillingChanges()) {
                                clearInvoiceFingerprintSync();
                            } else {
                                markInvoiceFingerprintSynced();
                            }
                        }
                        updatePaymentActionButtons($('#payment_method').val() || 'piutang');
                    } catch (e) {
                        // ignore
                    }
                    
                    return visibleData;
                }
            } : null,
            columns: [
                { 
                    data: null, 
                    orderable: false,
                    searchable: false,
                    width: "5%",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'nama_item',
                    name: 'nama_item',
                    width: "18%",
                    render: function(data, type, row) {
                        if (type !== 'display') return data;
                        const label = escapeHtml(data || '-');

                        // Returned item (approved retur): keep the row, mark it with an icon + returned qty.
                        const returnedMap = (window.billingPage && window.billingPage.returnedQtyByInvoiceItem) || {};
                        const returnedQty = Number(row && row.id != null ? returnedMap[row.id] : 0) || 0;
                        const returnedHtml = returnedQty > 0
                            ? ' <span class="text-danger ml-1" title="Item ini diretur (' + returnedQty + ')">'
                                + '<i class="fas fa-undo-alt"></i> <small class="font-weight-bold">diretur ' + returnedQty + '</small></span>'
                            : '';

                        // Locked invoices use snapshot rows (invoice items). Do not offer stock link.
                        if (billingLocked) {
                            return '<span>' + label + '</span>' + returnedHtml;
                        }

                        const isOut = !!(row && (row.is_out_of_stock === true || row.is_out_of_stock === 1 || row.is_out_of_stock === '1'));
                        const isEd = !isOut && !!(row && (row.pakai_stok_ed === true || row.pakai_stok_ed === 1 || row.pakai_stok_ed === '1'));
                        const linkClass = 'stock-info-link text-decoration-none' + (isOut ? ' text-danger' : '');
                        const iconClass = 'stock-warning-icon' + (isOut ? '' : ' d-none');
                        const edClass = 'stock-ed-icon' + (isEd ? '' : ' d-none');
                        return (
                            '<a href="#" class="' + linkClass + '" data-id="' + row.id + '">' +
                                label +
                                ' <span class="' + iconClass + '" data-id="' + row.id + '" title="Stok tidak cukup">' +
                                    '<i class="fas fa-exclamation-triangle text-danger stock-warning-blink"></i>' +
                                '</span>' +
                                ' <span class="' + edClass + '" data-id="' + row.id + '" title="Stok layak pakai kurang: sebagian diambil dari batch yang sudah ED">' +
                                    '<i class="fas fa-calendar-times text-warning"></i> <small class="text-warning font-weight-bold">stok ED</small>' +
                                '</span>' +
                            '</a>'
                        );
                    }
                },
                { data: 'jumlah', name: 'jumlah', width: "8%" },
                { data: 'qty', name: 'qty', width: "5%" },
                { data: 'diskon', name: 'diskon', width: "8%" },
                { data: 'harga_akhir', name: 'harga_akhir', width: "8%",
                                  render: function(data, type, row) {
                                      const qty = row.qty ? Number(row.qty) : 1;

                                      // Prefer server-provided promo base when present
                                      if (typeof row.promo_price_base !== 'undefined' && row.promo_price_base && row.diskon_type === '%' && row.diskon_raw) {
                                          const base = Number(row.promo_price_base) || 0;
                                          const percent = Number(row.diskon_raw) || 0;
                                          const unitAfter = base - (base * (percent / 100));
                                          const totalAfter = unitAfter * qty;
                                          return 'Rp ' + formatCurrency(totalAfter);
                                      }

                                      // If server provided harga_akhir_raw (line total after discount), use it
                                      if (typeof row.harga_akhir_raw !== 'undefined' && !isNaN(row.harga_akhir_raw) && (!row.edited)) {
                                          const lineTotal = Number(row.harga_akhir_raw) || 0;
                                          return 'Rp ' + formatCurrency(lineTotal);
                                      }

                                      // Fallback calculation: compute discount from (unit * qty)
                                      const harga = (typeof row.jumlah_raw !== 'undefined' && !isNaN(row.jumlah_raw)) ? Number(row.jumlah_raw) : 0;
                                      const lineNoDisc = harga * qty;
                                      let lineAfter = lineNoDisc;
                                      if (row.diskon_raw && row.diskon_raw > 0) {
                                          if (row.diskon_type === '%') {
                                              lineAfter = lineNoDisc - (lineNoDisc * (row.diskon_raw / 100));
                                          } else {
                                              lineAfter = lineNoDisc - row.diskon_raw;
                                          }
                                      }
                                      lineAfter = Math.max(0, lineAfter);
                                      return 'Rp ' + formatCurrency(lineAfter);
                                  }
                                },
                { 
                    data: null,
                    width: "10%",
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        if (billingLocked) {
                            return '<span class="text-muted">-</span>';
                        }
                        const deleteBtnHtml = canDeleteBillingRow(row) ? `
                                <button class="btn btn-sm btn-outline-danger delete-btn"
                                    data-id="${row.id}"
                                    data-billable-type="${row.billable_type || ''}"
                                    data-row-index="${meta.row}">
                                    <i class="fas fa-trash"></i>
                                </button>
                        ` : '';
                        return `
                            <div class="d-flex justify-content-center">
                                <button class="btn btn-sm btn-outline-primary mr-1 edit-btn" 
                                    data-id="${row.id}" 
                                    data-row-index="${meta.row}"
                                    data-jumlah="${row.is_racikan ? row.racikan_total_price : row.jumlah_raw}" 
                                    data-diskon="${row.diskon_raw || ''}" 
                                    data-diskon_type="${row.diskon_type || ''}"
                                    data-qty="${row.qty || 1}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                ${deleteBtnHtml}
                            </div>
                        `;
                    }
                }
            ],
            columnDefs: [
                { width: "5%", targets: 0 },
                { width: "22%", targets: 1 },
                { width: "8%", targets: 2, className: 'text-right' }, // Right-align price column
                { width: "5%", targets: 3 },
                { width: "8%", targets: 4, className: 'text-right' }, // Right-align discount column
                { width: "8%", targets: 5, className: 'text-right' }, // Right-align total column
                { width: "10%", targets: 6 }
            ],
            language: {
                emptyTable: "Tidak ada item billing untuk kunjungan ini",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ item",
                search: "Cari:",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                },
                lengthMenu: "Tampilkan _MENU_ item"
            },
            drawCallback: function() {
                // Force table width to match parent container
                $(this).css('width', '100%');
                calculateTotals();

                // Background-check stock for visible rows and toggle warning icon
                try {
                    updateStockWarningsForVisibleRows();
                } catch (e) {
                    // ignore
                }
            }
        });

        function canReloadBillingTable() {
            try {
                if (!hasBillingVisitation || !billingDataUrl || !table) {
                    return false;
                }

                if (!table.ajax || typeof table.ajax.reload !== 'function') {
                    return false;
                }

                if (!table.settings || typeof table.settings !== 'function') {
                    return false;
                }

                const settings = table.settings();
                const firstSettings = settings && settings.length ? settings[0] : null;

                return !!(firstSettings && firstSettings.ajax);
            } catch (e) {
                return false;
            }
        }

        function reloadBillingTable(callback, resetPaging) {
            if (!canReloadBillingTable()) {
                if (typeof callback === 'function') {
                    callback();
                }
                return;
            }

            table.ajax.reload(callback || null, !!resetPaging);
        }

        const returnedItemsTable = $('#returnedItemsTable').DataTable({
            processing: false,
            serverSide: false,
            responsive: false,
            autoWidth: false,
            paging: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
            order: [[5, 'desc']],
            columnDefs: [
                {
                    targets: 0,
                    orderable: false,
                    searchable: false,
                    width: '5%',
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                { targets: 2, className: 'text-center' },
                { targets: 3, className: 'text-right' },
                { targets: 4, className: 'text-right' }
            ],
            language: {
                emptyTable: 'Belum ada item diretur untuk invoice ini',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ item retur',
                search: 'Cari:',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Selanjutnya',
                    previous: 'Sebelumnya'
                },
                lengthMenu: 'Tampilkan _MENU_ item retur'
            }
        });

        // Mark table as ready after first AJAX response (or error) so overlay can be hidden
        try {
            table.one('xhr.dt', function() {
                if (window.__pageReadyGate) {
                    window.__pageReadyGate.tableDone = true;
                    window.__pageReadyGate.hideOverlayIfReady();
                }
            });
            table.one('error.dt', function() {
                if (window.__pageReadyGate) {
                    window.__pageReadyGate.tableDone = true;
                    window.__pageReadyGate.hideOverlayIfReady();
                }
            });
        } catch (e) {
            if (window.__pageReadyGate) {
                window.__pageReadyGate.tableDone = true;
                window.__pageReadyGate.hideOverlayIfReady();
            }
        }

        // --- Stock warning icon logic (out-of-stock) ---
    let stockWarningServerHintsValid = true;
        const itemStockWarningCache = new Map(); // itemId -> { outOfStock, at }
        const ITEM_STOCK_WARN_TTL_MS = 8000;
        const stockWarningInFlight = new Set();

        const tindakanObatRowsCache = new Map(); // riwayatId -> { rows, suggestedGudangId, at }
        const TINDAKAN_ROWS_TTL_MS = 60000;

        // state: 'kurang' (or true) = not enough stok, 'ed' = enough only with expired batches, false = fine
        function setStockWarningIcon(itemId, state) {
            const shouldShow = state === true || state === 'kurang';
            $('#billingTable').find('.stock-ed-icon[data-id="' + itemId + '"]').toggleClass('d-none', state !== 'ed');
            const $el = $('#billingTable').find('.stock-warning-icon[data-id="' + itemId + '"]');
            if (!$el.length) return;
            const $link = $('#billingTable').find('.stock-info-link[data-id="' + itemId + '"]');
            if (shouldShow) $el.removeClass('d-none');
            else $el.addClass('d-none');

            if ($link.length) {
                if (shouldShow) $link.addClass('text-danger');
                else $link.removeClass('text-danger');
            }
        }

        function getRiwayatTindakanObatRowsCached(riwayatTindakanId) {
            const key = String(riwayatTindakanId);
            const cached = tindakanObatRowsCache.get(key);
            const now = Date.now();
            if (cached && cached.at && (now - cached.at) <= TINDAKAN_ROWS_TTL_MS) {
                return $.Deferred().resolve({ rows: cached.rows || [], suggestedGudangId: cached.suggestedGudangId || null }).promise();
            }

            return loadRiwayatTindakanObatRows(riwayatTindakanId)
                .then(function(resp) {
                    const rows = resp && resp.rows ? resp.rows : [];
                    const suggestedGudangId = resp && resp.suggestedGudangId ? resp.suggestedGudangId : null;
                    tindakanObatRowsCache.set(key, { rows: rows, suggestedGudangId: suggestedGudangId, at: Date.now() });
                    return { rows: rows, suggestedGudangId: suggestedGudangId };
                });
        }

        function getGroupedRiwayatTindakanObatRowsCached(riwayatTindakanIds) {
            const ids = (Array.isArray(riwayatTindakanIds) ? riwayatTindakanIds : [riwayatTindakanIds])
                .map(function(id) { return Number(id); })
                .filter(function(id) { return !isNaN(id); })
                .sort(function(a, b) { return a - b; });

            if (!ids.length) {
                return $.Deferred().resolve({ rows: [], suggestedGudangId: null }).promise();
            }

            if (ids.length === 1) {
                return getRiwayatTindakanObatRowsCached(ids[0]);
            }

            const key = 'group:' + ids.join(',');
            const cached = tindakanObatRowsCache.get(key);
            const now = Date.now();
            if (cached && cached.at && (now - cached.at) <= TINDAKAN_ROWS_TTL_MS) {
                return $.Deferred().resolve({ rows: cached.rows || [], suggestedGudangId: cached.suggestedGudangId || null }).promise();
            }

            const requests = ids.map(function(id) {
                return getRiwayatTindakanObatRowsCached(id);
            });

            return $.when.apply($, requests).then(function() {
                const responses = (requests.length === 1)
                    ? [arguments[0]]
                    : Array.prototype.slice.call(arguments);
                const mergedByObatId = new Map();
                let suggestedGudangId = null;

                responses.forEach(function(resp) {
                    const rows = resp && resp.rows ? resp.rows : [];
                    if (!suggestedGudangId && resp && resp.suggestedGudangId) {
                        suggestedGudangId = resp.suggestedGudangId;
                    }

                    rows.forEach(function(row) {
                        if (!row || !row.obatId) return;
                        const rowKey = String(row.obatId);
                        const existing = mergedByObatId.get(rowKey) || {
                            obatId: row.obatId,
                            name: row.name || ('Obat #' + row.obatId),
                            needed: 0
                        };
                        existing.needed += Number(row.needed) || 0;
                        mergedByObatId.set(rowKey, existing);
                    });
                });

                const merged = {
                    rows: Array.from(mergedByObatId.values()),
                    suggestedGudangId: suggestedGudangId || null
                };

                tindakanObatRowsCache.set(key, Object.assign({ at: Date.now() }, merged));
                return merged;
            }, function() {
                return { rows: [], suggestedGudangId: null };
            });
        }

        // 'kurang' / 'ed' / false for obat rows and their stok results (see loadStockTotal). Expired batches count;
        // payment takes them after the usable ones.
        function stockStateFor(rows, results) {
            let state = false;
            rows.forEach(function(r, idx) {
                if (state === 'kurang') return;
                const res = results[idx] || {};
                const usable = Number(res.total) || 0;
                const avail = usable + (Number(res.expiredQty) || 0);
                const needed = Number(r.needed) || 0;
                if (needed <= 0) return;
                if (avail < needed) state = 'kurang';
                else if (usable < needed) state = 'ed';
            });
            return state;
        }

        function isItemOutOfStock(itemId, item) {
            if (!itemId || !item) {
                return $.Deferred().resolve(false).promise();
            }

            // Only check tracked stock types (obat/racikan/tindakan)
            const isTindakan = item.billable_type === 'App\\Models\\ERM\\RiwayatTindakan' || item.billable_type === 'App\\Models\\ERM\\Tindakan';
            const isObat = item.billable_type === 'App\\Models\\ERM\\ResepFarmasi' || item.billable_type === 'App\\Models\\ERM\\Obat' || !!item.obat_id;
            const isRacikan = !!item.is_racikan;
            const isLab = isLabBillingItem(item);
            if (!isTindakan && !isObat && !isRacikan && !isLab) {
                return $.Deferred().resolve(false).promise();
            }

            let gudangId = getSelectedGudangIdForItem(itemId, item);
            if (!gudangId) {
                return $.Deferred().resolve(false).promise();
            }

            if (isLab) {
                return loadLabObatRows(item.id).then(function(resp) {
                    const labRows = resp && resp.rows ? resp.rows : [];
                    if (!item.selected_gudang_id && resp && resp.suggestedGudangId) {
                        gudangId = resp.suggestedGudangId;
                    }
                    if (!labRows.length) return false;

                    const requests = labRows.map(function(r) {
                        return loadStockTotal(r.obatId, gudangId);
                    });
                    return $.when.apply($, requests).then(function() {
                        const normalized = (requests.length === 1) ? [arguments[0]] : Array.prototype.slice.call(arguments);
                        return stockStateFor(labRows, normalized);
                    }, function() {
                        return false;
                    });
                });
            }

            const baseRows = buildObatRowsForStockModal(item);

            // Special-case tindakan: pull obat needs from pivot table
            if ((!baseRows || !baseRows.length) && item.billable_type === 'App\\Models\\ERM\\RiwayatTindakan') {
                const riwayatTindakanIds = getGroupedRiwayatTindakanIds(item);
                return getGroupedRiwayatTindakanObatRowsCached(riwayatTindakanIds)
                    .then(function(resp) {
                        const pivotRows = resp && resp.rows ? resp.rows : [];
                        const suggestedGudangId = resp && resp.suggestedGudangId ? resp.suggestedGudangId : null;

                        const explicitGudangFromItem = (item && item.selected_gudang_id) ? item.selected_gudang_id : null;
                        if (!explicitGudangFromItem && suggestedGudangId) {
                            gudangId = suggestedGudangId;
                            try { item.selected_gudang_id = gudangId; } catch (e) { }
                        }

                        if (!pivotRows || !pivotRows.length) return false;

                        const requests = pivotRows.map(function(r) {
                            return loadStockTotal(r.obatId, gudangId);
                        });

                        return $.when.apply($, requests)
                            .then(function() {
                                const args = Array.prototype.slice.call(arguments);
                                const normalized = (requests.length === 1) ? [arguments[0]] : args;
                                return stockStateFor(pivotRows, normalized);
                            }, function() {
                                return false;
                            });
                    });
            }

            if ((!baseRows || !baseRows.length) && item.billable_type === 'App\\Models\\ERM\\Tindakan') {
                const key = 'tindakan:' + String(item.billable_id || item.id || '');
                const cached = tindakanObatRowsCache.get(key);
                const now = Date.now();
                const qtyMultiplier = Math.max(1, parseFloat(item.qty) || 1);

                const consumeResponse = function(resp) {
                    const tindakanRows = ((resp && resp.rows) ? resp.rows : []).map(function(row) {
                        return Object.assign({}, row, { needed: (parseFloat(row.needed) || 0) * qtyMultiplier });
                    });
                    const suggestedGudangId = resp && resp.suggestedGudangId ? resp.suggestedGudangId : null;

                    const explicitGudangFromItem = (item && item.selected_gudang_id) ? item.selected_gudang_id : null;
                    if (!explicitGudangFromItem && suggestedGudangId) {
                        gudangId = suggestedGudangId;
                        try { item.selected_gudang_id = gudangId; } catch (e) { }
                    }

                    if (!tindakanRows.length) return false;

                    const requests = tindakanRows.map(function(r) {
                        return loadStockTotal(r.obatId, gudangId);
                    });

                    return $.when.apply($, requests)
                        .then(function() {
                            const args = Array.prototype.slice.call(arguments);
                            const normalized = (requests.length === 1) ? [arguments[0]] : args;
                            return stockStateFor(tindakanRows, normalized);
                        }, function() {
                            return false;
                        });
                };

                if (cached && cached.at && (now - cached.at) <= TINDAKAN_ROWS_TTL_MS) {
                    return consumeResponse({ rows: cached.rows || [], suggestedGudangId: cached.suggestedGudangId || null });
                }

                return loadTindakanObatRows(item.billable_id)
                    .then(function(resp) {
                        tindakanObatRowsCache.set(key, {
                            rows: resp && resp.rows ? resp.rows : [],
                            suggestedGudangId: resp && resp.suggestedGudangId ? resp.suggestedGudangId : null,
                            at: Date.now()
                        });
                        return consumeResponse(resp);
                    });
            }

            if (!baseRows || !baseRows.length) {
                return $.Deferred().resolve(false).promise();
            }

            const requests = baseRows.map(function(r) {
                return loadStockTotal(r.obatId, gudangId);
            });

            return $.when.apply($, requests)
                .then(function() {
                    const args = Array.prototype.slice.call(arguments);
                    const normalized = (requests.length === 1) ? [arguments[0]] : args;
                    return stockStateFor(baseRows, normalized);
                }, function() {
                    return false;
                });
        }

        function updateStockWarningsForVisibleRows() {
            if (!table) return;
            if (billingLocked) return;
            if (!Array.isArray(billingData) || !billingData.length) return;

            const visibleRows = table.rows({ page: 'current' }).data().toArray();
            const now = Date.now();

            visibleRows.forEach(function(row) {
                if (!row || !row.id) return;
                const itemId = row.id;
                const item = billingData.find(function(i) { return i && i.id == itemId; });
                if (!item) return;

                // Use server hint on initial render to avoid delayed icon appearance
                const hintVal = row.is_out_of_stock;
                const hasHint = (
                    hintVal === 0 || hintVal === 1 ||
                    hintVal === '0' || hintVal === '1' ||
                    hintVal === true || hintVal === false
                );
                if (stockWarningServerHintsValid && hasHint) {
                    const edVal = row.pakai_stok_ed;
                    const hinted = (hintVal === true || hintVal === 1 || hintVal === '1')
                        ? 'kurang'
                        : ((edVal === true || edVal === 1 || edVal === '1') ? 'ed' : false);
                    itemStockWarningCache.set(String(itemId), { outOfStock: hinted, at: Date.now() });
                    setStockWarningIcon(itemId, hinted);
                    return;
                }

                const cached = itemStockWarningCache.get(String(itemId));
                if (cached && cached.at && (now - cached.at) <= ITEM_STOCK_WARN_TTL_MS) {
                    setStockWarningIcon(itemId, cached.outOfStock || false);
                    return;
                }

                if (stockWarningInFlight.has(String(itemId))) return;
                stockWarningInFlight.add(String(itemId));

                isItemOutOfStock(itemId, item)
                    .then(function(out) {
                        itemStockWarningCache.set(String(itemId), { outOfStock: out || false, at: Date.now() });
                        setStockWarningIcon(itemId, out || false);
                    })
                    .always(function() {
                        stockWarningInFlight.delete(String(itemId));
                    });
            });
        }

        // Auto-refresh rincian billing every 5 seconds
        // - Pause while edit modal is open (avoid disrupting user edits)
        // - Skip during manual client-side redraws (updateTable) to prevent race conditions
        if (hasBillingVisitation) {
            billingTableAutoRefreshIntervalId = setInterval(function() {
                try {
                    if (document.hidden) return;
                    if (isManualTableUpdateInProgress) return;
                    if ($('#editModal').hasClass('show')) return;
                    if ($('#stockInfoModal').hasClass('show')) return;
                    if (isAutoRefreshInFlight) return;
                    // Avoid accidental bursts
                    const now = Date.now();
                    if (now - lastAutoRefreshAt < 4500) return;

                    if (table && table.ajax && typeof table.ajax.reload === 'function') {
                        isAutoRefreshInFlight = true;
                        lastAutoRefreshAt = now;

                        // Light refresh to reduce backend work during polling.
                        window.__billingLightRefresh = true;
                        // Safety: reset the flag in case the request errors and callback doesn't run.
                        setTimeout(function() { window.__billingLightRefresh = false; }, 8000);

                        reloadBillingTable(function() {
                            window.__billingLightRefresh = false;
                            isAutoRefreshInFlight = false;
                        }, false); // keep paging
                    }
                } catch (e) {
                    console.debug('Auto-refresh skipped:', e);
                    window.__billingLightRefresh = false;
                    isAutoRefreshInFlight = false;
                }
            }, 5000);
        }

        $(window).on('beforeunload', function() {
            if (billingTableAutoRefreshIntervalId) {
                clearInterval(billingTableAutoRefreshIntervalId);
                billingTableAutoRefreshIntervalId = null;
            }
        });
        
        // Fix for action column - ensure the table fits its container
        $(window).resize(function() {
            table.columns.adjust();
        });
        
        // Event handler for gudang selector changes
        $(document).on('change', '.gudang-selector', function() {
            const itemId = $(this).data('item-id');
            const selectedGudangId = $(this).val();
            const rowIndex = $(this).data('row-index');
            
            // Update the billingData with selected gudang
            if (billingData[rowIndex]) {
                billingData[rowIndex].selected_gudang_id = selectedGudangId;
            }

            // After changing gudang, server hints may be stale; force recalculation
            stockWarningServerHintsValid = false;
            try { itemStockWarningCache.delete(String(itemId)); } catch (e) {}
            
            console.log('Gudang selection updated for item', itemId, 'to gudang', selectedGudangId);
        });

        // Click item name -> open modal and load stok tersedia
        $(document).on('click', '.stock-info-link', function(e) {
            e.preventDefault();
            const itemId = $(this).data('id');
            const item = billingData.find(i => i.id == itemId);

            window.ensureStockInfoModalLoaded()
                .done(function() {
                    openStockInfoModalForItem(itemId, item);
                })
                .fail(function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'Gagal memuat tampilan modal stok. Silakan coba lagi.',
                        icon: 'error'
                    });
                });
        });
        
        // First (and only) initial table load: start it as soon as the gudang request finishes
        // (success or error), so billing rows are fetched and rendered once instead of twice.
        if (hasBillingVisitation) {
            const startInitialTableLoad = function() {
                reloadBillingTable(null, false);
            };
            if (gudangLoadXhr && typeof gudangLoadXhr.always === 'function') {
                gudangLoadXhr.always(startInitialTableLoad);
            } else {
                startInitialTableLoad();
            }
        }
        
        // Fix: Directly attach event handlers using document delegation
        $(document).on('click', '.edit-btn', function() {
            if (billingLocked) {
                Swal.fire({
                    title: 'Tidak Bisa Diedit',
                    text: 'Billing sudah diproses pembayaran. Setelah pembayaran, stok dikurangi dan billing tidak dapat diedit.',
                    icon: 'info'
                });
                return;
            }
            const id = $(this).data('id');
            const rowIndex = $(this).data('row-index');
            const jumlah = $(this).data('jumlah');
            const diskon = $(this).data('diskon');
            const diskon_type = $(this).data('diskon_type');
            const qty = $(this).data('qty');

            // Use billingData as source-of-truth (data-* attributes can be formatted/localized)
            const currentItem = (Array.isArray(billingData) ? billingData.find(i => i && i.id == id) : null);
            const diskonRaw = (currentItem && typeof currentItem.diskon_raw !== 'undefined') ? currentItem.diskon_raw : diskon;
            const diskonTypeRaw = (currentItem && typeof currentItem.diskon_type !== 'undefined') ? currentItem.diskon_type : diskon_type;
            const isGroupedExistingRow = isGroupedExistingBillingRow(currentItem);

            // Parse localized numeric strings like "10.000" or "10000,00"
            function parseNumericValue(value) {
                if (value === null || typeof value === 'undefined' || value === '') return 0;
                if (typeof value === 'number') return isNaN(value) ? 0 : value;
                let s = String(value).trim();
                s = s.replace(/[^0-9,.-]/g, '');
                if (s.includes(',') && s.includes('.')) {
                    // Assume '.' thousands and ',' decimals
                    s = s.replace(/\./g, '').replace(',', '.');
                } else if (s.includes(',')) {
                    s = s.replace(',', '.');
                }
                const n = parseFloat(s);
                return isNaN(n) ? 0 : n;
            }

            // If diskon_type is empty but discount exists, default to nominal
            const diskonValue = parseNumericValue(diskonRaw);
            const normalizedDiskonType = (!diskonTypeRaw && diskonValue > 0) ? 'nominal' : (diskonTypeRaw || '');

            $('#edit_id').val(id);
            $('#edit_row_index').val(rowIndex);
            $('#jumlah').val(jumlah);
            $('#diskon').val(diskonRaw);
            $('#diskon_type').val(normalizedDiskonType).trigger('change');
            $('#edit_qty').val(qty);
            $('#edit_qty').prop('disabled', $('#edit_qty').prop('disabled') || (isGroupedExistingRow && !isEventBilling));

            // Extra safety: if diskon already filled and type is empty, flip it to nominal
            if (diskonValue > 0 && !$('#diskon_type').val()) {
                $('#diskon_type').val('nominal').trigger('change');
            }

            // Debug: Show harga before edit
            // console.log('[DEBUG] Harga before edit:', jumlah);
            $('#editModal').modal('show');
        });

        // Edit modal UX safety: if user inputs diskon but type is still "Tidak Ada",
        // assume nominal (Rp) to avoid silently ignoring the discount.
        $(document).on('input change', '#diskon', function() {
            const diskonValue = Number($(this).val() || 0);
            const currentType = $('#diskon_type').val();
            if (diskonValue > 0 && !currentType) {
                $('#diskon_type').val('nominal').trigger('change');
            }
        });

        const editQtyInitiallyDisabled = $('#edit_qty').prop('disabled');

        $('#editModal').on('hidden.bs.modal', function() {
            $('#edit_qty').prop('disabled', editQtyInitiallyDisabled);
        });
        
        // Fix: Use document delegation for delete button
        $(document).on('click', '.delete-btn', function() {
            const id = $(this).data('id');
            const currentItem = (Array.isArray(billingData) ? billingData.find(function(item) { return item && item.id == id; }) : null);
            const canDeleteThisRow = canDeleteBillingRow(currentItem || { billable_type: $(this).data('billable-type') });

            if (!canDeleteThisRow) {
                Swal.fire({
                    title: 'Tidak Bisa Dihapus',
                    text: 'Anda tidak memiliki akses untuk menghapus item billing.',
                    icon: 'info'
                });
                return;
            }
            if (billingLocked) {
                Swal.fire({
                    title: 'Tidak Bisa Dihapus',
                    text: 'Billing sudah diproses pembayaran. Setelah pembayaran, stok dikurangi dan billing tidak dapat diedit.',
                    icon: 'info'
                });
                return;
            }
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: 'Apakah Anda yakin ingin menghapus item ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.value) {
                    try {
                        // console.log('Deleting item with id:', id);
                        const idx = billingData.findIndex(item => item.id == id);
                        if (idx !== -1) {
                            billingData[idx].deleted = true;
                            getExistingBillingIdsForItem(billingData[idx]).forEach(function(existingId) {
                                if (!deletedItems.includes(existingId)) {
                                    deletedItems.push(existingId);
                                }
                            });
                            try {
                                if (currentInvoiceId && !currentInvoiceIsPaid && !billingLocked) {
                                    invoiceNeedsUpdateServer = true;
                                    clearInvoiceFingerprintSync();
                                    updatePaymentActionButtons($('#payment_method').val() || 'piutang');
                                }
                            } catch (e) {
                                // ignore
                            }
                            updateTable();
                            calculateTotals();

                            // Persist deletion immediately
                            try {
                                persistBillingSilently();
                            } catch (e) {
                                // ignore
                            }
                            // console.log('Item deleted successfully');
                            Swal.fire({
                                title: 'Berhasil!',
                                text: 'Item berhasil dihapus.',
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch(e) {
                        console.error('Error deleting row:', e);
                        Swal.fire({
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat menghapus item: ' + e.message,
                            icon: 'error'
                        });
                    }
                }
            });
        });
        
        // Save changes button in modal
        $('#saveChangesBtn').on('click', function(e) {
            e.preventDefault();
            const id = $('#edit_id').val();
            const jumlah = $('#jumlah').val();
            const diskon = $('#diskon').val();
            const diskon_type = $('#diskon_type').val();
            const qty = $('#edit_qty').val();

            // A percentage discount can't be above 100% (it used to be saved and printed as a discount
            // larger than the price). The server clamps it too; tell the cashier here first.
            const diskonNum = parseFloat(diskon) || 0;
            if (diskonNum < 0 || (diskon_type === '%' && diskonNum > 100)) {
                Swal.fire({ icon: 'warning', title: 'Diskon tidak valid', text: 'Diskon persen harus antara 0 dan 100%.' });
                return;
            }

            applyEditModalChangesToBillingData(id, jumlah, diskon, diskon_type, qty);
            $('#editModal').modal('hide');

            // Item amounts changed; server hints are no longer authoritative
            stockWarningServerHintsValid = false;
            try { itemStockWarningCache.delete(String(id)); } catch (e) {}
            // Debug: Show harga after edit
            // console.log('[DEBUG] Harga after edit:', jumlah);
            updateTable();
            calculateTotals();

            // Persist billing change immediately so diskon/harga won't revert on refresh.
            persistBillingSilently();

            // Debug: Show total for this item in DataTable
            setTimeout(function() {
                const item = billingData.find(item => item.id == id);
                if (item) {
                    const total = item.harga_akhir_raw;
                    // console.log('[DEBUG] Total in DataTable for item', id, ':', total);
                }
            }, 200);
        });
        
        // Function to update the table with all billingData (for add/edit/delete)
        function updateTable() {
    isManualTableUpdateInProgress = true;

    // Temporarily disable Ajax source & server-side processing
    const settings = table.settings()[0];
    const previousServerSide = settings.oFeatures.bServerSide;
    const previousAjax = settings.ajax;
    settings.oFeatures.bServerSide = false;
    settings.ajax = null;

    // Only show non-deleted items
    const currentData = billingData.filter(item => !item.deleted);
    table.clear().rows.add(currentData).draw();

    // Restore server-side settings AFTER drawing is complete
    setTimeout(function() {
        settings.oFeatures.bServerSide = previousServerSide;
        settings.ajax = previousAjax;
        table.columns.adjust();
        isManualTableUpdateInProgress = false;

        // Immediately reflect local billing changes in the primary action button
        try {
            updatePaymentActionButtons($('#payment_method').val() || 'piutang');
        } catch (e) {
            // ignore
        }
    }, 100);
}

        function parseNumberFlexible(value) {
            if (value === null || typeof value === 'undefined' || value === '') return 0;
            if (typeof value === 'number') return isNaN(value) ? 0 : value;
            let s = String(value).trim();
            if (!s) return 0;
            s = s.replace(/[^0-9,.-]/g, '');
            if (s.includes(',') && s.includes('.')) {
                // Assume '.' thousands and ',' decimals
                s = s.replace(/\./g, '').replace(',', '.');
            } else if (s.includes(',')) {
                // Assume ',' decimals
                s = s.replace(',', '.');
            }
            const n = parseFloat(s);
            return isNaN(n) ? 0 : n;
        }

        function normalizeDiskonType(diskonValue, diskonType) {
            const disc = parseNumberFlexible(diskonValue);
            const t = (diskonType || '').toString().trim();
            if (disc > 0 && !t) return 'nominal';
            return t;
        }

        function computeLineTotalAfterDiscount(jumlah, qty, diskonValue, diskonType) {
            const unit = parseNumberFlexible(jumlah);
            const q = Math.max(1, parseInt(qty, 10) || 1);
            const disc = Math.max(0, parseNumberFlexible(diskonValue));
            const t = (diskonType || '').toString().trim();

            const lineNoDisc = unit * q;
            let lineAfter = lineNoDisc;
            if (disc > 0) {
                if (t === '%') {
                    lineAfter = lineNoDisc - (lineNoDisc * (disc / 100));
                } else {
                    lineAfter = lineNoDisc - disc;
                }
            }
            return Math.max(0, lineAfter);
        }

        function formatDiskonDisplay(diskonValue, diskonType) {
            const disc = parseNumberFlexible(diskonValue);
            const t = (diskonType || '').toString().trim();
            if (!disc || disc <= 0) return '-';
            if (t === '%') return disc + '%';
            return 'Rp ' + formatCurrency(disc);
        }

        function applyEditModalChangesToBillingData(id, jumlah, diskonValue, diskonType, qty) {
            const idx = (Array.isArray(billingData) ? billingData : []).findIndex(function(item){ return item && item.id == id; });
            if (idx === -1) return false;

            const jumlahNum = parseNumberFlexible(jumlah);
            const qtyNum = Math.max(1, parseInt(qty, 10) || 1);
            const diskonNum = Math.max(0, parseNumberFlexible(diskonValue));
            const typeNorm = normalizeDiskonType(diskonNum, diskonType);
            const lineAfter = computeLineTotalAfterDiscount(jumlahNum, qtyNum, diskonNum, typeNorm);

            billingData[idx].jumlah_raw = jumlahNum;
            billingData[idx].diskon_raw = diskonNum;
            billingData[idx].diskon_type = typeNorm;
            billingData[idx].qty = qtyNum;

            billingData[idx].jumlah = 'Rp ' + formatCurrency(jumlahNum);
            billingData[idx].diskon = formatDiskonDisplay(diskonNum, typeNorm);
            billingData[idx].harga_akhir_raw = lineAfter;
            billingData[idx].harga_akhir = 'Rp ' + formatCurrency(lineAfter);
            billingData[idx].edited = true;

            if (billingData[idx].is_racikan) {
                billingData[idx].is_racikan = 1;
                // UI uses harga field as racikan_total_price
                billingData[idx].racikan_total_price = jumlahNum;
                // keep racikan_ke if present
                if (typeof billingData[idx].racikan_ke !== 'undefined' && billingData[idx].racikan_ke !== null) {
                    billingData[idx].racikan_ke = billingData[idx].racikan_ke;
                }
            }

            return true;
        }

        function persistBillingSilently() {
            try {
                saveBillingNowAndRefresh({ silent: true });
            } catch (e) {
                // ignore
            }
        }
        
        // Helper function for formatting currency (removes unnecessary 0s)
        function formatCurrency(value) {
            // Round to 2 decimal places
            let rounded = Math.round(value * 100) / 100;
            // If it's a whole number, don't show decimals
            if (rounded === Math.floor(rounded)) {
                return rounded.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }
            // Otherwise format with up to 2 decimals
            return rounded.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }
        
        // Helper to parse harga string with comma/dot
        function parseHarga(hargaStr) {
            // console.log('parseHarga input:', hargaStr, 'type:', typeof hargaStr);
            
            if (typeof hargaStr === 'number') {
                // console.log('parseHarga returning number:', hargaStr);
                return hargaStr;
            }
            
            if (typeof hargaStr === 'string') {
                // Handle different formats:
                // "150000.00" -> 150000
                // "150.000,00" -> 150000 (European format)
                // "150,000.00" -> 150000 (US format)
                // "150000" -> 150000
                
                let cleaned = hargaStr.trim();
                // Strip currency text and any non-numeric chars except separators.
                // This allows inputs like: "Rp 1.350.000,00" or "1.350.000".
                cleaned = cleaned.replace(/[^0-9.,\-]/g, '');
                
                // Check if it's in format like "150000.00" (decimal with dot, no thousand separators)
                if (/^\d+\.\d{1,2}$/.test(cleaned)) {
                    const result = parseFloat(cleaned);
                    // console.log('parseHarga decimal format:', hargaStr, '->', result);
                    return result;
                }
                
                // Check if it's in format like "150.000,00" (European: dots for thousands, comma for decimal)
                if (/^\d{1,3}(\.\d{3})*,\d{1,2}$/.test(cleaned)) {
                    cleaned = cleaned.replace(/\./g, '').replace(',', '.');
                    const result = parseFloat(cleaned);
                    // console.log('parseHarga European format:', hargaStr, '->', cleaned, '->', result);
                    return result;
                }
                
                // Check if it's in format like "150,000.00" (US: commas for thousands, dot for decimal)
                if (/^\d{1,3}(,\d{3})*\.\d{1,2}$/.test(cleaned)) {
                    cleaned = cleaned.replace(/,/g, '');
                    const result = parseFloat(cleaned);
                    // console.log('parseHarga US format:', hargaStr, '->', cleaned, '->', result);
                    return result;
                }
                
                // Handle plain numbers (no decimal)
                if (/^\d+$/.test(cleaned)) {
                    const result = parseInt(cleaned);
                    // console.log('parseHarga plain number:', hargaStr, '->', result);
                    return result;
                }
                
                // Handle Indonesian format (dots for thousands, no decimal or comma for decimal)
                if (/^\d{1,3}(\.\d{3})*$/.test(cleaned)) {
                    cleaned = cleaned.replace(/\./g, '');
                    const result = parseInt(cleaned);
                    // console.log('parseHarga Indonesian thousands:', hargaStr, '->', cleaned, '->', result);
                    return result;
                }
                
                // Fallback: try to parse as float
                const result = parseFloat(cleaned);
                // console.log('parseHarga fallback:', hargaStr, '->', result);
                return isNaN(result) ? 0 : result;
            }
            
            // console.log('parseHarga returning 0 for:', hargaStr);
            return 0;
        }

        // Add selected Racikan to billingData (example, adapt as needed)
        function addRacikanToBillingData(data) {
            // data.harga should be the unit price, data.qty the quantity, or adapt as needed
            const harga = parseHarga(data.harga);
            const qty = parseInt(data.qty) || 1;
            
            // Always use 'Obat Racikan' as the name for consistency
            const racikanName = 'Obat Racikan';
                
            // Build the description with the list of medications
            let description = '';
            if (data.obat_list && Array.isArray(data.obat_list)) {
                description = data.obat_list.map(obat => `- ${obat}`).join('<br>');
            } else if (data.deskripsi) {
                description = data.deskripsi;
            }
            
            billingData.push({
                id: 'racikan-' + (data.id || Date.now()),
                billable_id: data.id,
                billable_type: 'App\\Models\\ERM\\ResepFarmasi',
                nama_item: racikanName,
                jumlah: 'Rp ' + formatCurrency(harga),
                qty: qty,
                diskon: 0,
                diskon_type: 'nominal',
                harga_akhir: 'Rp ' + formatCurrency(harga * qty),
                harga_akhir_raw: harga * qty,
                deleted: false,
                deskripsi: description,
                is_racikan: true,
                racikan_ke: data.racikan_ke || 0,
                racikan_obat_list: data.obat_list || []
            });
            updateTable();
            calculateTotals();
        }

        function mergeManualTindakanBillingRow(data) {
            const tindakanId = data && typeof data.id !== 'undefined' ? String(data.id) : '';
            if (!tindakanId) return false;

            const harga = parseHarga(data.harga);
            const qtyToAdd = Math.max(1, parseInt(data.qty, 10) || 1);
            const existingIndex = (Array.isArray(billingData) ? billingData : []).findIndex(function(item) {
                if (!item || item.deleted) return false;
                return String(item.billable_type || '') === 'App\\Models\\ERM\\Tindakan'
                    && String(item.billable_id || '') === tindakanId
                    && parseNumberFlexible(item.jumlah_raw) === harga
                    && Math.max(0, parseNumberFlexible(item.diskon_raw)) === 0
                    && normalizeDiskonType(item.diskon_raw, item.diskon_type) === 'nominal'
                    && String(item.deskripsi || '') === '';
            });

            if (existingIndex === -1) return false;

            const existingItem = billingData[existingIndex];
            const nextQty = Math.max(1, parseInt(existingItem.qty, 10) || 1) + qtyToAdd;
            const nextLineTotal = computeLineTotalAfterDiscount(harga, nextQty, existingItem.diskon_raw || 0, existingItem.diskon_type || 'nominal');

            existingItem.qty = nextQty;
            existingItem.jumlah_raw = harga;
            existingItem.jumlah = 'Rp ' + formatCurrency(harga);
            existingItem.harga_akhir_raw = nextLineTotal;
            existingItem.harga_akhir = 'Rp ' + formatCurrency(nextLineTotal);
            existingItem.edited = true;

            billingData[existingIndex] = existingItem;
            return true;
        }

        function billingItemMatchesKonsultasiReplacement(item) {
            if (!item) return false;
            if (!isKonsultasiBillingType(item.billable_type)) return false;
            const itemName = (item.nama_item || item.name || '').toString().trim().toLowerCase();
            return itemName.includes('konsultasi');
        }

        function pushDeletedBillingIdIfNeeded(itemId) {
            const numericId = Number(itemId);
            if (isNaN(numericId)) return;
            if (deletedItems.includes(numericId)) return;
            deletedItems.push(numericId);
        }

        function replaceExistingKonsultasiNamedItems() {
            let replacedCount = 0;

            (Array.isArray(billingData) ? billingData : []).forEach(function(item) {
                if (!item || item.deleted) return;
                if (!billingItemMatchesKonsultasiReplacement(item)) return;

                item.deleted = true;
                pushDeletedBillingIdIfNeeded(item.id);
                replacedCount += 1;
            });

            return replacedCount;
        }
        
        // Calculate totals for the bottom section
        // --- Kode promo (e-voucher): held by the visit on the server; its discounts come with the billing rows of the
        // items listed in the promo. Here: show the code, and warn when it takes nothing off. ---
        function showVoucher() {
            const v = window.billingPage.voucher;
            const locked = !!(billingLocked || currentInvoiceIsPaid);
            $('#kodePromoBox').toggle(!!v || (hasBillingVisitation && !locked));
            $('#kodePromoForm').toggle(!v);
            $('#kodePromoTerpakai').toggle(!!v);
            $('#kodePromoLepas').toggle(!locked);
            if (!v) return;
            $('#kodePromoKode').text(v.kode);
            $('#kodePromoInfo').text(v.promo + ' · ' + v.keterangan);
            $('#kodePromoCatatan').hide();
            if (locked) return;

            const rows = billingData.filter(function (it) { return it && !it.deleted; });
            if (rows.some(function (it) { return Number(it.promo_id) === v.promo_id && parseNumberFlexible(it.diskon_raw) > 0; })) return;
            const terdaftar = rows.some(function (it) { return Number(it.item_kode) === 1; });
            $('#kodePromoCatatan').text(terdaftar
                ? 'Item promo ini sudah mendapat diskon lain yang sama atau lebih besar, jadi kode ini tidak menambah potongan.'
                : 'Item promo ini tidak ada di list billing, jadi belum ada potongan. Berlaku untuk: ' + v.item.join(', ') + '.').show();
        }

        function kirimKodePromo(method, data, onError) {
            const $btn = $('#kodePromoPakai, #kodePromoLepas').prop('disabled', true);
            $.ajax({
                url: "{{ $billingUrls['kodePromo'] }}",
                type: 'POST',
                data: Object.assign({ _token: "{{ csrf_token() }}", _method: method, visitation_id: window.billingPage.visitationId }, data)
            }).done(function (res) {
                window.billingPage.voucher = res.voucher;
                $('#kode_promo').val('');
                billingData = [];
                deletedItems = [];
                window.__billingLightRefresh = false;
                reloadBillingTable(null, false);
            }).fail(function (xhr) {
                const res = xhr.responseJSON || {};
                const first = res.errors ? Object.values(res.errors)[0][0] : null;
                onError(xhr.status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.' : (first || res.message || 'Kode promo gagal diproses. Coba lagi.'));
            }).always(function () { $btn.prop('disabled', false); });
        }

        $('#kodePromoForm').on('submit', function (e) {
            e.preventDefault();
            const kode = $('#kode_promo').val().trim();
            if (!kode) { $('#kodePromoError').text('Isi kode promonya dulu.'); $('#kode_promo').focus(); return; }
            $('#kodePromoError').text('');
            kirimKodePromo('POST', { kode: kode }, function (msg) { $('#kodePromoError').text(msg); $('#kode_promo').focus().select(); });
        });
        $('#kode_promo').on('input', function () { $('#kodePromoError').text(''); });
        $('#kodePromoLepas').on('click', function () {
            kirimKodePromo('DELETE', {}, function (msg) { Swal.fire({ icon: 'error', title: 'Kode promo gagal dilepas', text: msg }); });
        });

        function calculateTotals() {
            // console.log('Current billingData for totals:', billingData);
            let subtotal = 0;
            // Sum up all line totals (harga_akhir_raw) from non-deleted items
            billingData.forEach(function(item) {
                if (!item.deleted && !isNaN(item.harga_akhir_raw) && item.harga_akhir_raw > 0) {
                    subtotal += parseFloat(item.harga_akhir_raw);
                }
            });
            // Display subtotal
            $('#subtotal').text('Rp ' + formatCurrency(subtotal));
            showVoucher();
            // Calculate global discount
            const globalDiscount = parseFloat($('#global_discount').val() || 0);
            const globalDiscountType = $('#global_discount_type').val();
            let discountAmount = 0;
            if (globalDiscount > 0) {
                if (globalDiscountType === '%') {
                    discountAmount = subtotal * (globalDiscount / 100);
                } else {
                    discountAmount = globalDiscount;
                }
            }
            // Display discount amount
            $('#global_discount_amount').text('- Rp ' + formatCurrency(discountAmount));
            // Calculate tax
            const taxPercentage = parseFloat($('#tax_percentage').val() || 0);
            const afterDiscount = subtotal - discountAmount;
            const taxAmount = afterDiscount * (taxPercentage / 100);
            // Display tax amount
            $('#tax_amount').text('+ Rp ' + formatCurrency(taxAmount));
            // Get admin fee and shipping fee
            // IMPORTANT: After pembayaran lunas, DataTable uses locked invoice snapshot rows which already
            // contain admin/ongkir as line items. Do not add them again from the header inputs.
            const usingLockedItems = !!(window.__usingLockedInvoiceItems || billingLocked);
            const adminFee = usingLockedItems ? 0 : parseFloat($('#admin_fee').val() || 0);
            const shippingFee = usingLockedItems ? 0 : parseFloat($('#shipping_fee').val() || 0);
            // Calculate and display grand total
            const grandTotal = afterDiscount + taxAmount + adminFee + shippingFee;
            // integer ceil versions to align with backend (always round up)
            const grandTotalInt = Math.ceil(grandTotal);
            $('#grand_total').text('Rp ' + formatCurrency(grandTotalInt));

            // Calculate change amount using integer ceil values to match displayed total
            const amountPaid = parseHarga($('#amount_paid').val() || 0);
            const amountPaidInt = Math.ceil(amountPaid);
            const changeAmount = Math.max(0, amountPaidInt - grandTotalInt);
            const shortageAmount = Math.max(0, grandTotalInt - amountPaidInt);
            $('#change_amount').text('Rp ' + formatCurrency(changeAmount));
            // Update shortage display (kekurangan)
            if (shortageAmount > 0) {
                $('#shortage_amount').text('Rp ' + formatCurrency(shortageAmount)).show();
                $('#shortage_label').show();
            } else {
                $('#shortage_amount').hide();
                $('#shortage_label').hide();
            }
            
            // Store these values for later use when saving/creating invoice
            window.billingTotals = {
                subtotal: subtotal,
                discountAmount: discountAmount,
                discountType: globalDiscountType,
                discountValue: globalDiscount,
                taxPercentage: taxPercentage,
                taxAmount: taxAmount,
                adminFee: adminFee,
                shippingFee: shippingFee,
                transactionType: $('#transaction_type').val() || 'Patient',
                grandTotal: grandTotal,
                // integer-rounded rupiah values to avoid mismatch when frontend strips decimals
                // use Math.ceil to always round up so payment value will never be under the actual price
                grandTotalInt: grandTotalInt,
                amountPaid: amountPaid,
                amountPaidInt: amountPaidInt,
                changeAmount: changeAmount,
                shortageAmount: shortageAmount,
                paymentMethod: $('#payment_method').val()
            };

            // Keep primary action button in sync without requiring page refresh
            try {
                updatePaymentActionButtons($('#payment_method').val() || 'piutang');
            } catch (e) {
                // ignore
            }

            // Layar Pelanggan: mirror the bill on the patient's tablet
            try {
                if (window.layarPelanggan) {
                    window.layarPelanggan.onTotals({
                        items: billingData.filter(function (it) { return it && !it.deleted; }).map(function (it) {
                            const d = it.diskon;
                            const isNum = d !== null && d !== undefined && d !== '' && !isNaN(Number(d));
                            const diskon = isNum ? formatDiskonDisplay(d, normalizeDiskonType(d, it.diskon_type)) : String(d || '-');
                            return {
                                nama: $('<div>').html(String(it.nama_item || '-')).text(),
                                qty: parseNumberFlexible(it.qty || 1),
                                harga: parseNumberFlexible(it.jumlah_raw || 0),
                                diskon: diskon === '-' ? '' : diskon,
                                total: parseFloat(it.harga_akhir_raw) || 0
                            };
                        }),
                        totals: {
                            subtotal: subtotal,
                            diskon: discountAmount,
                            pajak: taxAmount,
                            admin: adminFee,
                            ongkir: shippingFee,
                            grand_total: grandTotalInt
                        }
                    });
                }
            } catch (e) {
                // never block billing because of the customer display
            }
        }
        
        // Event listeners for total calculation inputs
        $('#global_discount, #global_discount_type, #tax_percentage, #admin_fee, #shipping_fee, #payment_method, #transaction_type').on('change input', function() {
            calculateTotals();
        });

        // Handle amount_paid input separately: parse/ceil on blur and recalc
        $('#amount_paid').on('change input', function() {
            // live updates while typing
            calculateTotals();
        }).on('blur', function() {
            // On blur, normalize: parse, ceil, and format for display
            const raw = $(this).val();
            const parsed = parseHarga(raw);
            const ceilVal = Math.ceil(parsed);
            // formatCurrency returns e.g. '257.000' for integers; append ',00' to match user's style
            $(this).val(formatCurrency(ceilVal) + ',00');
            calculateTotals();
        });
        
        // Save all changes button
$('#saveAllChangesBtn').on('click', function() {
    Swal.fire({
        title: 'Konfirmasi Simpan',
        text: 'Simpan semua perubahan billing?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Simpan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.value) {
            // Force the visitation ID to be treated as a string
            const correctVisitationId = window.billingPage && window.billingPage.visitationId ? window.billingPage.visitationId : null;
            if (!correctVisitationId) {
                Swal.fire({ title: 'Info', text: 'Buat data pasien event terlebih dahulu.', icon: 'info' });
                return;
            }
            
            // console.log('=== SAVE BILLING DEBUG START ===');
            // console.log('All billingData:', billingData);
            // console.log('Visitation ID being sent:', correctVisitationId);
            // console.log('Type of visitation ID:', typeof correctVisitationId);
            
            // Categorize items
            const editedItems = billingData.filter(item => item.edited && !item.deleted);
            const newItems = billingData.filter(item => 
                !item.edited && 
                !item.deleted && 
                (item.id.toString().startsWith('tindakan-') || 
                 item.id.toString().startsWith('lab-') || 
                 item.id.toString().startsWith('konsultasi-') ||
                 item.id.toString().startsWith('obat-') ||
                 item.id.toString().startsWith('racikan-'))
            );
            
            // console.log('Edited items:', editedItems);
            // console.log('New items:', newItems);
            // console.log('Deleted items:', deletedItems);
            // console.log('=== SAVE BILLING DEBUG END ===');
            
            const requestData = {
                _token: "{{ csrf_token() }}",
                visitation_id: correctVisitationId,
                edited_items: editedItems,
                new_items: newItems,
                deleted_items: deletedItems,
                totals: window.billingTotals
            };
            
            // console.log('Request data being sent:', requestData);
            
            // Show loading
            Swal.fire({
                title: 'Menyimpan...',
                text: 'Harap tunggu, sedang memproses data billing.',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            $.ajax({
                url: "{{ $billingUrls['save'] }}",
                type: "POST",
                data: JSON.stringify(requestData),
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                success: function(response) {
                    // console.log('Save response:', response);
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Data billing berhasil disimpan',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        // Refresh the table to get the new IDs from database
                        location.reload();
                    });
                },
                error: function(xhr) {
                    console.error('Save error:', xhr);
                    showReadableAjaxError('Gagal Menyimpan', xhr, 'Terjadi kesalahan:');
                    console.error('Error details:', xhr.responseText);
                }
            });
        }
    });
});
        
        function escapeHtml(text) {
            try {
                return $('<div>').text(text === null || typeof text === 'undefined' ? '' : String(text)).html();
            } catch (e) {
                return '';
            }
        }

        function parseXhrJson(xhr) {
            if (!xhr) return null;
            if (xhr.responseJSON) return xhr.responseJSON;
            const raw = xhr.responseText;
            if (!raw) return null;
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }

        function showReadableAjaxError(title, xhr, fallbackPrefix) {
            const resp = parseXhrJson(xhr);
            const rawText = (xhr && xhr.responseText) ? xhr.responseText : '';

            const message = resp && resp.message ? String(resp.message) : (rawText || 'Terjadi kesalahan.');
            // Backend may send literal "\n" in JSON (PHP single-quoted strings), normalize those too.
            const normalizedMessage = message
                .replace(/\\r\\n/g, '\n')
                .replace(/\\n/g, '\n')
                .replace(/\r\n/g, '\n');

            const lines = normalizedMessage
                .split('\n')
                .map(function(l) { return (l || '').trim(); })
                .filter(Boolean);

            const isStockError = (resp && typeof resp.success !== 'undefined' && resp.success === false && message.toLowerCase().includes('stok'))
                || message.toLowerCase().includes('stok tidak mencukupi');

            // Build nicer HTML for multi-line messages
            let html = '<div style="text-align:left">';
            if (fallbackPrefix) {
                html += '<div class="mb-2">' + escapeHtml(fallbackPrefix) + '</div>';
            }

            if (lines.length > 1) {
                const first = lines[0] || '';
                const rest = lines.slice(1);
                // If the first line looks like a generic header, show it separately
                if (first.toLowerCase().includes('stok tidak mencukupi')) {
                    html += '<div class="mb-2"><strong>' + escapeHtml(first) + '</strong></div>';
                    html += '<ul class="mb-0" style="padding-left:18px">' +
                        rest.map(function(l) { return '<li>' + escapeHtml(l) + '</li>'; }).join('') +
                        '</ul>';
                } else {
                    html += '<ul class="mb-0" style="padding-left:18px">' +
                        lines.map(function(l) { return '<li>' + escapeHtml(l) + '</li>'; }).join('') +
                        '</ul>';
                }
            } else {
                html += '<div>' + escapeHtml(lines[0] || normalizedMessage) + '</div>';
            }
            html += '</div>';

            Swal.fire({
                title: title || (isStockError ? 'Stok Tidak Mencukupi' : 'Error!'),
                html: html,
                icon: isStockError ? 'warning' : 'error',
                confirmButtonText: 'OK'
            });
        }

        function buildSaveBillingRequestData(correctVisitationId, totalsOverrideJsonString) {
            // Temp rows must always be sent as new_items (even if edited).
            // Only real DB rows (non-temp IDs) may be sent as edited_items.
            const editedItems = (Array.isArray(billingData) ? billingData : []).filter(function(item) {
                if (!item || item.deleted) return false;
                if (!item.edited) return false;
                return !isTempBillingId(item.id);
            });
            const newItems = (Array.isArray(billingData) ? billingData : []).filter(function(item) {
                if (!item || item.deleted) return false;
                return isTempBillingId(item.id);
            });

            const editedItemsPayload = editedItems.reduce(function(acc, it) {
                if (!it) return acc;
                // same tindakan shown as one line: sent once with all its rows, the discount is for the whole line
                const memberIds = getExistingBillingIdsForItem(it);
                memberIds.slice(0, 1).forEach(function(targetId) {
                    const payload = {
                        id: targetId,
                        group_member_ids: memberIds,
                        jumlah_raw: (typeof it.jumlah_raw !== 'undefined') ? it.jumlah_raw : null,
                        diskon_raw: (typeof it.diskon_raw !== 'undefined') ? it.diskon_raw : null,
                        // Avoid sending empty-string to enum column
                        diskon_type: (typeof it.diskon_type !== 'undefined' && it.diskon_type !== '') ? it.diskon_type : null,
                        qty: (typeof it.qty !== 'undefined') ? it.qty : null,
                        is_racikan: (typeof it.is_racikan !== 'undefined') ? it.is_racikan : null,
                        racikan_ke: (typeof it.racikan_ke !== 'undefined') ? it.racikan_ke : null,
                        racikan_total_price: (typeof it.racikan_total_price !== 'undefined') ? it.racikan_total_price : null,
                    };

                    if (isGroupedExistingBillingRow(it) && !it.is_racikan && !isEventBilling) {
                        payload.qty = null;
                    }

                    acc.push(payload);
                });
                return acc;
            }, []);

            return {
                _token: "{{ csrf_token() }}",
                visitation_id: correctVisitationId,
                edited_items: editedItemsPayload,
                new_items: newItems,
                deleted_items: deletedItems,
                totals: (typeof totalsOverrideJsonString === 'string') ? totalsOverrideJsonString : null
            };
        }

        function saveBillingNowAndRefresh(options) {
            options = options || {};
            const silent = options.silent === true;
            if (billingLocked) return;

            const correctVisitationId = window.billingPage && window.billingPage.visitationId ? window.billingPage.visitationId : null;
            if (!correctVisitationId) return;
            const requestData = buildSaveBillingRequestData(correctVisitationId, null);

            const hasSomethingToSave = (
                (requestData.edited_items && requestData.edited_items.length > 0)
                || (requestData.new_items && requestData.new_items.length > 0)
                || (requestData.deleted_items && requestData.deleted_items.length > 0)
            );
            if (!hasSomethingToSave) return;

            if (!silent) {
                Swal.fire({
                    title: 'Menyimpan Billing...',
                    text: 'Harap tunggu sebentar.',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => { Swal.showLoading(); }
                });
            }

            $.ajax({
                url: "{{ $billingUrls['save'] }}",
                type: 'POST',
                data: requestData,
                success: function() {
                    try {
                        if (currentInvoiceId && !currentInvoiceIsPaid && !billingLocked) {
                            invoiceNeedsUpdateServer = true;
                            clearInvoiceFingerprintSync();
                            updatePaymentActionButtons($('#payment_method').val() || 'piutang');
                        }
                    } catch (e) {
                        // ignore
                    }

                    // Clear local dirty state and refresh from DB
                    try {
                        billingData = [];
                        deletedItems = [];
                        window.__billingLightRefresh = false;
                        reloadBillingTable(null, false);
                    } catch (e) {
                        // ignore
                    }
                    try {
                        if (!silent) Swal.close();
                    } catch (e) {
                        // ignore
                    }
                },
                error: function(xhr) {
                    try {
                        if (!silent) Swal.close();
                    } catch (e) {
                        // ignore
                    }
                    showReadableAjaxError('Gagal Menyimpan Billing', xhr, 'Terjadi kesalahan saat menyimpan billing:');
                }
            });
        }

        // Before a payment: resep / rekam medis / biaya konsultasi that are still missing, to be confirmed first.
        // A failed check never blocks the payment.
        function cekLayananSebelumBayar(lanjut) {
            const url = @json($billingUrls['cekLayanan'] ?? null);
            if (!url) return lanjut();
            $.getJSON(url).done(function (res) {
                const daftar = (res && res.peringatan) || [];
                if (!daftar.length) return lanjut();
                Swal.fire({
                    title: 'Periksa dulu sebelum bayar',
                    html: '<ul style="text-align:left;padding-left:18px;margin:0">'
                        + daftar.map(function (t) { return '<li class="mb-1">' + $('<div>').text(t).html() + '</li>'; }).join('') + '</ul>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah benar, lanjut bayar',
                    cancelButtonText: 'Batal'
                }).then(function (result) { if (result.value) lanjut(); });
            }).fail(function () { lanjut(); });
        }

        function runInvoiceFlow(isCreatingInvoice) {
            // Ensure totals calculated before sending
            calculateTotals();

            const invoiceIdBefore = currentInvoiceId;
            const isUpdatingInvoice = !!invoiceIdBefore && isCreatingInvoice;

            const selectedMethod = ($('#payment_method').val() || 'cash').toString();
            const isPiutangAction = !isCreatingInvoice && selectedMethod === 'piutang';

            const unpaidTotals = Object.assign({}, window.billingTotals || {}, {
                amountPaid: 0,
                amountPaidInt: 0,
                changeAmount: 0,
                shortageAmount: (window.billingTotals && window.billingTotals.grandTotalInt) ? window.billingTotals.grandTotalInt : 0,
                paymentMethod: null
            });

            function buildPaymentConfirmHtml() {
                // Recalculate in case user just changed modal fields
                calculateTotals();
                const grandTotalInt = (window.billingTotals && window.billingTotals.grandTotalInt) ? Number(window.billingTotals.grandTotalInt) : 0;
                const amountPaidInt = (window.billingTotals && window.billingTotals.amountPaidInt) ? Number(window.billingTotals.amountPaidInt) : 0;
                const shortageInt = Math.max(0, grandTotalInt - amountPaidInt);
                // zero total (e.g. 100% discount) is settled as soon as it is processed
                const isLunas = grandTotalInt <= 0 || amountPaidInt >= grandTotalInt;

                let html = '<div style="text-align:left">';
                html += '<div class="mb-2">Setelah proses ini:</div>';
                html += '<ul style="padding-left:18px;margin:0">';
                html += '<li><strong>Stok akan dikurangi</strong>.</li>';
                html += '<li><strong>Billing tidak dapat diedit</strong> (item/qty/harga/diskon tidak bisa diubah).</li>';
                if (shortageInt > 0) {
                    html += '<li>Kekurangan <strong>Rp ' + formatCurrency(shortageInt) + '</strong> akan <strong>dimasukkan ke piutang</strong>.</li>';
                } else if (isLunas) {
                    html += '<li>Pembayaran <strong>lunas</strong> (status invoice menjadi <strong>PAID</strong>).</li>';
                }
                html += '</ul>';
                html += '</div>';
                return html;
            }

            Swal.fire({
                title: 'Konfirmasi',
                html: isCreatingInvoice
                    ? (isUpdatingInvoice
                        ? '<div>Update invoice sesuai billing terbaru <strong>(belum dibayar)</strong>?</div>'
                        : '<div>Simpan semua perubahan billing dan buat invoice <strong>(belum dibayar)</strong>?</div>')
                    : buildPaymentConfirmHtml(),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: isCreatingInvoice
                    ? (isUpdatingInvoice ? 'Ya, Update Invoice!' : 'Ya, Buat Invoice!')
                    : (isPiutangAction ? 'Ya, Buat Piutang!' : 'Ya, Pembayaran!'),
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.value) {
                    // Prepare request data
                    const correctVisitationId = window.billingPage && window.billingPage.visitationId ? window.billingPage.visitationId : null;
                    if (!correctVisitationId) {
                        Swal.fire({ title: 'Info', text: 'Buat data pasien event terlebih dahulu.', icon: 'info' });
                        return;
                    }
                    const items = billingData.filter(item => !item.deleted);
                    if (items.length === 0) {
                        Swal.fire({
                            title: 'Peringatan!',
                            text: 'Tidak ada item billing yang valid!',
                            icon: 'warning'
                        });
                        return;
                    }
                    const requestData = buildSaveBillingRequestData(
                        correctVisitationId,
                        JSON.stringify(isCreatingInvoice ? unpaidTotals : window.billingTotals)
                    );

                    // Open a single loading modal and update it through the process
                    Swal.fire({
                        title: 'Memproses...',
                        text: isCreatingInvoice
                            ? (isUpdatingInvoice ? 'Harap tunggu, sedang menyimpan dan mengupdate invoice.' : 'Harap tunggu, sedang menyimpan dan membuat invoice.')
                            : 'Harap tunggu, sedang menyimpan dan memproses pembayaran.',
                        icon: 'info',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    function proceedToInvoiceRequest() {
                        // Update the same modal to indicate invoice creation / payment processing
                        try {
                            Swal.update({
                                title: isCreatingInvoice ? 'Membuat Invoice...' : 'Memproses Pembayaran...',
                                text: isCreatingInvoice ? 'Harap tunggu, sedang memproses invoice.' : 'Harap tunggu, sedang memproses pembayaran.'
                            });
                        } catch (e) {
                            // ignore
                        }

                        // Debug: log payload being sent for invoice creation
                        console.debug('Creating invoice payload', {
                            visitation_id: correctVisitationId,
                            items: items,
                            totals: isCreatingInvoice ? unpaidTotals : window.billingTotals,
                            gudang_selections: collectGudangSelections()
                        });

                        const invoiceEndpointUrl = isCreatingInvoice
                            ? "{{ $billingUrls['createInvoice'] }}"
                            : "{{ $billingUrls['receivePayment'] }}";

                        $.ajax({
                            url: invoiceEndpointUrl,
                            type: "POST",
                            data: JSON.stringify({
                                _token: "{{ csrf_token() }}",
                                visitation_id: correctVisitationId,
                                invoice_id: currentInvoiceId,
                                // the server refuses when the code changed on another page
                                kode_promo: window.billingPage.voucher ? window.billingPage.voucher.kode : '',
                                items: items,
                                totals: JSON.stringify(isCreatingInvoice ? unpaidTotals : window.billingTotals),
                                gudang_selections: collectGudangSelections()
                            }),
                            contentType: 'application/json; charset=utf-8',
                            dataType: 'json',
                            success: function(invoiceResponse) {
                                // The backend returns stock_reduced and stock_message
                                var stockReduced = invoiceResponse.stock_reduced === true || invoiceResponse.stock_reduced === 1;
                                var stockMessage = invoiceResponse.stock_message || '';

                                var invoiceId = invoiceResponse.invoice_id || invoiceResponse.id || (invoiceResponse.invoice && invoiceResponse.invoice.id) || null;
                                if (invoiceId) {
                                    currentInvoiceId = invoiceId;
                                    // prefer backend truth; fallback to local compare
                                    if (typeof invoiceResponse.is_paid !== 'undefined') {
                                        currentInvoiceIsPaid = (invoiceResponse.is_paid === true || invoiceResponse.is_paid === 1 || invoiceResponse.is_paid === '1');
                                    } else {
                                        try {
                                            const paidRaw = parseFloat(invoiceResponse.amount_paid || 0);
                                            const totalRaw = parseFloat(invoiceResponse.total_amount || 0);
                                            currentInvoiceIsPaid = (Number(totalRaw) > 0) && (Math.ceil(paidRaw) >= Math.ceil(totalRaw));
                                        } catch (e) {
                                            currentInvoiceIsPaid = false;
                                        }
                                    }

                                    // For Piutang invoices, payment_status=paid means invoice is effectively paid.
                                    try {
                                        const pm = String((invoiceResponse && invoiceResponse.payment_method) ? invoiceResponse.payment_method : (window.oldInvoice && window.oldInvoice.payment_method) ? window.oldInvoice.payment_method : '').toLowerCase();
                                        const ps = String(
                                            (invoiceResponse && invoiceResponse.piutang_payment_status) ? invoiceResponse.piutang_payment_status :
                                            (invoiceResponse && invoiceResponse.piutang && invoiceResponse.piutang.payment_status) ? invoiceResponse.piutang.payment_status :
                                            (window.oldInvoice && window.oldInvoice.piutang_payment_status) ? window.oldInvoice.piutang_payment_status :
                                            ''
                                        ).toLowerCase();
                                        if ((pm === 'piutang' || pm.startsWith('asuransi_')) && ps === 'paid') {
                                            currentInvoiceIsPaid = true;
                                        }
                                    } catch (e) {
                                        // ignore
                                    }
                                    setInvoiceFlowUi();

                                    // Keep window.oldInvoice in sync so UI updates immediately without requiring a page reload.
                                    try {
                                        window.oldInvoice = window.oldInvoice || {};
                                        window.oldInvoice.id = currentInvoiceId;
                                        window.oldInvoice.invoice_number = invoiceResponse.invoice_number || (invoiceResponse.invoice && invoiceResponse.invoice.invoice_number) || window.oldInvoice.invoice_number || null;
                                        if (typeof invoiceResponse.total_amount !== 'undefined') window.oldInvoice.total_amount = invoiceResponse.total_amount;
                                        if (typeof invoiceResponse.amount_paid !== 'undefined') window.oldInvoice.amount_paid = invoiceResponse.amount_paid;
                                        if (typeof invoiceResponse.payment_method !== 'undefined') window.oldInvoice.payment_method = invoiceResponse.payment_method;

                                        // IMPORTANT: Also sync header totals inputs (pajak/admin/ongkir/diskon)
                                        // so `hasLocalBillingChanges()` doesn't keep forcing "Update Invoice".
                                        try {
                                            // Prefer backend values if present; otherwise use current input values.
                                            const nowTax = (typeof invoiceResponse.tax_percentage !== 'undefined')
                                                ? invoiceResponse.tax_percentage
                                                : ($('#tax_percentage').val() || 0);
                                            const nowAdmin = (typeof invoiceResponse.admin_fee !== 'undefined')
                                                ? invoiceResponse.admin_fee
                                                : ($('#admin_fee').val() || 0);
                                            const nowShip = (typeof invoiceResponse.shipping_fee !== 'undefined')
                                                ? invoiceResponse.shipping_fee
                                                : ($('#shipping_fee').val() || 0);
                                            const nowDisc = (typeof invoiceResponse.global_discount !== 'undefined')
                                                ? invoiceResponse.global_discount
                                                : ($('#global_discount').val() || 0);
                                            const nowDiscType = (typeof invoiceResponse.global_discount_type !== 'undefined')
                                                ? invoiceResponse.global_discount_type
                                                : ($('#global_discount_type').val() || '');
                                            const nowTransactionType = (typeof invoiceResponse.transaction_type !== 'undefined')
                                                ? invoiceResponse.transaction_type
                                                : ($('#transaction_type').val() || 'Patient');

                                            window.oldInvoice.tax_percentage = nowTax;
                                            window.oldInvoice.admin_fee = nowAdmin;
                                            window.oldInvoice.shipping_fee = nowShip;
                                            window.oldInvoice.global_discount = nowDisc;
                                            window.oldInvoice.global_discount_type = nowDiscType;
                                            window.oldInvoice.transaction_type = nowTransactionType;
                                        } catch (e) {
                                            // ignore
                                        }

                                        if (invoiceResponse.piutang) {
                                            window.oldInvoice.piutang_id = invoiceResponse.piutang.id || null;
                                            window.oldInvoice.piutang_amount = (typeof invoiceResponse.piutang.amount !== 'undefined') ? invoiceResponse.piutang.amount : null;
                                            window.oldInvoice.piutang_paid_amount = (typeof invoiceResponse.piutang.paid_amount !== 'undefined') ? invoiceResponse.piutang.paid_amount : null;
                                            window.oldInvoice.piutang_payment_status = invoiceResponse.piutang.payment_status || invoiceResponse.piutang_payment_status || null;
                                        } else if (typeof invoiceResponse.piutang_payment_status !== 'undefined') {
                                            window.oldInvoice.piutang_payment_status = invoiceResponse.piutang_payment_status;
                                        }
                                    } catch (e) {
                                        // ignore
                                    }

                                    try {
                                        setInvoiceHeaderUi(
                                            invoiceResponse.invoice_number || (invoiceResponse.invoice && invoiceResponse.invoice.invoice_number) || null,
                                            currentInvoiceId,
                                            (typeof invoiceResponse.amount_paid !== 'undefined') ? invoiceResponse.amount_paid : ((invoiceResponse.invoice && invoiceResponse.invoice.amount_paid) || 0),
                                            (typeof invoiceResponse.total_amount !== 'undefined') ? invoiceResponse.total_amount : ((invoiceResponse.invoice && invoiceResponse.invoice.total_amount) || 0),
                                            // the server's payment_method is the truth (null right after "Buat Invoice");
                                            // the hidden #payment_method select always has a value, so only fall back to it when the key is missing
                                            (typeof invoiceResponse.payment_method !== 'undefined')
                                                ? invoiceResponse.payment_method
                                                : ((invoiceResponse.invoice && invoiceResponse.invoice.payment_method) || ($('#payment_method').val() || null)),
                                            invoiceResponse.piutang_payment_status || (invoiceResponse.piutang && invoiceResponse.piutang.payment_status) || (window.oldInvoice && window.oldInvoice.piutang_payment_status) || null
                                        );
                                    } catch (e) {
                                        // ignore
                                    }

                                    try {
                                        if (typeof invoiceResponse.payment_info !== 'undefined') {
                                            renderPaymentInfo(invoiceResponse.payment_info);
                                        }
                                    } catch (e) {
                                        // ignore
                                    }

                                    try {
                                        updatePaymentActionButtons((invoiceResponse && invoiceResponse.payment_method) ? invoiceResponse.payment_method : ($('#payment_method').val() || 'piutang'));
                                    } catch (e) {
                                        // ignore
                                    }
                                }

                                if (isCreatingInvoice) {
                                    if (!invoiceIdBefore) {
                                        // First invoice created: reset local dirty state so the primary action becomes "Pembayaran"
                                        // and refresh billingData to replace any temp IDs with real DB IDs.
                                        invoiceNeedsUpdateServer = false;
                                        suppressNextInvoiceNeedsUpdateRefresh = true;
                                        markInvoiceFingerprintSynced();
                                        try {
                                            billingData = [];
                                            deletedItems = [];
                                            window.__billingLightRefresh = false;
                                            reloadBillingTable(null, false);
                                        } catch (e) {
                                            // ignore
                                        }
                                        try {
                                            updatePaymentActionButtons($('#payment_method').val() || 'piutang');
                                        } catch (e) {
                                            // ignore
                                        }

                                        openPrintNota(currentInvoiceId);
                                        return;
                                    }

                                    invoiceNeedsUpdateServer = false;
                                    suppressNextInvoiceNeedsUpdateRefresh = true;
                                    markInvoiceFingerprintSynced();
                                    try {
                                        billingData = [];
                                        deletedItems = [];
                                        window.__billingLightRefresh = false;
                                        reloadBillingTable(null, false);
                                    } catch (e) {
                                        // ignore
                                    }
                                    updatePaymentActionButtons($('#payment_method').val() || 'piutang');

                                    if (pendingPrintAfterInvoiceUpdate) {
                                        pendingPrintAfterInvoiceUpdate = false;
                                        openPrintNota(currentInvoiceId);
                                        return;
                                    }

                                    Swal.fire({
                                        title: 'Berhasil!',
                                        text: 'Invoice berhasil diupdate sesuai billing terbaru.',
                                        icon: 'success',
                                        confirmButtonText: 'OK',
                                        allowOutsideClick: false
                                    });
                                    return;
                                }

                                // After payment is processed (including piutang), lock billing edits.
                                billingLocked = true;

                                // Layar Pelanggan: payment done → satisfaction survey on the patient's tablet
                                try {
                                    if (window.layarPelanggan && currentInvoiceId) window.layarPelanggan.afterPayment(currentInvoiceId);
                                } catch (e) { /* ignore */ }
                                applyBillingLockUi();
                                try { reloadBillingTable(null, false); } catch (e) { /* ignore */ }

                                invoiceNeedsUpdateServer = false;

                                var icon = stockReduced ? 'success' : 'warning';
                                var html = 'Pembayaran berhasil diproses untuk invoice: <strong>' + (invoiceResponse.invoice_number || '') + '</strong>';
                                if (stockMessage) {
                                    try {
                                        var emphasized = (stockMessage || '').toString().toUpperCase();
                                        emphasized = emphasized.replace(/(STOK TIDAK DIKURANGI)/g, '<strong>$1</strong>');
                                    } catch (e) {
                                        var emphasized = (stockMessage || '').toString().toUpperCase();
                                    }
                                    html += '<br><small style="display:block;margin-top:8px;color:#555;">' + emphasized + '</small>';
                                }

                                Swal.fire({
                                    title: 'Berhasil!',
                                    html: html,
                                    icon: icon,
                                    confirmButtonText: 'OK',
                                    allowOutsideClick: false
                                });
                            },
                            error: function(xhr) {
                                const title = isCreatingInvoice ? 'Gagal Membuat Invoice' : 'Gagal Memproses Pembayaran';
                                const prefix = isCreatingInvoice ? 'Terjadi kesalahan dalam pembuatan invoice:' : 'Terjadi kesalahan saat memproses pembayaran:';
                                showReadableAjaxError(title, xhr, prefix);
                            }
                        });
                    }

                    // If we're processing payment and billing is already locked (e.g., piutang exists),
                    // don't try to save billing again; proceed directly to payment.
                    if (!isCreatingInvoice && billingLocked) {
                        proceedToInvoiceRequest();
                        return;
                    }

                    // If there are no local billing changes, skip saving billing.
                    try {
                        if (!hasLocalBillingChanges()) {
                            proceedToInvoiceRequest();
                            return;
                        }
                    } catch (e) {
                        // ignore
                    }

                    // First: save billing
                    $.ajax({
                        url: "{{ $billingUrls['save'] }}",
                        type: "POST",
                        data: requestData,
                        success: function(saveResponse) {
                            proceedToInvoiceRequest();
                        },
                        error: function(xhr) {
                            // If billing is already locked, saving will be rejected, but payment can still proceed.
                            // This happens e.g. when invoice already processed and user just wants to "Lunasi Pembayaran".
                            if (!isCreatingInvoice && xhr && Number(xhr.status) === 423) {
                                proceedToInvoiceRequest();
                                return;
                            }
                            showReadableAjaxError('Gagal Menyimpan Billing', xhr, 'Terjadi kesalahan saat menyimpan billing:');
                        }
                    });
                }
            });
        }

        // Buat Invoice (only creates unpaid invoice)
        $('#createInvoiceBtn').on('click', function() {
            runInvoiceFlow(true);
        });

        // Terima Pembayaran (process payment)
        $('#terimaPembayaranBtn').on('click', function() {
            // If invoice has active piutang, open the same Terima Pembayaran modal used on billing index.
            try {
                const piutangId = window.oldInvoice && window.oldInvoice.piutang_id ? window.oldInvoice.piutang_id : null;
                const invoiceNo = window.oldInvoice && window.oldInvoice.invoice_number ? window.oldInvoice.invoice_number : '';
                const piutangStatus = (window.oldInvoice && window.oldInvoice.piutang_payment_status) ? String(window.oldInvoice.piutang_payment_status).toLowerCase() : '';
                const piutangAmount = Number(window.oldInvoice && window.oldInvoice.piutang_amount ? window.oldInvoice.piutang_amount : 0);
                const piutangPaid = Number(window.oldInvoice && window.oldInvoice.piutang_paid_amount ? window.oldInvoice.piutang_paid_amount : 0);
                let remaining = piutangAmount - piutangPaid;
                if (!isFinite(remaining) || remaining < 0) remaining = 0;

                const hasActivePiutang = !!piutangId && (!piutangStatus || piutangStatus === 'unpaid' || piutangStatus === 'partial') && remaining > 0;
                if (hasActivePiutang) {
                    // Fill modal fields
                    $('#piutang_id').val(piutangId);
                    $('#piutang_invoice').val(invoiceNo);

                    // Prefilled with what is still owed, like the billing list; a partial payment is typed over it
                    $('#piutang_amount').val(nominalRp.format(remaining));

                    // Update inline "kekurangan" label
                    var $label = $('#piutang_kekurangan_label');
                    try {
                        var remFmt = 'kurang : RP ' + Number(remaining).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                        $label.removeClass('text-success').addClass('text-danger').text(remFmt);
                    } catch (e) {
                        $label.removeClass('text-success').addClass('text-danger').text('kurang : RP ' + remaining);
                    }

                    // Default payment date to now
                    var now = new Date();
                    var pad = function(n){return n<10?'0'+n:n};
                    var local = now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate()) + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
                    $('#piutang_payment_date').val(local);

                    // Recalculate label when user types amount
                    $('#piutang_amount').off('input.piutangCreate').on('input.piutangCreate', function() {
                        var entered = nominalRp.parse($(this).val());
                        var newRem = remaining - (isNaN(entered) ? 0 : entered);
                        if (!isFinite(newRem) || newRem < 0) newRem = 0;
                        if (newRem <= 0) {
                            $label.removeClass('text-danger').addClass('text-success').text('LUNAS');
                        } else {
                            try {
                                $label.removeClass('text-success').addClass('text-danger').text('kurang : RP ' + Number(newRem).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }));
                            } catch (e) {
                                $label.removeClass('text-success').addClass('text-danger').text('kurang : RP ' + newRem);
                            }
                        }
                    });

                    // Submit handler (post to piutang receive endpoint) then reload the page for updated status
                    $('#btn-submit-terima').off('click.piutangCreate').on('click.piutangCreate', function() {
                        var submitId = $('#piutang_id').val();
                        if (!submitId) return;
                        var payload = {
                            amount: nominalRp.parse($('#piutang_amount').val()),
                            payment_date: $('#piutang_payment_date').val(),
                            payment_method: $('#piutang_payment_method').val(),
                            _token: '{{ csrf_token() }}'
                        };

                        // one click, one payment
                        var $btn = $(this).prop('disabled', true);

                        $.post('{{ url('/finance/piutang') }}' + '/' + submitId + '/receive', payload)
                            .always(function() { $btn.prop('disabled', false); })
                            .done(function(res) {
                                if (res && res.success) {
                                    $('#modalTerimaPembayaran').modal('hide');
                                    Swal.fire('Sukses', res.message || 'Pembayaran tercatat', 'success').then(function() {
                                        window.location.reload();
                                    });
                                } else {
                                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan pembayaran', 'error');
                                }
                            }).fail(function(xhr) {
                                var msg = 'Terjadi kesalahan';
                                try { msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : msg; } catch(e){}
                                Swal.fire('Gagal', msg, 'error');
                            });
                    });

                    $('#modalTerimaPembayaran').modal('show');
                    return;
                }
            } catch (e) {
                // ignore and fallback to regular flow
            }

            if (!currentInvoiceId) {
                Swal.fire({
                    title: 'Info',
                    text: 'Invoice belum dibuat. Silakan klik Buat Invoice terlebih dahulu.',
                    icon: 'info'
                });
                return;
            }

            // If invoice exists but billing differs from invoice (unpaid), update invoice first.
            if (!currentInvoiceIsPaid && !billingLocked && invoiceNeedsUpdateNow()) {
                runInvoiceFlow(true);
                return;
            }

            // Open modal for payment input
            calculateTotals();
            const currentPaid = $('#amount_paid').val() || '0';
            const currentMethod = $('#payment_method').val() || 'cash';
            // If paid is 0, keep the input empty so user can type immediately.
            try {
                const paidNum = parseHarga(currentPaid || 0);
                $('#modal_amount_paid').val(paidNum > 0 ? currentPaid : '');
            } catch (e) {
                $('#modal_amount_paid').val('');
            }
            // Default method based on paid amount (rule)
            const methodInitRaw = (currentMethod || '').toString();
            const methodInit = methodInitRaw ? methodInitRaw : (parseHarga(currentPaid) > 0 ? 'cash' : 'piutang');
            $('#modal_payment_method').val(methodInit);
            // Apply Umum filtering + insurance lock (if any)
            setInsuranceOptionsVisible($('#modal_payment_method'), !isUmumVisit);
            applyLockedPaymentMethodToSelect($('#modal_payment_method'), lockedPaymentMethod);

            // Apply new rule: non-tunai auto-fill dibayar = total
            syncModalPaidFromMethod();
            // Keep piutang/cash rule consistent with current paid
            syncModalMethodFromPaid();
            updatePaymentActionButtons($('#modal_payment_method').val() || 'piutang');

            // Reset memory each open, then enforce rule
            lastManualCashPaidModal = null;
            syncModalPaidFromMethod();
            syncModalMethodFromPaid();
            calculatePaymentSummaryForModal();
            $('#paymentModal').modal('show');
        });

        // Auto-focus Dibayar field when modal is visible
        $('#paymentModal').on('shown.bs.modal', function() {
            try {
                const $input = $('#modal_amount_paid');
                $input.trigger('focus');
                // Select existing text (if any) for quick overwrite
                const el = $input.get(0);
                if (el && typeof el.select === 'function') {
                    el.select();
                }
            } catch (e) {
                // ignore
            }
        });

        // Auto-focus Jumlah field when Lunasi/Terima Pembayaran (Piutang) modal is visible
        $('#modalTerimaPembayaran').on('shown.bs.modal', function() {
            try {
                const $input = $('#piutang_amount');
                $input.trigger('focus');
                const el = $input.get(0);
                if (el && typeof el.select === 'function') {
                    el.select();
                }
            } catch (e) {
                // ignore
            }
        });

        // If user cancels/closes the modal, revert labels to the last confirmed method
        $('#paymentModal').on('hidden.bs.modal', function() {
            updatePaymentActionButtons($('#payment_method').val() || 'cash');
        });

        // When method changes: auto-fill paid for non-tunai, keep rules consistent
        $('#modal_payment_method').on('change', function() {
            syncModalPaidFromMethod();
            syncModalMethodFromPaid();
            updatePaymentActionButtons($('#modal_payment_method').val() || 'piutang');
            calculatePaymentSummaryForModal();
        });

        // When typing paid amount: only derive method for cash/piutang flow
        $('#modal_amount_paid').on('change input', function() {
            syncModalMethodFromPaid();
            updatePaymentActionButtons($('#modal_payment_method').val() || 'piutang');
            calculatePaymentSummaryForModal();
        });

        // Confirm payment from modal
        $('#confirmPaymentBtn').on('click', function() {
            const method = ($('#modal_payment_method').val() || 'cash').toString();
            const paid = parseHarga($('#modal_amount_paid').val() || 0);
            calculateTotals();
            // nothing to pay (e.g. 100% discount): processing with Dibayar 0 settles the invoice
            const nothingToPay = Number((window.billingTotals && window.billingTotals.grandTotalInt) || 0) <= 0;

            if (!isPiutangLikeMethod(method) && paid <= 0 && !nothingToPay) {
                Swal.fire({
                    title: 'Info',
                    text: 'Masukkan jumlah dibayar terlebih dahulu.',
                    icon: 'info'
                });
                return;
            }

            // Sync modal values into hidden fields used by calculateTotals() + backend payload
            // Piutang = nothing received now. Insurance keeps what was typed (part paid now, the rest waits as piutang).
            $('#amount_paid').val(method === 'piutang' ? '0' : ($('#modal_amount_paid').val() || '0'));
            $('#payment_method').val(method || 'cash');
            $('#paymentModal').modal('hide');
            updatePaymentActionButtons($('#payment_method').val() || 'cash');
            cekLayananSebelumBayar(function () { runInvoiceFlow(false); });
        });

        // Print nota button
        $('#printNotaBtn').on('click', function() {
            if (invoiceNeedsUpdateBeforePrint()) {
                pendingPrintAfterInvoiceUpdate = true;
                runInvoiceFlow(true);
                return;
            }

            openPrintNota(currentInvoiceId);
        });

        $(document).on('click', '.event-promo-detail-trigger', function(e) {
            e.preventDefault();
            const promoId = $(this).data('promo-id');
            if (!promoId) return;
            openEventPromoDetailModal(promoId);
        });
        
        // --- Select2 AJAX for Tindakan ---
        $('#select-tindakan').select2({
            placeholder: 'Cari tindakan...',
            ajax: {
                url: '/tindakan/search',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term };
                },
                processResults: function(data) {
                    // Support both {results: [...]} and plain array
                    var items = Array.isArray(data) ? data : (data.results || []);
                    return {
                        results: items.map(function(item) {
                            return { id: item.id, text: item.text || item.nama, harga: item.harga };
                        })
                    };
                },
                cache: true
            },
            minimumInputLength: 1
        });
        // --- Select2 AJAX for Lab ---
        $('#select-lab').select2({
            placeholder: 'Cari lab...',
            ajax: {
                url: '/labtest/search',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term };
                },
                processResults: function(data) {
                    return {
                        results: data.map(function(item) {
                            return { id: item.id, text: item.nama, harga: item.harga };
                        })
                    };
                },
                cache: true
            },
            minimumInputLength: 1
        });
        // --- Select2 AJAX for Konsultasi ---
        $('#select-konsultasi').select2({
            placeholder: 'Cari biaya konsultasi...',
            ajax: {
                url: '/konsultasi/search',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term };
                },
                processResults: function(data) {
                    return {
                        results: data.map(function(item) {
                            return { id: item.id, text: item.nama, harga: item.harga };
                        })
                    };
                },
                cache: true
            },
            minimumInputLength: 1
        });

        if ($('#select-event-item').length) {
            $('#select-event-item').select2({
                placeholder: 'Cari item promo event...',
                ajax: {
                    url: function() {
                        return (window.billingPage && window.billingPage.eventItemSearchUrl) ? window.billingPage.eventItemSearchUrl : '';
                    },
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { q: params.term };
                    },
                    processResults: function(data) {
                        return data && data.results ? data : { results: [] };
                    },
                    cache: true
                },
                minimumInputLength: 1
            });
        }

        // --- Select2 AJAX for Obat/Produk ---
        $('#select-obat').select2({
            placeholder: 'Cari obat/produk...',
            ajax: {
                url: '/obat/search',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term };
                },
                processResults: function(data) {
                    // Support both {results: [...]} and array response
                    var items = Array.isArray(data) ? data : (data.results || []);
                    return {
                        results: items.map(function(item) {
                            return { id: item.id, text: item.text || item.nama, harga: item.harga_nonfornas || item.harga || 0 };
                        })
                    };
                },
                cache: true
            },
            minimumInputLength: 1
        });

        // Add selected Tindakan to billingData
        $('#select-tindakan').on('select2:select', function(e) {
            const data = e.params.data;
            const harga = parseHarga(data.harga);
            const qty = parseInt(data.qty) || 1;
            const total = harga * qty;
            const mergedExistingRow = mergeManualTindakanBillingRow(data);
            if (!mergedExistingRow) {
                billingData.push({
                    id: 'tindakan-' + data.id,
                    billable_id: data.id,
                    billable_type: 'App\\Models\\ERM\\Tindakan',
                    nama_item: data.text,
                    jumlah: 'Rp ' + formatCurrency(harga),
                    jumlah_raw: harga,
                    qty: qty,
                    diskon: 0,
                    diskon_type: 'nominal',
                    harga_akhir: 'Rp ' + formatCurrency(total),
                    harga_akhir_raw: total,
                    deleted: false,
                    deskripsi: ''
                });
            }
            updateTable();
            calculateTotals();
            $(this).val(null).trigger('change');
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Harap informasikan perawat untuk menambah tindakan ini ke riwayat tindakan.',
                timer: 2500,
                showConfirmButton: false
            });
        });
        // Add selected Lab to billingData
        $('#select-lab').on('select2:select', function(e) {
            const data = e.params.data;
            const harga = parseHarga(data.harga);
            const qty = parseInt(data.qty) || 1;
            const total = harga * qty;
            billingData.push({
                id: 'lab-' + data.id,
                billable_id: data.id,
                billable_type: 'App\\Models\\ERM\\LabTest',
                nama_item: data.text,
                jumlah: 'Rp ' + formatCurrency(harga),
                jumlah_raw: harga,
                qty: qty,
                diskon: 0,
                diskon_type: 'nominal',
                harga_akhir: 'Rp ' + formatCurrency(total),
                harga_akhir_raw: total,
                deleted: false,
                deskripsi: ''
            });
            updateTable();
            calculateTotals();
            $(this).val(null).trigger('change');
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Harap informasikan petugas lab untuk menambah pemeriksaan ini ke riwayat lab.',
                timer: 2500,
                showConfirmButton: false
            });
        });
        // Add selected Konsultasi to billingData
        $('#select-konsultasi').on('select2:select', function(e) {
            const data = e.params.data;
            const harga = parseHarga(data.harga);
            const qty = parseInt(data.qty) || 1;
            const total = harga * qty;

            const selectedName = (data.text || '').toString().trim().toLowerCase();
            const shouldReplaceExistingKonsultasi = selectedName.includes('konsultasi');
            const replacedCount = shouldReplaceExistingKonsultasi ? replaceExistingKonsultasiNamedItems() : 0;

            billingData.push({
                id: 'konsultasi-' + data.id,
                billable_id: data.id,
                billable_type: 'App\\Models\\ERM\\Konsultasi',
                nama_item: data.text,
                jumlah: 'Rp ' + formatCurrency(harga),
                jumlah_raw: harga,
                qty: qty,
                diskon: 0,
                diskon_type: 'nominal',
                harga_akhir: 'Rp ' + formatCurrency(total),
                harga_akhir_raw: total,
                deleted: false,
                deskripsi: ''
            });
            updateTable();
            calculateTotals();
            $(this).val(null).trigger('change');

            if (replacedCount > 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Konsultasi Diganti',
                    text: 'Billing hanya dapat memiliki satu item konsultasi. Item konsultasi sebelumnya telah diganti.',
                    timer: 2200,
                    showConfirmButton: false
                });
            }

            // Persist immediately so refresh won't revert and the DB gets a real ID.
            try {
                persistBillingSilently();
            } catch (e) {
                // ignore
            }
        });

        $('#select-event-item').on('select2:select', function(e) {
            const data = e.params.data || {};
            const itemType = (data.item_type || '').toString();
            const itemId = data.item_id || data.id;
            const selectedText = (data.text || data.nama_item || data.nama || $(this).find('option:selected').text() || '').toString().trim();
            const harga = parseHarga(data.harga);
            const qty = Math.max(1, parseInt(data.qty, 10) || 1);
            const discountType = (data.discount_type || 'percent').toString() === 'nominal' ? 'nominal' : '%';
            const discountValue = Math.max(0, parseFloat(data.discount_value) || 0);
            const normalizedDiscountType = discountValue > 0 ? discountType : null;
            const lineAfterDiscount = computeLineTotalAfterDiscount(harga, qty, discountValue, normalizedDiscountType);
            const discountLabel = discountValue > 0
                ? (discountType === '%'
                    ? (Number.isInteger(discountValue) ? discountValue.toString() : discountValue.toFixed(2).replace(/\.00$/, '')) + '%'
                    : 'Rp ' + formatCurrency(discountValue))
                : '-';

            const row = {
                id: itemType + '-' + itemId + '-' + Date.now(),
                billable_id: itemId,
                billable_type: itemType === 'tindakan' ? 'App\\Models\\ERM\\Tindakan' : 'App\\Models\\ERM\\Obat',
                spesialis_id: data.spesialis_id || null,
                nama_item: selectedText || (itemType === 'tindakan' ? 'Tindakan' : 'Obat'),
                jumlah: 'Rp ' + formatCurrency(harga),
                jumlah_raw: harga,
                qty: qty,
                diskon: discountLabel,
                diskon_raw: discountType === '%' ? discountValue : (discountValue * qty),
                diskon_type: normalizedDiscountType,
                harga_akhir: 'Rp ' + formatCurrency(lineAfterDiscount),
                harga_akhir_raw: lineAfterDiscount,
                promo_price_base: harga,
                deleted: false,
                deskripsi: ''
            };

            billingData.push(row);
            updateTable();
            calculateTotals();
            $(this).val(null).trigger('change');

            try {
                persistBillingSilently();
            } catch (e) {
                // ignore
            }
        });

        // Add selected Obat/Produk to billingData
        $('#select-obat').on('select2:select', function(e) {
            const data = e.params.data;
            const harga = parseHarga(data.harga);
            const qty = parseInt(data.qty) || 1;
            const total = harga * qty;
            billingData.push({
                id: 'obat-' + data.id,
                billable_id: data.id,
                billable_type: 'App\\Models\\ERM\\Obat',
                nama_item: data.text,
                jumlah: 'Rp ' + formatCurrency(harga),
                jumlah_raw: harga,
                qty: qty,
                diskon: 0,
                diskon_type: 'nominal',
                harga_akhir: 'Rp ' + formatCurrency(total),
                harga_akhir_raw: total,
                deleted: false,
                deskripsi: ''
            });
            updateTable();
            calculateTotals();
            $(this).val(null).trigger('change');
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Harap informasikan farmasi untuk menambah produk/obat ini ke riwayat farmasi.',
                timer: 2500,
                showConfirmButton: false
            });
        });
        
        // Initial calculation of totals
        calculateTotals();
        setInvoiceFlowUi();
        applyBillingLockUi();

        $(document).on('click', '.event-gender-btn', function() {
            const selectedValue = ($(this).data('value') || '').toString();
            $('#event_pasien_gender').val(selectedValue);
            $('.event-gender-btn').removeClass('active');
            $(this).addClass('active');
        });

        $('#createEventBillingBtn').on('click', function() {
            const startUrl = window.billingPage && window.billingPage.eventStartUrl ? window.billingPage.eventStartUrl : null;
            const nama = ($('#event_pasien_nama').val() || '').trim();
            const noHp = ($('#event_pasien_no_hp').val() || '').trim();
            const gender = ($('#event_pasien_gender').val() || '').trim();

            if (!startUrl) return;

            if (!nama || !noHp || !gender) {
                Swal.fire({ title: 'Info', text: 'Lengkapi nama pasien, no hp, dan jenis kelamin.', icon: 'info' });
                return;
            }

            const $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: startUrl,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    patient_mode: 'new',
                    nama: nama,
                    no_hp: noHp,
                    gender: gender
                },
                success: function(response) {
                    if (response && response.redirect_url) {
                        window.location.href = window.billingEmbedUrl(response.redirect_url);
                        return;
                    }

                    Swal.fire({ title: 'Error', text: 'Redirect billing tidak tersedia.', icon: 'error' });
                },
                error: function(xhr) {
                    showReadableAjaxError('Gagal Membuat Billing Event', xhr, 'Terjadi kesalahan saat membuat pasien event:');
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        $('#createExistingEventBillingBtn').on('click', function() {
            const startUrl = window.billingPage && window.billingPage.eventStartUrl ? window.billingPage.eventStartUrl : null;
            const pasienId = ($('#event_existing_pasien_id').val() || '').toString().trim();
            if (!startUrl) return;

            if (!pasienId) {
                Swal.fire({ title: 'Info', text: 'Pilih pasien lama terlebih dahulu.', icon: 'info' });
                return;
            }

            const $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: startUrl,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    patient_mode: 'existing',
                    pasien_id: pasienId
                },
                success: function(response) {
                    if (response && response.redirect_url) {
                        window.location.href = window.billingEmbedUrl(response.redirect_url);
                        return;
                    }

                    Swal.fire({ title: 'Error', text: 'Redirect billing tidak tersedia.', icon: 'error' });
                },
                error: function(xhr) {
                    showReadableAjaxError('Gagal Membuat Billing Event', xhr, 'Terjadi kesalahan saat membuat kunjungan pasien lama:');
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });
        
        // Force column widths to be applied immediately after init
        setTimeout(function() {
            table.columns.adjust();
        }, 100);
    });
</script>
@endsection