@extends('layouts.finance.app')
@section('title', 'Pengaturan Akuntansi')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<style>
.pg-siap { display: flex; flex-wrap: wrap; gap: 10px 26px; }
.pg-siap a, .pg-siap span.ok { display: flex; gap: 8px; align-items: flex-start; }
.pg-siap small { display: block; max-width: 230px; }
.pg-bu + .pg-bu { border-top: 1px solid rgba(128,128,128,.25); margin-top: 18px; padding-top: 18px; }
.pg-bu-kepala { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px 16px; margin-bottom: 8px; }
.pg-bu-kepala h5 { margin: 0; }
#saTabel .ak-uang { max-width: 190px; margin-left: auto; }
#pmTabel td:last-child { width: 55%; }
</style>
<div class="container-fluid ak">
    <div class="ak-kepala"><div>
        <h4>Pengaturan Akuntansi</h4>
        <p class="text-muted">Dasar pembukuan: badan usaha, kas &amp; bank, pemetaan akun, saldo awal, dan periode.</p>
    </div></div>

    @if($persiapan)
    <div class="card"><div class="card-body">
        <h5 class="mt-0">Persiapan</h5>
        <div class="pg-siap">
            @foreach($persiapan as $l)
                @if($l['selesai'])
                    <span class="ok"><i class="fas fa-check-circle text-success mt-1"></i><span>{{ $l['label'] }}</span></span>
                @else
                    <a href="{{ $l['tab'] === 'akun' ? route('akuntansi.akun') : '#' . $l['tab'] }}" @if($l['tab'] !== 'akun') data-tab="{{ $l['tab'] }}" @endif><i class="far fa-circle mt-1"></i><span>{{ $l['label'] }}<small class="text-muted">{{ $l['ket'] }}</small></span></a>
                @endif
            @endforeach
        </div>
    </div></div>
    @endif

    <div class="card"><div class="card-body">
        <ul class="nav nav-tabs mb-3" role="tablist" id="pgTab">
            @foreach(['badan-usaha' => 'Badan Usaha', 'kas-bank' => 'Kas & Bank', 'pemetaan' => 'Pemetaan Akun', 'saldo-awal' => 'Saldo Awal', 'rincian' => 'Piutang & Paket Awal', 'periode' => 'Periode'] as $k => $l)
            <li class="nav-item"><a class="nav-link" data-toggle="tab" role="tab" href="#{{ $k }}">{{ $l }}</a></li>
            @endforeach
        </ul>
        <div class="tab-content">
            <div class="tab-pane" id="badan-usaha" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px">
                    <span class="text-muted">Satu badan usaha = satu pembukuan. Laba Rugi dibagi per unit di bawahnya.</span>
                    @if($isAdmin)<button type="button" class="btn btn-primary" id="buTambah">Tambah Badan Usaha</button>@endif
                </div>
                <div id="buIsi"></div>
            </div>
            <div class="tab-pane" id="kas-bank" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px">
                    <span class="text-muted">Kas dan rekening milik sendiri. Akunnya dibuat otomatis.</span>
                    <button type="button" class="btn btn-primary" id="kbTambah">Tambah Kas/Bank</button>
                </div>
                <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Akun</th><th>Nama</th><th>Badan usaha</th><th>Jenis</th><th>Rekening</th><th>Aksi</th></tr></thead><tbody id="kbIsi"></tbody></table></div>
            </div>
            <div class="tab-pane" id="pemetaan" role="tabpanel">
                <div class="ak-saring">
                    <div class="lebar"><label for="pmCakupan">Berlaku untuk</label><select id="pmCakupan" class="form-control"></select></div>
                    <div style="flex:1 1 260px" class="text-muted pb-2">Yang kosong mengikuti aturan yang lebih umum: unit → badan usaha → semua.</div>
                    <div style="flex:0 0 auto;min-width:0">@if($isAdmin)<button type="button" class="btn btn-secondary" id="pmTerapkan">Terapkan ke bulan terbuka</button> @endif<button type="button" class="btn btn-primary" id="pmSimpan" disabled>Simpan</button></div>
                </div>
                <div class="table-responsive"><table class="table table-sm" id="pmTabel"><thead><tr><th>Transaksi</th><th>Masuk ke akun</th></tr></thead><tbody></tbody></table></div>
            </div>
            <div class="tab-pane" id="saldo-awal" role="tabpanel">
                <div class="ak-saring">
                    <div class="lebar"><label for="saBu">Badan usaha</label><select id="saBu" class="form-control pg-bu-pilih"></select></div>
                    <div style="flex:1 1 260px" class="pb-2" id="saInfo"></div>
                    <div style="flex:0 0 auto;min-width:0" id="saAksi"></div>
                </div>
                <div class="alert alert-danger ak-pesan d-none" id="saGalat"></div>
                <div class="table-responsive"><table class="table table-sm" id="saTabel"><thead><tr><th>Akun</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead><tbody></tbody><tfoot></tfoot></table></div>
            </div>
            <div class="tab-pane" id="rincian" role="tabpanel">
                <div class="ak-saring">
                    <div class="lebar"><label for="raBu">Badan usaha</label><select id="raBu" class="form-control pg-bu-pilih"></select></div>
                    <div style="flex:1 1 260px" class="pb-2" id="raInfo"></div>
                    <div style="flex:0 0 auto;min-width:0"><button type="button" class="btn btn-primary" id="raSimpan" disabled>Simpan</button></div>
                </div>
                <div class="alert alert-danger ak-pesan d-none" id="raGalat"></div>
                <div class="table-responsive mb-3"><table class="table table-sm" style="max-width:760px"><thead><tr><th>Akun</th><th class="num">Menurut rincian di bawah</th><th class="num">Menurut Saldo Awal</th><th class="num">Selisih</th></tr></thead><tbody id="raBanding"></tbody></table></div>
                <h5>Invoice yang belum lunas</h5>
                <div class="table-responsive mb-3" style="max-height:420px"><table class="table table-sm mb-0"><thead><tr><th>Tanggal</th><th>Invoice</th><th>Pasien</th><th class="num">Sisa</th><th style="width:240px">Piutang</th></tr></thead><tbody id="raPiutang"></tbody></table></div>
                <h5>Paket yang sesinya belum habis</h5>
                <div class="table-responsive" style="max-height:420px"><table class="table table-sm mb-0"><thead><tr><th>Tanggal beli</th><th>Invoice</th><th>Pasien</th><th>Paket</th><th class="num">Sisa sesi</th><th class="num">Nilai</th></tr></thead><tbody id="raPaket"></tbody></table></div>
            </div>
            <div class="tab-pane" id="periode" role="tabpanel">
                <div class="ak-saring">
                    <div class="lebar"><label for="prBu">Badan usaha</label><select id="prBu" class="form-control pg-bu-pilih"></select></div>
                    <div><label for="prTahun">Tahun</label><select id="prTahun" class="form-control"></select></div>
                    <div style="flex:1 1 260px" class="text-muted pb-2">Bulan yang ditutup tidak bisa menerima jurnal. Yang menutup dan membuka: Admin.</div>
                </div>
                <div class="table-responsive"><table class="table table-sm" id="prTabel"><thead><tr><th>Bulan</th><th>Status</th><th class="num">Jurnal disetujui</th><th class="num">Belum selesai</th><th>Ditutup oleh</th><th>Aksi</th></tr></thead><tbody></tbody></table></div>
            </div>
        </div>
    </div></div>
