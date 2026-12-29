@extends('layouts.erm.app')
@section('title', 'ERM | Asesmen Medis')
@section('navbar')
    @include('layouts.erm.navbardetail')
@endsection
@section('content')

@php
    $filteredJenisKonsultasi = collect($jenisKonsultasi)->values();
    $visitSpesialisasi = $visitation->resolvedSpesialisasi();
    // Already billed: that one stays the default, so saving again does not change the bill by accident
    $defaultJenisKonsultasi = (string) old('jenis_konsultasi', $konsultasiTerpilih ?? (optional($visitSpesialisasi)->id == 6 ? 1 : 2));
    if (!$filteredJenisKonsultasi->contains('id', (int) $defaultJenisKonsultasi)) {
        $defaultJenisKonsultasi = (string) optional($filteredJenisKonsultasi->first())->id;
    }
    $konsultasiPopupOptions = $filteredJenisKonsultasi
        ->mapWithKeys(fn ($konsultasi) => [
            (string) $konsultasi->id => $konsultasi->nama . ' - Rp ' . number_format($konsultasi->harga, 0, ',', '.'),
        ])
        ->all();
    $konsultasiItems = $filteredJenisKonsultasi
        ->map(fn ($konsultasi) => ['id' => (string) $konsultasi->id, 'nama' => $konsultasi->nama, 'harga' => (float) $konsultasi->harga])
        ->values()
        ->all();
@endphp

@include('erm.partials.konsultasi-picker')

@include('erm.partials.modal-alergipasien')

<div class="container-fluid">
    @include('erm.partials.page-header', ['title' => 'Asesmen Dokter', 'subtitle' => optional($visitSpesialisasi)->nama, 'active' => 'Asesmen Medis'])
    @include('erm.partials.admin-dokumen-notice')
    @include('erm.partials.card-identitaspasien')

    @if(isset($spesialisasi) && $spesialisasi === 'estetika')
    <!-- Compact side-by-side Skincheck + Riwayat (moved to top) -->
    @php
        $existingSkincheck = \App\Models\ERM\HasilSkincheck::where('visitation_id', $visitation->id)->latest()->first();
    @endphp
    <div class="card mt-3">
        <div class="card-body py-2">
            <div class="row">
                <div class="col-md-5">
                    <form id="skincheck-form" enctype="multipart/form-data" onsubmit="return false;">
                        @csrf
                        <input type="hidden" name="visitation_id" value="{{ $visitation->id }}">
                        <input type="hidden" id="skincheck_url_hidden" name="skincheck_url" value="{{ $existingSkincheck->decoded_text ?? '' }}">
                        <input type="hidden" id="skincheck_pasien_id" name="pasien_id" value="{{ $visitation->pasien_id }}">

                        <label class="font-weight-bold d-block mb-1">Hasil Skincheck (QR)</label>
                        <div class="input-group input-group-sm mb-2">
                            <div class="custom-file">
                                <input type="file" accept="image/*" id="qr_file_input" class="custom-file-input">
                                <label class="custom-file-label" for="qr_file_input">Pilih file...</label>
                            </div>
                        </div>

                        <div class="d-flex align-items-center mb-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="skincheck-actions">
                                <button type="button" id="check_skincheck" class="btn btn-outline-primary">Check URL</button>
                                <button type="button" id="save_skincheck" class="btn btn-primary">Simpan</button>
                                <button type="button" id="reset_skincheck" class="btn btn-link text-secondary">Reset</button>
                            </div>
                            <a href="#" id="qr_decoded_link" class="btn btn-sm btn-success ml-2" style="display:{{ ($existingSkincheck && $existingSkincheck->url) ? '' : 'none' }};">Lihat Hasil</a>
                        </div>

                        <small class="form-text text-muted mb-2">Upload QR image, lalu klik <strong>Check URL</strong> untuk memeriksa hasil sebelum menyimpan.</small>

                        <div class="d-flex align-items-start">
                            <div id="qr_preview_wrapper" style="display:{{ $existingSkincheck ? 'block' : 'none' }};">
                                <img id="qr_preview" src="{{ $existingSkincheck ? asset('storage/'.$existingSkincheck->qr_image) : '#' }}" alt="QR Preview" class="img-thumbnail" style="width:80px; height:auto;">
                            </div>
                            <div class="ml-3 w-100">
                                <div id="qr_decoded_text" class="small text-muted" style="max-height:64px; overflow:hidden; word-break:break-word;">{{ $existingSkincheck->decoded_text ?? '' }}</div>
                                <div id="qr_status" class="small text-success mt-1"></div>
                                <div id="qr_loading" style="display:none; font-size:13px;">Memproses QR...</div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-md-7 border-left pl-4">
                    <h6 class="mb-2">Riwayat Skincheck Pasien</h6>
                    <div class="table-responsive" style="max-height:220px; overflow:auto;">
                        <table id="riwayat-skincheck-table" class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th style="width:110px">Waktu</th>
                                    <th style="width:80px">Preview</th>
                                    <th>Decoded</th>
                                    <th style="width:80px">Link</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @include('erm.partials.form-theme')

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="asesmen-form" class="erm-form" action="{{ route('erm.asesmendokter.store') }}" method="POST" style="{{ \App\Support\ClinicTheme::cssVars('ef') }}">
        @csrf
        <input type="hidden" name="visitation_id" value="{{ $visitation->id }}">
        <input type="hidden" name="pasien_id" value="{{ $visitation->pasien_id }}">

        {{-- 1. Anamnesis + pemeriksaan (per spesialisasi) --}}
        <section class="erm-section">
            <div class="erm-section-head">
                <span class="erm-section-num">1</span>
                <h4 class="erm-section-title">Anamnesis &amp; Pemeriksaan<span class="erm-section-sub">Asesmen {{ optional($visitSpesialisasi)->nama ?? 'Dokter' }}</span></h4>
            </div>
            @includeIf("erm.asesmendokter.partials.$spesialisasi", [
                'dataperawat' => $dataperawat,
                'asesmen' => $currentAsesmen,
                'lokalisPath' => old('status_lokalis', $currentAsesmen->status_lokalis ?? null),
            ])
        </section>

        {{-- 2. Diagnosis --}}
        <section class="erm-section">
            <div class="erm-section-head">
                <span class="erm-section-num">2</span>
                <h4 class="erm-section-title">Diagnosis<span class="erm-section-sub">Diagnosa kerja ICD-10 (maks. 5, yang utama lebih dulu) dan diagnosa non ICD-10</span></h4>
            </div>
            @php
                $diagnosa_fields = ['diagnosakerja_1', 'diagnosakerja_2', 'diagnosakerja_3', 'diagnosakerja_4', 'diagnosakerja_5'];
            @endphp
            <label class="d-block">Diagnosa Kerja</label>
            <div class="row">
                @foreach ($diagnosa_fields as $index => $field)
                    @php $oldValue = old($field, $asesmenPenunjang->$field ?? ''); @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="form-group">
                            <select class="form-control select2-icd10" name="{{ $field }}" aria-label="{{ $index ? 'Diagnosa sekunder ' . $index : 'Diagnosa utama' }}" data-placeholder="{{ $index ? 'Diagnosa sekunder ' . $index : 'Diagnosa utama' }} (cari ICD-10)">
                                @if ($oldValue)
                                    <option value="{{ $oldValue }}" selected>{{ $oldValue }}</option>
                                @endif
                            </select>
                        </div>
                    </div>
                @endforeach
                <div class="col-md-6 col-xl-4">
                    <div class="form-group">
                        <input type="text" class="form-control" name="diagnosakerja_6" id="diagnosakerja_6" value="{{ old('diagnosakerja_6', $asesmenPenunjang->diagnosakerja_6 ?? '') }}" placeholder="Diagnosa non ICD-10" aria-label="Diagnosa non ICD-10">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="diagnosa_banding">Diagnosa Banding</label>
                <input type="text" class="form-control" name="diagnosa_banding" id="diagnosa_banding" value="{{ old('diagnosa_banding', $asesmenPenunjang->diagnosa_banding ?? '') }}">
            </div>
            @php
                $valueFromPenunjang = old('masalah_keperawatan', $asesmenPenunjang->masalah_keperawatan ?? null);
                $valueFromPerawat = '';
                if (!$valueFromPenunjang && isset($dataperawat->masalah_keperawatan)) {
                    $perawatArray = is_array($dataperawat->masalah_keperawatan)
                        ? $dataperawat->masalah_keperawatan
                        : json_decode($dataperawat->masalah_keperawatan, true);
                    if (is_array($perawatArray)) {
                        $valueFromPerawat = implode("\n", $perawatArray);
                    }
                }
                $textareaValue = $valueFromPenunjang ?? $valueFromPerawat;
            @endphp
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="masalah_medis">Masalah Medis</label>
                        <textarea class="form-control" name="masalah_medis" id="masalah_medis" rows="3">{{ old('masalah_medis', $asesmenPenunjang->masalah_medis ?? $dataperawat->keluhan_utama ?? '') }}</textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="masalah_keperawatan">Masalah Keperawatan</label>
                        <textarea class="form-control" name="masalah_keperawatan" id="masalah_keperawatan" rows="3">{{ $textareaValue }}</textarea>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Rencana + tindak lanjut --}}
        <section class="erm-section">
            <div class="erm-section-head">
                <span class="erm-section-num">3</span>
                <h4 class="erm-section-title">Rencana &amp; Tindak Lanjut</h4>
            </div>
            <div class="form-group">
                <label for="sasaran">Sasaran</label>
                <textarea class="form-control" name="sasaran" id="sasaran" rows="2">{{ old('sasaran', $asesmenPenunjang->sasaran ?? 'Kondisi Umum Baik dan Stabil') }}</textarea>
            </div>
            <div class="form-group">
                <label for="standing_order">Rencana Asuhan / Terapi / Instruksi (Standing Order)</label>
                <textarea class="form-control" name="standing_order" id="standing_order" rows="4">{{ old('standing_order', $asesmenPenunjang->standing_order ?? "edukasi diet dan olahraga\nkepatuhan konsumsi obat sesuai anjuran dokter") }}</textarea>
            </div>
            @php
                $rtl = old('rtl', $asesmenPenunjang->rtl ?? null) ?: 'Rawat Jalan';
                $rujukKe = (array) old('rujuk', json_decode($asesmenPenunjang->rujuk_ke ?? '', true) ?: []);
            @endphp
            <div class="form-group">
                <label class="d-block">Rencana Tindak Lanjut</label>
                @foreach (['rawat_jalan' => 'Rawat Jalan', 'rawat_inap' => 'Rawat Inap', 'rujuk' => 'Rujuk'] as $id => $value)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="rtl" id="{{ $id }}" value="{{ $value }}" {{ $rtl === $value ? 'checked' : '' }}>
                        <label class="form-check-label" for="{{ $id }}">{{ $value }}</label>
                    </div>
                @endforeach
            </div>

            {{-- Rawat inap --}}
            <div id="ranap_fields" style="display: none;">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ruang">Ruang</label>
                            <input type="text" class="form-control" name="ruang" id="ruang" value="{{ old('ruang', $asesmenPenunjang->ruang ?? '') }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="dpip">DPJP Ranap</label>
                            <input type="text" class="form-control" name="dpip" id="dpip" value="{{ old('dpip', $asesmenPenunjang->dpip ?? '') }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="pengantar">Pengantar Pasien</label>
                            <select class="form-control" name="pengantar" id="pengantar">
                                <option value="1">Ya</option>
                                <option value="0" {{ (string) old('pengantar', $asesmenPenunjang->pengantar ?? '') === '0' ? 'selected' : '' }}>Tidak (Rujuk ke Dinas Sosial)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Rujuk --}}
            <div id="rujuk_fields" style="display: none;">
                <div class="form-group">
                    <label class="d-block">Rujuk Ke</label>
                    @foreach (['RS' => 'rujuk_rs', 'Dokter Keluarga' => 'rujuk_dokter_keluarga', 'Puskesmas' => 'rujuk_puskesmas', 'Dokter' => 'rujuk_dokter', 'Home Care' => 'rujuk_homecare'] as $value => $id)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="rujuk[]" value="{{ $value }}" id="{{ $id }}" {{ in_array($value, $rujukKe, true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $id }}">{{ $value }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kontrol_homecare">Kontrol Klinik / Homecare Di</label>
                            <input type="text" class="form-control" name="kontrol_homecare" id="kontrol_homecare" value="{{ old('kontrol_homecare', $asesmenPenunjang->homecare ?? '') }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="tanggal_kontrol">Tanggal Kontrol</label>
                            <input type="date" class="form-control" name="tanggal_kontrol" id="tanggal_kontrol" value="{{ old('tanggal_kontrol', $asesmenPenunjang->tanggal_homecare ?? '') }}">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. Edukasi --}}
        <section class="erm-section">
            <div class="erm-section-head">
                <span class="erm-section-num">4</span>
                <h4 class="erm-section-title">Edukasi Pasien<span class="erm-section-sub">Edukasi awal tentang diagnosis, rencana dan tujuan terapi disampaikan kepada</span></h4>
            </div>
            @php
                // Stored as one flag per answer (edukasi_1 pasien, _2 keluarga, _3 tidak dapat diberikan); nothing stored = pasien
                $edukasi = ['pasien' => $asesmenPenunjang->edukasi_1 ?? null, 'keluarga' => $asesmenPenunjang->edukasi_2 ?? null, 'tidak_diberikan' => $asesmenPenunjang->edukasi_3 ?? null];
                $edukasi = (array) old('edukasi', array_keys(array_filter($edukasi)) ?: ['pasien']);
            @endphp
            <div class="erm-edukasi">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="edukasi[]" value="pasien" id="edukasi_pasien" {{ in_array('pasien', $edukasi, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="edukasi_pasien">Pasien</label>
                </div>
                <div class="form-check erm-edukasi-row">
                    <input class="form-check-input" type="checkbox" name="edukasi[]" value="keluarga" id="edukasi_keluarga" {{ in_array('keluarga', $edukasi, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="edukasi_keluarga">Keluarga pasien</label>
                    <div class="erm-edukasi-fields">
                        <input type="text" class="form-control form-control-sm" name="nama_keluarga" value="{{ old('nama_keluarga', $asesmenPenunjang->nama_keluarga ?? '') }}" placeholder="Nama keluarga" aria-label="Nama keluarga">
                        <input type="text" class="form-control form-control-sm" name="hubungan_keluarga" value="{{ old('hubungan_keluarga', $asesmenPenunjang->hubungan_pasien ?? '') }}" placeholder="Hubungan dengan pasien" aria-label="Hubungan dengan pasien">
                    </div>
                </div>
                <div class="form-check erm-edukasi-row">
                    <input class="form-check-input" type="checkbox" name="edukasi[]" value="tidak_diberikan" id="edukasi_tidak" {{ in_array('tidak_diberikan', $edukasi, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="edukasi_tidak">Tidak dapat memberi edukasi</label>
                    <div class="erm-edukasi-fields">
                        <input type="text" class="form-control form-control-sm" name="alasan_tidak_edukasi" value="{{ old('alasan_tidak_edukasi', $asesmenPenunjang->alasan ?? '') }}" placeholder="Alasan" aria-label="Alasan tidak dapat memberi edukasi">
                    </div>
                </div>
            </div>
        </section>

        <div class="erm-actionbar">
            <span class="erm-actionbar-hint"><i class="far fa-clock mr-1"></i>Durasi asesmen <strong id="timer" class="ml-1">00:00:00</strong></span>
            <button type="submit" class="btn btn-erm-primary" id="btn-simpan-asesmen-dokter">
                <i class="fas fa-save mr-1"></i>Simpan Asesmen
            </button>
        </div>
    </form>
</div><!-- container -->



@endsection
@section('scripts')
<script>   
    let timerInterval;
    let secondsElapsed = parseInt(localStorage.getItem('secondsElapsed')) || 0;
    const timerElement = document.getElementById('timer');
    const konsultasiOptions = @json($konsultasiPopupOptions);
    const konsultasiItems = @json($konsultasiItems);
    let selectedJenisKonsultasi = @json($defaultJenisKonsultasi);
    // Radiologi the dokter may tick under the konsultasi (e.g. + USG), and the ones already ticked
    const radiologiTambahan = @json($radiologiTambahan[0] ?? []);
    let selectedTambahan = @json($radiologiTambahan[1] ?? []);

    function updateTimer() {
        const hours = String(Math.floor(secondsElapsed / 3600)).padStart(2, '0');
        const minutes = String(Math.floor((secondsElapsed % 3600) / 60)).padStart(2, '0');
        const seconds = String(secondsElapsed % 60).padStart(2, '0');
        if (timerElement) {
            timerElement.textContent = `${hours}:${minutes}:${seconds}`;
        }
        secondsElapsed++;
        localStorage.setItem('secondsElapsed', secondsElapsed);

        if (secondsElapsed === 840) {
            if (!@json((bool) ($konsultasiTerpilih ?? null)) && Object.prototype.hasOwnProperty.call(konsultasiOptions, '2')) {
                selectedJenisKonsultasi = '2';
            }
        }
    }

    function stopTimer() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
    }

    function startTimer() {
        stopTimer();
        timerInterval = setInterval(updateTimer, 1000);
    }

    function appendTambahan(formData) {
        if (!radiologiTambahan.length) return;
        formData.set('radiologi_tambahan_kirim', '1');
        formData.delete('radiologi_tambahan[]');
        selectedTambahan.forEach(function (id) { formData.append('radiologi_tambahan[]', id); });
    }

    async function promptJenisKonsultasi() {
        const availableOptions = Object.keys(konsultasiOptions);

        if (!availableOptions.length) {
            await Swal.fire({
                title: 'Biaya konsultasi tidak tersedia',
                text: 'Tidak ada jenis konsultasi dengan nama yang mengandung "Konsultasi".',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return null;
        }

        if (!availableOptions.includes(String(selectedJenisKonsultasi))) {
            selectedJenisKonsultasi = availableOptions[0];
        }

        // Card list (name + harga), see erm.partials.konsultasi-picker
        const pickerOpts = { tambahan: radiologiTambahan, tambahanSelected: selectedTambahan };
        const chosen = await window.belovaPilihKonsultasi(konsultasiItems, selectedJenisKonsultasi, pickerOpts);
        if (!chosen) {
            return null;
        }

        selectedJenisKonsultasi = chosen;
        selectedTambahan = pickerOpts.tambahanChosen || [];
        return chosen;
    }

    document.addEventListener('DOMContentLoaded', function () {
        startTimer();
    });
   $(document).ready(function () {
    $('.select2').select2({ width: '100%' });
    $('.select2-icd10').select2({
        placeholder: 'Cari kode / nama ICD-10...',
        allowClear: true,
        ajax: {
            url: '{{ route("icd10.search") }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term // search term
                };
            },
            processResults: function (data) {
                return {
                    results: data.map(item => ({
                        id: `${item.code} - ${item.description}`,
                        text: `${item.code} - ${item.description}`,
                        // A category with subcodes is shown but cannot be picked: ICD-10 coding uses the subcode
                        disabled: item.selectable === false,
                        category: item.selectable === false
                    }))
                };
            },
            cache: true
        },
        templateResult: function (item) {
            if (!item.category) return item.text;
            return $('<span>').text(item.text).append(
                $('<small class="d-block text-muted">').text('Kategori — pilih salah satu subkode di bawahnya (mis. ' + item.text.split(' ')[0] + '.x)')
            );
        },
        minimumInputLength: 2
    });

    // Diagnosa saved before as free text or as a category code: flag it, it cannot be sent to SatuSehat as is
    $('.select2-icd10').each(function () {
        var val = $(this).val();
        if (val && !/^[A-Z]\d{2}(\.\d{1,2})?\s-\s/.test(val)) {
            $(this).closest('.form-group').append('<small class="text-danger d-block">Bukan kode ICD-10 — pilih ulang dari daftar agar bisa dikirim ke SatuSehat.</small>');
        }
    });

    function updateGCS() {
        // Ambil value dari masing-masing dropdown dan konversi ke integer
        const e = parseInt(document.getElementById('e').value) || 0;
        const v = parseInt(document.getElementById('v').value) || 0;
        const m = parseInt(document.getElementById('m').value) || 0;

        // Hitung total
        const total = e + v + m;

        // Tampilkan di input readonly
        document.getElementById('hsl').value = total || '';
    }

    // Pasang event listener ke semua select
    if (document.getElementById('e') && document.getElementById('v') && document.getElementById('m')) {
    document.getElementById('e').addEventListener('change', updateGCS);
    document.getElementById('v').addEventListener('change', updateGCS);
    document.getElementById('m').addEventListener('change', updateGCS);

    // Run updateGCS once during page load
    updateGCS();
}

    if ($('#keluhan_utama').length > 0) {
        // Only set masalah_medis from keluhan_utama if it's currently empty
        if (!$('#masalah_medis').val() || $('#masalah_medis').val().trim() === '') {
            $('#masalah_medis').val($('#keluhan_utama').val());
        }

        // Update masalah_medis when keluhan_utama changes, but only if masalah_medis is empty
        $('#keluhan_utama').on('input', function () {
            if (!$('#masalah_medis').val() || $('#masalah_medis').val().trim() === '') {
                $('#masalah_medis').val($(this).val());
            }
        });
    }

    // // Saat tombol modal alergi ditekan
    // $('#btnBukaAlergi').on('click', function () {
    //     $('#modalAlergi').modal('show');
    // });

    // // Toggle semua bagian tergantung status
    //     var initialStatusAlergi = $('input[name="statusAlergi"]:checked').val(); // Ambil status yang dipilih awalnya
    
    // // Jika status alergi adalah 'ada', tampilkan semua elemen yang terkait
    // if (initialStatusAlergi === 'ada') {
    //     $('#inputKataKunciWrapper').show();
    //     $('#selectAlergiWrapper').show();
    //     $('#selectKandunganWrapper').show();
    // } else {
    //     // Jika tidak, sembunyikan elemen-elemen tersebut
    //     $('#inputKataKunciWrapper').hide();
    //     $('#selectAlergiWrapper').hide();
    //     $('#selectKandunganWrapper').hide();
    // }
    // $('input[name="statusAlergi"]').on('change', function () {
    //     if ($(this).val() === 'ada') {
    //         $('#inputKataKunciWrapper').show();
    //         $('#selectAlergiWrapper').show();
    //         $('#selectKandunganWrapper').show();
    //     } else {
    //         $('#inputKataKunciWrapper').hide();
    //         $('#selectAlergiWrapper').hide();
    //         $('#selectKandunganWrapper').hide();
    //         $('#inputKataKunci').val('');
    //         $('#selectAlergi, #selectKandungan').val(null).trigger('change');
    //     }
    // });

    function toggleRencanaTindakLanjut() {
    const pilihan = $('input[name="rtl"]:checked').val();
    // console.log('Pilihan RTL:', pilihan);  // Debug

        if (pilihan === 'Rawat Jalan') {
            $('#ranap_fields').hide();
            $('#rujuk_fields').hide();
        } else if (pilihan === 'Rawat Inap') {
            $('#ranap_fields').show();
            $('#rujuk_fields').hide();
        } else if (pilihan === 'Rujuk') {
            $('#ranap_fields').hide();
            $('#rujuk_fields').show();
        }
    }

    // Panggil saat halaman pertama kali dibuka
    toggleRencanaTindakLanjut();

    // Event listener saat radio berubah
    $('input[name="rtl"]').on('change', function () {
        toggleRencanaTindakLanjut();
    });

    

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $('#asesmen-form').on('submit', async function (e) {
        e.preventDefault();

        const jenisKonsultasi = await promptJenisKonsultasi();
        if (!jenisKonsultasi) {
            return;
        }

        let form = $(this);
        // Drawing on Status Lokalis is saved even when "Add" was not clicked
        if (typeof window.captureLokalisIfDrawn === 'function') {
            window.captureLokalisIfDrawn();
        }
        let formData = new FormData(this);
        formData.set('jenis_konsultasi', jenisKonsultasi);
        appendTambahan(formData);
        // Guard against double submit while saving
        let saveBtn = $('#btn-simpan-asesmen-dokter');
        if (saveBtn.prop('disabled')) {
            return;
        }
        let saveBtnHtml = saveBtn.html();
        saveBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span>Menyimpan...');

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json', // ✅ ensure it's parsed
            complete: function () {
                saveBtn.prop('disabled', false).html(saveBtnHtml);
            },
            success: function (response) {
                // The drawing is stored: the next Simpan must not upload the same image again
                if (typeof window.onLokalisSaved === 'function') {
                    window.onLokalisSaved();
                }
                Swal.fire({
                    title: 'Sukses!',
                    html: response.message + (response.ada_resep ? '' : '<div class="mt-2">Belum ada resep untuk pasien ini.</div>'),
                    icon: 'success',
                    showCancelButton: !!response.eresep_url,
                    confirmButtonText: response.eresep_url ? '<i class="fas fa-pills mr-1"></i>Lanjut ke E-Resep' : 'OK',
                    cancelButtonText: 'Tutup'
                }).then(function (result) {
                    if (response.eresep_url && result.value) window.location.href = response.eresep_url;
                });

                  // Reset timer dengan benar
                stopTimer(); // stop interval lama
                secondsElapsed = 0;
                localStorage.setItem('secondsElapsed', secondsElapsed);
                if (timerElement) {
                    timerElement.textContent = "00:00:00";
                }
                startTimer(); // restart timer baru
            },
            error: function (xhr) {
                Swal.fire({
                    title: 'Gagal menyimpan!',
                    html: belovaAjaxError(xhr, 'Asesmen dokter gagal disimpan.'),
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        });
    });

});

// Status Lokalis drawing: set to true once the doctor draws (or resets) on the canvas
window.__lokalisDirty = false;

// Puts the canvas image into the hidden field; returns false if the canvas cannot be exported
window.captureLokalisImage = function () {
    const canvas = document.getElementById('drawingCanvas');
    const input = document.getElementById('status_lokalis_image');
    if (!canvas || !input || !canvas.width) return false;
    try {
        input.value = canvas.toDataURL('image/png');
        return true;
    } catch (err) {
        console.error('[Status Lokalis] gambar tidak bisa diambil dari canvas', err);
        return false;
    }
};

// Called on Simpan: only sends an image when something was drawn, so plain saves do not create new files
window.captureLokalisIfDrawn = function () {
    if (window.__lokalisDirty) window.captureLokalisImage();
};

const addButton = document.getElementById('addButton');
if (addButton) {
    addButton.addEventListener('click', function () {
        if (window.captureLokalisImage()) {
            window.__lokalisDirty = true;
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', timer: 1800, showConfirmButton: false, icon: 'success', title: 'Gambar status lokalis siap disimpan' });
        } else if (window.Swal) {
            Swal.fire('Gagal', 'Gambar status lokalis tidak bisa diambil. Coba muat ulang halaman.', 'error');
        }
    });
}
</script>

<script>
window.addEventListener('load', function () {
    const canvas = document.getElementById("drawingCanvas");
    if (!canvas) return; // Exit if canvas doesn't exist
    const ctx = canvas.getContext("2d");
    // A saved drawing already contains the template, so it is used as the background
    const imagePath = "{{ asset($lokalisBackground) }}";
    // Blank template, for "Hapus coretan" (back to no marks at all, even after a drawing was saved)
    const templatePath = "{{ asset($lokalisTemplate ?? $lokalisBackground) }}";
    const templateImg = new Image();
    templateImg.src = templatePath;

    // Lets fingers / stylus draw on tablets instead of scrolling the page
    canvas.style.touchAction = 'none';

    const img = new Image();
    img.onload = function () {
        canvas.width = img.naturalWidth || img.width;
        canvas.height = img.naturalHeight || img.height;
        ctx.drawImage(img, 0, 0);

        const activeColor = document.querySelector('.lokalis-color.active');
        ctx.strokeStyle = activeColor ? activeColor.dataset.color : "#00FF00";
        const sizeSelect = document.getElementById('lokalisSize');
        ctx.lineWidth = sizeSelect ? parseInt(sizeSelect.value, 10) : 5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        let isDrawing = false;
        let lastX = 0;
        let lastY = 0;

        // Undo: a snapshot before each stroke (last 20)
        const history = [];
        const dirtyBadge = document.getElementById('lokalisDirtyBadge');
        function setDirty(dirty) {
            window.__lokalisDirty = dirty;
            if (dirtyBadge) dirtyBadge.classList.toggle('d-none', !dirty);
        }
        // Is there a stored drawing for this visit (from before, or saved in this session)?
        let drawingOnServer = {{ !empty($lokalisPath) ? 'true' : 'false' }};
        window.onLokalisSaved = function () {
            const input = document.getElementById('status_lokalis_image');
            if (input && input.value) drawingOnServer = true;
            setDirty(false);
            if (input) input.value = '';
        };

        document.querySelectorAll('.lokalis-color').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.lokalis-color').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                ctx.strokeStyle = btn.dataset.color;
            });
        });
        if (sizeSelect) {
            sizeSelect.addEventListener('change', function () { ctx.lineWidth = parseInt(sizeSelect.value, 10) || 5; });
        }

        const undoButton = document.getElementById('lokalisUndo');
        if (undoButton) {
            undoButton.addEventListener('click', function () {
                if (!history.length) return;
                ctx.putImageData(history.pop(), 0, 0);
                setDirty(history.length > 0);
            });
        }

        const fullscreenButton = document.getElementById('lokalisFullscreen');
        const fullscreenTarget = canvas.closest('.form-group');
        if (fullscreenButton && fullscreenTarget && fullscreenTarget.requestFullscreen) {
            fullscreenButton.addEventListener('click', function () {
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else {
                    fullscreenTarget.requestFullscreen().catch(function () { });
                }
            });
            document.addEventListener('fullscreenchange', function () {
                const on = document.fullscreenElement === fullscreenTarget;
                fullscreenTarget.classList.toggle('lokalis-fullscreen', on);
                fullscreenButton.innerHTML = on ? '<i class="fas fa-compress mr-1"></i>Kecilkan' : '<i class="fas fa-expand mr-1"></i>Perbesar';
            });
        } else if (fullscreenButton) {
            fullscreenButton.classList.add('d-none');
        }

        // The canvas is shrunk by CSS (img-fluid), so convert screen position to canvas pixels
        function pointFromEvent(e) {
            const rect = canvas.getBoundingClientRect();
            return {
                x: (e.clientX - rect.left) * (canvas.width / rect.width),
                y: (e.clientY - rect.top) * (canvas.height / rect.height)
            };
        }

        canvas.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            isDrawing = true;
            try {
                history.push(ctx.getImageData(0, 0, canvas.width, canvas.height));
                if (history.length > 20) history.shift();
            } catch (err) { }
            const p = pointFromEvent(e);
            lastX = p.x;
            lastY = p.y;
            try { canvas.setPointerCapture(e.pointerId); } catch (err) { }
        });

        canvas.addEventListener('pointermove', function (e) {
            if (!isDrawing) return;
            e.preventDefault();
            const p = pointFromEvent(e);
            ctx.beginPath();
            ctx.moveTo(lastX, lastY);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            lastX = p.x;
            lastY = p.y;
            setDirty(true);
        });

        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (evt) {
            canvas.addEventListener(evt, function () { isDrawing = false; });
        });

        const resetButton = document.getElementById('resetButton');
        if (resetButton) {
            resetButton.addEventListener('click', function () {
                // Undo can bring the marks back
                try {
                    history.push(ctx.getImageData(0, 0, canvas.width, canvas.height));
                    if (history.length > 20) history.shift();
                } catch (err) { }
                const blank = (templateImg.complete && templateImg.naturalWidth) ? templateImg : img;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(blank, 0, 0, canvas.width, canvas.height);
                // A drawing already on the server must be replaced by the blank template; otherwise nothing to send
                setDirty(drawingOnServer);
                const input = document.getElementById('status_lokalis_image');
                if (input) input.value = '';
            });
        }
    };
    img.onerror = function () {
        console.error('[Status Lokalis] gambar tidak bisa dimuat: ' + imagePath);
    };

    img.src = imagePath;
});
</script>

<script>
// JS to handle standalone Hasil Skincheck form (preview + server-side decode via Check URL)
document.addEventListener('DOMContentLoaded', function () {
    var fileInput = document.getElementById('qr_file_input');
    var preview = document.getElementById('qr_preview');
    var previewWrapper = document.getElementById('qr_preview_wrapper');
    var decodedLink = document.getElementById('qr_decoded_link');
    var statusEl = document.getElementById('qr_status');
    var loading = document.getElementById('qr_loading');
    var saveBtn = document.getElementById('save_skincheck');
    var resetBtn = document.getElementById('reset_skincheck');
    var hiddenUrl = document.getElementById('skincheck_url_hidden');

    var serverDecoded = null; // result from server-side decode when using Check URL
    var lastFile = null;

    if (!fileInput) return;

    fileInput.addEventListener('change', function (e) {
        var file = e.target.files[0];
        lastFile = file || null;
        serverDecoded = null;
        statusEl.textContent = '';
        decodedLink.textContent = '';
        hiddenUrl.value = '';

        if (!file) {
            previewWrapper.style.display = 'none';
            return;
        }

        // update custom file label (Bootstrap 4 custom-file)
        try {
            var label = document.querySelector('label[for="qr_file_input"].custom-file-label');
            if (!label) label = document.querySelector('.custom-file-label');
            if (label) label.textContent = file.name;
        } catch (e) {}

        // show preview only; do NOT attempt client-side decode
        var reader = new FileReader();
        reader.onload = function (ev) {
            preview.src = ev.target.result;
            previewWrapper.style.display = 'block';
            document.getElementById('qr_decoded_text').textContent = '';
        };
        reader.readAsDataURL(file);
    });

    var checkBtn = document.getElementById('check_skincheck');

    // Check button: upload file to decode endpoint and show decoded text/url (no DB save)
    checkBtn.addEventListener('click', function () {
        if (!lastFile) {
            statusEl.style.color = 'red';
            statusEl.textContent = 'Pilih file QR terlebih dahulu.';
            return;
        }

        var form = new FormData();
        form.append('qr_image', lastFile);

        loading.style.display = 'block';
        statusEl.textContent = '';

        $.ajax({
            url: '{{ route('erm.hasil_skincheck.decode') }}',
            method: 'POST',
            data: form,
            processData: false,
            contentType: false,
            success: function (res) {
                loading.style.display = 'none';
                serverDecoded = res.decoded_text || null;
                if (serverDecoded) {
                    document.getElementById('qr_decoded_text').textContent = serverDecoded;
                    if (res.url) {
                        decodedLink.href = res.url;
                        decodedLink.style.display = '';
                        decodedLink.className = 'btn btn-sm btn-success ml-2';
                        decodedLink.textContent = 'Lihat Hasil';
                    } else {
                        decodedLink.href = '#';
                        decodedLink.style.display = 'none';
                        decodedLink.textContent = '';
                        decodedLink.className = 'btn btn-sm btn-success ml-2';
                    }
                    statusEl.style.color = 'green';
                    statusEl.textContent = 'Decoded by server. You can save the skincheck.';
                    hiddenUrl.value = serverDecoded;
                } else {
                    statusEl.style.color = 'orange';
                    statusEl.textContent = 'Server could not decode the image.';
                    hiddenUrl.value = '';
                    decodedLink.href = '#';
                    decodedLink.style.display = 'none';
                    decodedLink.textContent = '';
                    decodedLink.className = 'btn btn-sm btn-success ml-2';
                }
            },
            error: function (xhr) {
                loading.style.display = 'none';
                statusEl.style.color = 'red';
                var msg = 'Gagal mendecode di server.';
                if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                statusEl.textContent = msg;
            }
        });
    });

        // Save button: upload the image and decoded text (if any)
    saveBtn.addEventListener('click', function () {
        if (!lastFile) {
            statusEl.style.color = 'red';
            statusEl.textContent = 'Pilih file QR terlebih dahulu.';
            return;
        }

        var form = new FormData();
            form.append('visitation_id', '{{ $visitation->id }}');
            form.append('pasien_id', document.getElementById('skincheck_pasien_id')?.value || '');
        form.append('qr_image', lastFile);
        // prefer serverDecoded (from Check URL) if available
        if (serverDecoded) {
            form.append('decoded_text', serverDecoded);
        }

        loading.style.display = 'block';
        statusEl.textContent = '';

        $.ajax({
            url: '{{ route('erm.hasil_skincheck.store') }}',
            method: 'POST',
            data: form,
            processData: false,
            contentType: false,
            success: function (res) {
                loading.style.display = 'none';
                statusEl.style.color = 'green';
                statusEl.textContent = 'Tersimpan ke Hasil Skincheck.';
                if (res.data?.url) {
                    decodedLink.href = res.data.url;
                    decodedLink.textContent = 'Lihat Hasil';
                    decodedLink.style.display = '';
                    decodedLink.className = 'btn btn-sm btn-success ml-2';
                }
                Swal.fire({ title: 'Sukses', text: res.message || 'Hasil skincheck tersimpan', icon: 'success' });
                // refresh riwayat table if DataTable is present, otherwise do a full reload
                try {
                    if ($.fn.DataTable && $('#riwayat-skincheck-table').length) {
                        var dt = $('#riwayat-skincheck-table').DataTable();
                        if (dt && dt.ajax) {
                            dt.ajax.reload(null, false);
                        } else {
                            setTimeout(function () { location.reload(); }, 700);
                        }
                    } else {
                        setTimeout(function () { location.reload(); }, 700);
                    }
                } catch (e) {
                    setTimeout(function () { location.reload(); }, 700);
                }
            },
            error: function (xhr) {
                loading.style.display = 'none';
                statusEl.style.color = 'red';
                var msg = 'Gagal menyimpan hasil skincheck.';
                if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                statusEl.textContent = msg;
            }
        });
    });

    resetBtn.addEventListener('click', function () {
        fileInput.value = null;
        previewWrapper.style.display = 'none';
        preview.src = '#';
        decodedLink.href = '#';
        decodedLink.textContent = '';
        decodedLink.style.display = 'none';
        statusEl.textContent = '';
        hiddenUrl.value = '';
        lastFile = null; serverDecoded = null;
    });
});
</script>

<!-- Modal for QR preview -->
<div class="modal fade" id="modalQrPreview" tabindex="-1" role="dialog" aria-labelledby="modalQrPreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalQrPreviewLabel">Preview QR</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <img id="modalQrImage" src="#" alt="QR" style="max-width:100%; height:auto;" />
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize DataTable for riwayat (AJAX-backed)
    (function () {
        $(function () {
            var tableEl = $('#riwayat-skincheck-table');
            var pasienId = $('#skincheck_pasien_id').val();
            if (!pasienId) {
                // no pasien_id available — show empty placeholder
                tableEl.find('tbody').html('<tr><td colspan="4" class="small text-muted">Belum ada pasien terpilih.</td></tr>');
                return;
            }

            if (tableEl.length && $.fn.DataTable) {
                tableEl.DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '{{ route('erm.hasil_skincheck.riwayat') }}',
                        type: 'GET',
                        data: function (d) {
                            d.pasien_id = pasienId;
                        }
                    },
                    pageLength: 5,
                    searching: false,
                    info: false,
                    ordering: true,
                    order: [[0, 'desc']],
                    columns: [
                        { data: 'created_at', name: 'created_at' },
                        {
                            data: 'qr_image',
                            name: 'qr_image',
                            render: function (data) {
                                if (data) return '<button type="button" class="btn btn-sm btn-outline-secondary btn-view-qr" data-src="' + data + '">Lihat QR</button>';
                                return '-';
                            }
                        },
                        {
                            data: 'decoded_text',
                            name: 'decoded_text',
                            render: function (data) {
                                var txt = data || '';
                                var escaped = $('<div>').text(txt).html();
                                return '<div class="small text-truncate" style="max-width:360px">' + escaped + '</div>';
                            }
                        },
                        {
                            data: 'url',
                            name: 'url',
                            render: function (data) {
                                if (data) return '<a href="' + data + '" target="_blank" class="btn btn-sm btn-outline-primary">Buka</a>';
                                return '<span class="small text-muted">-</span>';
                            }
                        }
                    ],
                    columnDefs: [
                        { orderable: false, targets: [1, 3] }
                    ]
                });
            }

            // delegated handler for Lihat QR buttons
            $(document).on('click', '.btn-view-qr', function (e) {
                e.preventDefault();
                var src = $(this).data('src');
                if (src) {
                    $('#modalQrImage').attr('src', src);
                    $('#modalQrPreview').modal('show');
                }
            });
        });
    })();
</script>

@endsection