</div>

<div class="modal fade ak" id="buModal" tabindex="-1" role="dialog" aria-labelledby="buJudul" aria-hidden="true"><div class="modal-dialog" role="document"><form class="modal-content" id="buForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="buJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <div class="form-group"><label for="buNama">Nama badan usaha</label><input id="buNama" class="form-control" maxlength="150" placeholder="CV …" required></div>
        <div class="form-row">
            <div class="form-group col-6"><label for="buKode">Kode singkat</label><input id="buKode" class="form-control text-uppercase" maxlength="6" required><small class="text-muted" id="buContoh"></small></div>
            <div class="form-group col-6"><label for="buMulai">Pembukuan mulai</label><input type="date" id="buMulai" class="form-control" required><small class="text-muted">Tanggal 1. Tidak ada jurnal sebelumnya.</small></div>
        </div>
        <div class="form-group"><label for="buNpwp">NPWP (boleh kosong)</label><input id="buNpwp" class="form-control" maxlength="30"></div>
        <div class="custom-control custom-checkbox mb-1"><input type="checkbox" class="custom-control-input" id="buPkp"><label class="custom-control-label" for="buPkp">Pengusaha Kena Pajak (PKP)</label></div>
        <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="buAktif"><label class="custom-control-label" for="buAktif">Aktif</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>

<div class="modal fade ak" id="unModal" tabindex="-1" role="dialog" aria-labelledby="unJudul" aria-hidden="true"><div class="modal-dialog" role="document"><form class="modal-content" id="unForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="unJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <div class="form-group"><label for="unBu">Badan usaha</label><select id="unBu" class="form-control pg-bu-pilih"></select></div>
        <div class="form-group" id="unJenisBox"><label for="unJenis">Jenis</label><select id="unJenis" class="form-control"><option value="klinik">Klinik</option><option value="kos">Kos</option></select></div>
        <div class="form-group" id="unKlinikBox"><label for="unKlinik">Klinik</label><select id="unKlinik" class="form-control"><option value="">Pilih klinik</option>@foreach($klinik as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach</select></div>
        <div class="form-group"><label for="unNama">Nama unit</label><input id="unNama" class="form-control" maxlength="150" required></div>
        <div class="custom-control custom-checkbox" id="unAktifBox"><input type="checkbox" class="custom-control-input" id="unAktif"><label class="custom-control-label" for="unAktif">Aktif</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>

<div class="modal fade ak" id="kbModal" tabindex="-1" role="dialog" aria-labelledby="kbJudul" aria-hidden="true"><div class="modal-dialog" role="document"><form class="modal-content" id="kbForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="kbJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <div class="form-row">
            <div class="form-group col-7"><label for="kbBu">Badan usaha</label><select id="kbBu" class="form-control pg-bu-pilih"></select></div>
            <div class="form-group col-5"><label for="kbJenis">Jenis</label><select id="kbJenis" class="form-control">@foreach(\App\Models\Akuntansi\KasBank::JENIS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        </div>
        <div class="form-group"><label for="kbNama">Nama</label><input id="kbNama" class="form-control" maxlength="150" placeholder="Misalnya Kas Kasir Premiere atau BCA Operasional" required></div>
        <div id="kbRekening">
            <div class="form-row">
                <div class="form-group col-5"><label for="kbBank">Bank</label><input id="kbBank" class="form-control" maxlength="100"></div>
                <div class="form-group col-7"><label for="kbNo">Nomor rekening</label><input id="kbNo" class="form-control" maxlength="50"></div>
            </div>
            <div class="form-group"><label for="kbAtas">Atas nama</label><input id="kbAtas" class="form-control" maxlength="150"></div>
        </div>
        <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="kbAktif"><label class="custom-control-label" for="kbAktif">Aktif</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi')), IS_ADMIN = @json($isAdmin), BU = @json($badanUsaha), KAS = @json($kasBank);
    var JENIS_KAS = @json(\App\Models\Akuntansi\KasBank::JENIS), JENIS_UNIT = @json(\App\Models\Akuntansi\Unit::JENIS), ubah = null, KOSONG = '<p class="text-muted mb-0">Tambahkan badan usahanya dulu.</p>';
    function bu(id) { return BU.filter(function (b) { return b.id === +id; })[0]; }
    function val(id) { return ($('#' + id).val() || '').trim(); }
    function cek(id, v) { return v === undefined ? $('#' + id).is(':checked') : $('#' + id).prop('checked', v); }
    function mati(b) { return b ? '' : ' <span class="badge badge-soft-secondary">Nonaktif</span>'; }
    $('.pg-bu-pilih').html(BU.map(function (b) { return '<option value="' + b.id + '">' + AK.esc(b.nama) + (b.is_active ? '' : ' (nonaktif)') + '</option>'; }).join(''));

    // ---------- tabs: the open one is in the address, so a saved form comes back to it
    function tab(nama) { $('#pgTab a[href="#' + nama + '"]').tab('show'); }
    function muatUlang(pesan) { Swal.fire({ icon: 'success', title: pesan, timer: 1000, showConfirmButton: false }).then(function () { window.location.reload(); }); }
    var MUAT = { pemetaan: muatPemetaan, 'saldo-awal': muatSaldo, rincian: muatRincian, periode: muatPeriode };
    $('#pgTab a').on('shown.bs.tab', function () {
        var nama = $(this).attr('href').slice(1);
        window.history.replaceState(null, '', '?tab=' + nama);
        if (MUAT[nama]) MUAT[nama]();
    });
    $('[data-tab]').on('click', function (e) { e.preventDefault(); tab($(this).data('tab')); });

    // ---------- companies and units
    $('#buIsi').html(BU.map(function (b) {
        return '<div class="pg-bu"><div class="pg-bu-kepala"><div><h5>' + AK.esc(b.nama) + mati(b.is_active) + '</h5><span class="text-muted">Kode ' + AK.esc(b.kode) + ' · mulai ' + AK.tanggal(b.mulai) + ' · ' + (b.is_pkp ? 'PKP' : 'Bukan PKP') + (b.npwp ? ' · NPWP ' + AK.esc(b.npwp) : '') + '</span></div>'
            + (IS_ADMIN ? '<div class="btn-group btn-group-sm align-self-start"><button type="button" class="btn btn-secondary" data-un-tambah="' + b.id + '">Tambah Unit</button><button type="button" class="btn btn-info" data-bu-ubah="' + b.id + '">Ubah</button><button type="button" class="btn btn-danger" data-bu-hapus="' + b.id + '">Hapus</button></div>' : '') + '</div>'
            + '<div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Unit</th><th>Jenis</th>' + (IS_ADMIN ? '<th style="width:150px">Aksi</th>' : '') + '</tr></thead><tbody>' + b.unit.map(function (u) {
                return '<tr><td>' + AK.esc(u.nama) + mati(u.is_active) + '</td><td>' + JENIS_UNIT[u.jenis] + '</td>' + (IS_ADMIN ? '<td><div class="btn-group btn-group-sm"><button type="button" class="btn btn-info" data-un-ubah="' + u.id + '">Ubah</button>' + (u.jenis === 'umum' ? '' : '<button type="button" class="btn btn-danger" data-un-hapus="' + u.id + '">Hapus</button>') + '</div></td>' : '') + '</tr>';
            }).join('') + '</tbody></table></div></div>';
    }).join('') || '<p class="text-muted mb-0">Belum ada badan usaha.' + (IS_ADMIN ? '' : ' Admin yang menambahkannya.') + '</p>');

    function simpan(form, url, data) {
        var $f = $(form);
        AK.kunci($f.find('.modal-footer .btn-primary'), AK.kirim(ubah ? 'PUT' : 'POST', BASE + url + (ubah ? '/' + ubah.id : ''), data, $f.find('.galat'))).done(function (r) { $f.closest('.modal').modal('hide'); muatUlang(r.message); });
    }
    function hapus(url, judul, nama) { AK.tanya(judul, nama, 'Hapus').then(function (r) { if (r.value) AK.kirim('DELETE', BASE + url).done(function (r) { muatUlang(r.message); }); }); }
    function contoh() { $('#buContoh').text('Nomor jurnal: JU/' + (val('buKode').toUpperCase() || 'KODE') + '/2027/01/0001'); }

    function bukaBu(b) {
        ubah = b; $('#buForm .galat').addClass('d-none'); $('#buJudul').text(b ? 'Ubah badan usaha' : 'Tambah badan usaha');
        $('#buNama').val(b ? b.nama : ''); $('#buKode').val(b ? b.kode : ''); $('#buMulai').val(b ? b.mulai : '2027-01-01'); $('#buNpwp').val(b ? b.npwp : '');
        cek('buPkp', b ? b.is_pkp : false); cek('buAktif', b ? b.is_active : true); contoh(); $('#buModal').modal('show');
    }
    $('#buTambah').on('click', function () { bukaBu(null); });
    $('#buKode').on('input', contoh);
    $('#buForm').on('submit', function (e) { e.preventDefault(); simpan(this, '/badan-usaha', { nama: val('buNama'), kode: val('buKode'), npwp: val('buNpwp') || null, tanggal_mulai: val('buMulai'), is_pkp: cek('buPkp'), is_active: cek('buAktif') }); });

    function klinikBox() { $('#unKlinikBox').toggleClass('d-none', $('#unJenis').val() !== 'klinik' || !!(ubah && ubah.jenis === 'umum')); }
    function bukaUnit(u, buId) {
        ubah = u; var umum = !!(u && u.jenis === 'umum');
        $('#unForm .galat').addClass('d-none'); $('#unJudul').text(u ? 'Ubah unit' : 'Tambah unit');
        $('#unBu').val(u ? u.badan_usaha_id : buId).prop('disabled', umum); $('#unJenis').val(u && !umum ? u.jenis : 'klinik'); $('#unKlinik').val(u ? u.klinik_id || '' : ''); $('#unNama').val(u ? u.nama : '');
        cek('unAktif', u ? u.is_active : true); $('#unJenisBox, #unAktifBox').toggleClass('d-none', umum); klinikBox(); $('#unModal').modal('show');
    }
    function unit(id) { var h = null; BU.forEach(function (b) { b.unit.forEach(function (u) { if (u.id === +id) h = u; }); }); return h; }
    $('#unJenis').on('change', klinikBox);
    $('#unKlinik').on('change', function () { if (this.value) $('#unNama').val($(this).find(':selected').text()); });
    $('#unForm').on('submit', function (e) { e.preventDefault(); simpan(this, '/unit', { badan_usaha_id: $('#unBu').val(), jenis: ubah && ubah.jenis === 'umum' ? 'umum' : $('#unJenis').val(), klinik_id: $('#unKlinik').val() || null, nama: val('unNama'), is_active: cek('unAktif') }); });
    $('#buIsi').on('click', '[data-bu-ubah]', function () { bukaBu(bu($(this).data('bu-ubah'))); })
        .on('click', '[data-bu-hapus]', function () { var b = bu($(this).data('bu-hapus')); hapus('/badan-usaha/' + b.id, 'Hapus badan usaha?', b.nama + ' dan unit di bawahnya'); })
        .on('click', '[data-un-tambah]', function () { bukaUnit(null, $(this).data('un-tambah')); })
        .on('click', '[data-un-ubah]', function () { bukaUnit(unit($(this).data('un-ubah'))); })
        .on('click', '[data-un-hapus]', function () { var u = unit($(this).data('un-hapus')); hapus('/unit/' + u.id, 'Hapus unit?', u.nama); });

    // ---------- kas & bank
    $('#kbTambah').prop('disabled', !BU.length);
    $('#kbIsi').html(KAS.map(function (k) {
        return '<tr><td>' + AK.esc(k.akun.kode) + '</td><td>' + AK.esc(k.nama) + mati(k.is_active) + '</td><td>' + AK.esc(bu(k.badan_usaha_id).nama) + '</td><td>' + JENIS_KAS[k.jenis] + '</td><td>' + AK.esc([k.nama_bank, k.no_rekening].filter(Boolean).join(' ')) + (k.atas_nama ? '<br><small class="text-muted">a.n. ' + AK.esc(k.atas_nama) + '</small>' : '') + '</td>'
            + '<td><div class="btn-group btn-group-sm"><button type="button" class="btn btn-info" data-ubah="' + k.id + '">Ubah</button><button type="button" class="btn btn-danger" data-hapus="' + k.id + '">Hapus</button></div></td></tr>';
    }).join('') || '<tr><td colspan="6" class="text-muted">' + (BU.length ? 'Belum ada kas atau rekening.' : 'Tambahkan badan usahanya dulu.') + '</td></tr>');
    function rekening() { $('#kbRekening').toggleClass('d-none', $('#kbJenis').val() === 'kas'); }
    function bukaKas(k) {
        ubah = k; $('#kbForm .galat').addClass('d-none'); $('#kbJudul').text(k ? 'Ubah kas/bank' : 'Tambah kas/bank');
        $('#kbBu').val(k ? k.badan_usaha_id : BU[0].id); $('#kbJenis').val(k ? k.jenis : 'bank'); $('#kbNama').val(k ? k.nama : ''); $('#kbBank').val(k ? k.nama_bank : ''); $('#kbNo').val(k ? k.no_rekening : ''); $('#kbAtas').val(k ? k.atas_nama : '');
        cek('kbAktif', k ? k.is_active : true); rekening(); $('#kbModal').modal('show');
    }
    function kas(id) { return KAS.filter(function (k) { return k.id === +id; })[0]; }
    $('#kbJenis').on('change', rekening);
    $('#kbTambah').on('click', function () { bukaKas(null); });
    $('#kbIsi').on('click', '[data-ubah]', function () { bukaKas(kas($(this).data('ubah'))); }).on('click', '[data-hapus]', function () { var k = kas($(this).data('hapus')); hapus('/kas-bank/' + k.id, 'Hapus kas/bank?', k.nama + ' beserta akunnya'); });
    $('#kbForm').on('submit', function (e) {
        e.preventDefault(); var tunai = $('#kbJenis').val() === 'kas';
        simpan(this, '/kas-bank', { badan_usaha_id: $('#kbBu').val(), jenis: $('#kbJenis').val(), nama: val('kbNama'), nama_bank: tunai ? null : val('kbBank') || null, no_rekening: tunai ? null : val('kbNo') || null, atas_nama: tunai ? null : val('kbAtas') || null, is_active: cek('kbAktif') });
    });

    // ---------- mapping: one scope at a time, only what changed is sent
    $('#pmCakupan').html(BU.map(function (b) {
        return '<option value="' + b.id + '|0">' + AK.esc(b.nama) + '</option>' + b.unit.map(function (u) { return '<option value="' + b.id + '|' + u.id + '">&nbsp;&nbsp;&nbsp;' + AK.esc(b.kode + ' · ' + u.nama) + '</option>'; }).join('');
    }).join('') + '<option value="0|0">Semua badan usaha</option>');
    function cakupan() { var c = ($('#pmCakupan').val() || '0|0').split('|'); return { badan_usaha_id: +c[0], unit_id: +c[1] }; }
    function muatPemetaan() {
        var c = cakupan(), $b = $('#pmTabel tbody');
        $('#pmSimpan').prop('disabled', true);
        $.getJSON(BASE + '/pemetaan', c).done(function (r) {
            var grup = '';
            $b.html(r.akun.length ? r.baris.map(function (p, i) {
                var kosong = p.ikut ? 'Mengikuti: ' + p.ikut : c.badan_usaha_id ? 'Belum diisi' : 'Diisi per badan usaha';
                var h = p.grup !== grup ? '<tr class="grup"><td colspan="2">' + AK.esc(p.grup) + '</td></tr>' : ''; grup = p.grup;
                return h + '<tr><td>' + AK.esc(p.label) + '</td><td><select class="form-control" aria-label="' + AK.esc(p.label) + '" data-kunci="' + p.kunci + '" data-rujukan="' + p.rujukan + '" data-lama="' + (p.akun_id || '') + '"><option value="">' + AK.esc(kosong) + '</option>'
                    + r.akun.filter(function (a) { return p.kategori.indexOf(a.kategori) >= 0; }).map(function (a) { return '<option value="' + a.id + '"' + (a.id === p.akun_id ? ' selected' : '') + '>' + AK.esc(a.label) + '</option>'; }).join('') + '</select></td></tr>';
            }).join('') : '<tr><td colspan="2" class="text-muted">Pasang dulu daftar akunnya di halaman Daftar Akun.</td></tr>');
        }).fail(function () { $b.html('<tr><td colspan="2" class="text-danger">Pemetaan gagal dimuat. Muat ulang halaman.</td></tr>'); });
    }
    function berubah() { return $('#pmTabel select').filter(function () { return String($(this).data('lama')) !== this.value; }); }
    $('#pmCakupan').data('lalu', $('#pmCakupan').val()).on('change', function () {
        var $s = $(this), baru = $s.val();
        function pindah() { $s.data('lalu', baru); muatPemetaan(); }
        if (!berubah().length) return pindah();
        AK.tanya('Tinggalkan perubahan?', 'Pemetaan yang belum disimpan akan hilang.', 'Tinggalkan').then(function (r) { if (r.value) pindah(); else $s.val($s.data('lalu')); });
    });
    $('#pmTabel').on('change', 'select', function () { $('#pmSimpan').prop('disabled', !berubah().length); });
    $('#pmSimpan').on('click', function () {
        var isi = berubah().map(function () { return { kunci: $(this).data('kunci'), rujukan: String($(this).data('rujukan')), akun_id: this.value || null }; }).get();
        AK.kunci($(this), AK.kirim('POST', BASE + '/pemetaan', $.extend(cakupan(), { isi: isi }))).done(function (r) { muatUlang(r.message); });
    });

    $('#pmTerapkan').on('click', function () {
        var $b = $(this);
        if (berubah().length) { Swal.fire('Simpan dulu', 'Pemetaan yang diubah belum disimpan.', 'info'); return; }
        AK.tanya('Terapkan ke bulan terbuka?', 'Jurnal otomatis di semua bulan yang belum ditutup dibuat ulang memakai pemetaan sekarang. Bulan yang sudah ditutup tidak berubah.', 'Terapkan').then(function (r) {
            if (r.value) AK.kunci($b, AK.kirim('POST', BASE + '/proses', { pemetaan: true })).done(function (r) { AK.beres(r.message); });
        });
    });

    // ---------- what the opening receivables and packages are made of
    function muatRincian() {
        var $i = $('#raInfo');
        $('#raSimpan').prop('disabled', true); $('#raGalat').addClass('d-none');
        if (!BU.length) { $i.html(KOSONG); return; }
        $i.html('<span class="text-muted">Menghitung…</span>');
        $.getJSON(BASE + '/rincian-awal/' + $('#raBu').val()).done(function (r) {
            $i.html('<span class="text-muted">Dihitung sistem per ' + AK.tanggal(r.tanggal) + '. Periksa, ganti piutangnya bila perlu, lalu simpan. Totalnya diisi di tab Saldo Awal.</span>' + (r.disimpan ? ' <span class="badge badge-soft-success">Tersimpan</span>' : ' <span class="badge badge-soft-warning">Belum disimpan</span>')
                + (r.tanpa_invoice ? '<div class="text-danger">Ada piutang tanpa invoice Rp ' + AK.uang(r.tanpa_invoice) + '. Tidak termasuk di sini; periksa di halaman Piutang.</div>' : ''));
            $('#raBanding').html(r.banding.map(function (b) { var s = b.rincian - b.saldo; return '<tr><td>' + AK.esc(b.akun) + '</td><td class="num">' + AK.uang(b.rincian) + '</td><td class="num">' + AK.uang(b.saldo) + '</td><td class="num">' + (s ? '<span class="text-danger">' + AK.uang(s) + '</span>' : '0') + '</td></tr>'; }).join(''));
            $('#raPiutang').html(r.piutang.map(function (p) {
                return '<tr data-id="' + p.id + '"><td class="text-nowrap">' + AK.tanggal(p.tanggal) + '</td><td>' + AK.esc(p.nomor) + '</td><td>' + AK.esc(p.pasien) + '</td><td class="num">' + AK.uang(p.nilai) + '</td><td><select class="form-control form-control-sm" aria-label="Piutang ' + AK.esc(p.nomor) + '">' + (p.akun_id ? '' : '<option value="">Belum dipetakan</option>') + r.pilihan.map(function (a) { return '<option value="' + a.id + '"' + (a.id === p.akun_id ? ' selected' : '') + '>' + AK.esc(a.label) + '</option>'; }).join('') + '</select></td></tr>';
            }).join('') || '<tr><td colspan="5" class="text-muted">Tidak ada.</td></tr>');
            $('#raPaket').html(r.paket.map(function (p) { return '<tr><td class="text-nowrap">' + AK.tanggal(p.tanggal) + '</td><td>' + AK.esc(p.nomor) + '</td><td>' + AK.esc(p.pasien) + '</td><td>' + AK.esc(p.nama) + '</td><td class="num">' + p.sisa + ' dari ' + p.total + '</td><td class="num">' + AK.uang(p.nilai) + '</td></tr>'; }).join('') || '<tr><td colspan="6" class="text-muted">Tidak ada.</td></tr>');
            $('#raSimpan').prop('disabled', !r.piutang.length && !r.paket.length);
        }).fail(function () { $i.html('<span class="text-danger">Rincian gagal dimuat. Muat ulang halaman.</span>'); });
    }
    $('#raBu').on('change', muatRincian);
    $('#raSimpan').on('click', function () {
        var akun = {};
        $('#raPiutang tr[data-id]').each(function () { var v = $(this).find('select').val(); if (v) akun[$(this).data('id')] = +v; });
        AK.kunci($(this), AK.kirim('POST', BASE + '/rincian-awal/' + $('#raBu').val(), { akun: akun }, $('#raGalat'))).done(function (r) { AK.beres(r.message); muatRincian(); });
    });

    // ---------- opening balance
    var SA = null;
    function muatSaldo() {
        if (!BU.length) { $('#saTabel').addClass('d-none'); $('#saInfo').html(KOSONG); return; }
        $('#saGalat').addClass('d-none');
        $.getJSON(BASE + '/saldo-awal/' + $('#saBu').val()).done(function (r) {
            SA = r; var j = r.jurnal, kunci = j && !j.bisa_diubah, grup = '';
            $('#saInfo').html('<span class="text-muted">Per ' + AK.tanggal(r.tanggal) + '. Isi saldo akhir hari sebelumnya.</span>' + (j ? ' ' + AK.status(j.status, j.status_label) + ' <a href="' + BASE + '/jurnal?buka=' + j.id + '">' + AK.esc(j.nomor || 'Lihat jurnalnya') + '</a>' : '')
                + (j && j.alasan_tolak ? '<div class="text-danger">Ditolak: ' + AK.esc(j.alasan_tolak) + '</div>' : '') + (j && j.status === 'disetujui' ? '<div class="text-muted">Untuk mengoreksi, balik jurnalnya lalu isi ulang di sini.</div>' : ''));
            $('#saAksi').html(kunci || !r.akun.length ? '' : '<button type="button" class="btn btn-info" data-sa="0">Simpan Draf</button> <button type="button" class="btn btn-primary" data-sa="1">Simpan &amp; Ajukan</button>');
            function isian(a, sisi) { var s = AK.dariServer(a[sisi]); return kunci ? (s ? AK.uang(s) : '') : '<input class="form-control form-control-sm ak-uang sa-' + sisi + '" inputmode="decimal" aria-label="' + sisi + ' ' + AK.esc(a.label) + '" value="' + (s ? AK.uang(s) : '') + '">'; }
            $('#saTabel tbody').html(r.akun.map(function (a) {
                var h = a.kategori !== grup ? '<tr class="grup"><td colspan="3">' + AK.esc(a.kategori) + '</td></tr>' : ''; grup = a.kategori;
                return h + '<tr data-akun="' + a.id + '"><td>' + AK.esc(a.label) + '</td><td class="num">' + isian(a, 'debit') + '</td><td class="num">' + isian(a, 'kredit') + '</td></tr>';
            }).join('') || '<tr><td colspan="3" class="text-muted">Pasang dulu daftar akunnya di halaman Daftar Akun.</td></tr>');
            jumlah();
        }).fail(function () { $('#saInfo').html('<span class="text-danger">Saldo awal gagal dimuat. Muat ulang halaman.</span>'); });
    }
    function jumlah() {
        var d = 0, k = 0, kunci = SA.jurnal && !SA.jurnal.bisa_diubah;
        if (kunci) SA.akun.forEach(function (a) { d += AK.dariServer(a.debit); k += AK.dariServer(a.kredit); });
        else $('#saTabel tr[data-akun]').each(function () { d += AK.sen($(this).find('.sa-debit').val()) || 0; k += AK.sen($(this).find('.sa-kredit').val()) || 0; });
        var s = d - k;
        $('#saTabel tfoot').html(!SA.akun.length ? '' : (s ? '<tr><td>' + AK.esc(SA.selisih || 'Selisih') + ' <small class="text-muted">selisih, terisi otomatis</small></td><td class="num">' + (s < 0 ? AK.uang(-s) : '') + '</td><td class="num">' + (s > 0 ? AK.uang(s) : '') + '</td></tr>' : '')
            + '<tr><th>Total</th><th class="num">' + AK.uang(Math.max(d, k)) + '</th><th class="num">' + AK.uang(Math.max(d, k)) + '</th></tr>');
    }
    $('#saBu').on('change', muatSaldo);
    $('#saTabel').on('input blur', '.ak-uang', jumlah);
    $('#saAksi').on('click', '[data-sa]', function () {
        var ajukan = $(this).data('sa') === 1, salah = false, $g = $('#saGalat');
        var baris = $('#saTabel tr[data-akun]').map(function () {
            var d = AK.sen($(this).find('.sa-debit').val()), k = AK.sen($(this).find('.sa-kredit').val());
            if (d === null || k === null) salah = true;
            return d || k ? { akun_id: $(this).data('akun'), debit: AK.kirimUang(d || 0), kredit: AK.kirimUang(k || 0) } : null;
        }).get();
        if (salah) { $g.text('Ada nominal yang tidak terbaca. Contoh yang benar: 1.500.000 atau 1.500.000,50').removeClass('d-none'); return; }
        if (!baris.length) { $g.text('Belum ada saldo yang diisi.').removeClass('d-none'); return; }
        AK.kunci($('#saAksi button'), AK.kirim('POST', BASE + '/saldo-awal/' + $('#saBu').val(), { baris: baris }, $g).then(function (r) {
            return ajukan ? AK.kirim('POST', BASE + '/jurnal/' + r.id + '/ajukan', {}, $g) : r;
        })).done(function (r) { AK.beres(r.message); muatSaldo(); });
    });

    // ---------- months
    function muatPeriode() {
        var $b = $('#prTabel tbody');
        if (!BU.length) { $b.html('<tr><td colspan="6" class="text-muted">Tambahkan badan usahanya dulu.</td></tr>'); return; }
        $.getJSON(BASE + '/periode/' + $('#prBu').val(), { tahun: $('#prTahun').val() }).done(function (r) {
            $('#prTahun').html(r.pilihan.map(function (t) { return '<option' + (t === r.tahun ? ' selected' : '') + '>' + t + '</option>'; }).join(''));
            var tutup = r.periode.filter(function (p) { return p.tutup; }), akhir = tutup.length ? tutup[tutup.length - 1].id : null, pertama = r.periode.filter(function (p) { return !p.tutup; })[0];
            $b.html(r.periode.map(function (p) {
                var aksi = !IS_ADMIN ? '' : p.id === akhir ? '<button type="button" class="btn btn-warning btn-sm" data-pr="buka">Buka Kembali</button>' : pertama && p.id === pertama.id && p.selesai ? '<button type="button" class="btn btn-primary btn-sm" data-pr="tutup">Tutup Bulan</button>' : '';
                return '<tr data-id="' + p.id + '" data-label="' + AK.esc(p.label) + '"><td>' + AK.esc(p.label) + '</td><td>' + (p.tutup ? '<span class="badge badge-soft-secondary">Ditutup</span>' : '<span class="badge badge-soft-success">Terbuka</span>') + '</td><td class="num">' + p.disetujui + '</td><td class="num">' + (p.belum || '') + '</td><td>' + AK.esc(p.oleh) + '</td><td>' + aksi + '</td></tr>';
            }).join(''));
        }).fail(function () { $b.html('<tr><td colspan="6" class="text-danger">Periode gagal dimuat. Muat ulang halaman.</td></tr>'); });
    }
    $('#prBu, #prTahun').on('change', muatPeriode);
    $('#prTabel').on('click', '[data-pr]', function () {
        var $tr = $(this).closest('tr'), url = BASE + '/periode/' + $tr.data('id'), label = $tr.data('label');
        function kirim(aksi, data) { AK.kirim('POST', url + '/' + aksi, data).done(function (r) { AK.beres(r.message); muatPeriode(); }); }
        if ($(this).data('pr') === 'tutup') AK.tanya('Tutup ' + label + '?', 'Setelah ditutup, tidak ada jurnal yang bisa masuk ke bulan ini.', 'Tutup Bulan').then(function (r) { if (r.value) kirim('tutup', {}); });
        else AK.tanyaAlasan('Buka kembali ' + label + '?', '', 'Buka Kembali').then(function (r) { if (r.value) kirim('buka', { alasan: r.value }); });
    });

    var awal = new URLSearchParams(window.location.search).get('tab');
    tab($('#pgTab a[href="#' + (/^[a-z-]+$/.test(awal || '') ? awal : 'badan-usaha') + '"]').length ? awal || 'badan-usaha' : 'badan-usaha');
});
</script>
@endsection
