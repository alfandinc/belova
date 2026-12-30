@extends('layouts.finance.app')
@section('title', 'Kas & Bank')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<style>
.ks-saldo { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
.ks-saldo button { flex: 1 1 190px; max-width: 280px; text-align: left; padding: 10px 14px; border: 1px solid rgba(128,128,128,.3); border-radius: 4px; background: transparent; color: inherit; }
.ks-saldo button.aktif { border-color: var(--primary, #1761fd); box-shadow: inset 0 0 0 1px var(--primary, #1761fd); }
.ks-saldo small { display: block; } .ks-saldo b { font-size: 17px; font-variant-numeric: tabular-nums; }
.ks-aksi { display: flex; flex-wrap: wrap; gap: 8px; }
#ksCairIsi td { padding: 6px; } #ksCairIsi .ak-uang { max-width: 170px; margin-left: auto; }
</style>
<div class="container-fluid ak">
    <div class="ak-kepala">
        <div>
            <h4>Kas &amp; Bank</h4>
            <p class="text-muted">Pembayaran pasien masuk sendiri. Yang dicatat di sini: setoran, pencairan, dan uang lain.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap:10px"><span class="text-muted" id="ksProses"></span><button type="button" class="btn btn-secondary" id="ksJalankan">Proses sekarang</button></div>
    </div>

    @if($badanUsaha->isEmpty())
    <div class="card"><div class="card-body">Belum ada badan usaha. Tambahkan di <a href="{{ route('akuntansi.pengaturan') }}">Pengaturan Akuntansi</a>.</div></div>
    @else
    <div class="card"><div class="card-body">
        <div class="ak-saring">
            <div class="lebar"><label for="ksBu">Badan usaha</label><select id="ksBu" class="form-control">@foreach($badanUsaha as $b)<option value="{{ $b->id }}">{{ $b->nama }}</option>@endforeach</select></div>
            <div class="ks-aksi" style="flex:1 1 auto;justify-content:flex-end">
                <button type="button" class="btn btn-primary" data-ks="kas_masuk">Kas Masuk</button>
                <button type="button" class="btn btn-primary" data-ks="kas_keluar">Kas Keluar</button>
                <button type="button" class="btn btn-info" data-ks="transfer">Setor / Transfer</button>
                <button type="button" class="btn btn-info" data-ks="cair">Pencairan</button>
            </div>
        </div>
        <div class="ks-saldo" id="ksSaldo"></div>

        <div id="ksMenunggu" class="d-none mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px"><h5 class="m-0">Belum disetujui</h5>@if($isAdmin)<button type="button" class="btn btn-success btn-sm" id="ksSetujui" disabled>Setujui yang dipilih</button>@endif</div>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr>@if($isAdmin)<th style="width:30px"><input type="checkbox" id="ksSemua" aria-label="Pilih semua"></th>@endif<th>Tanggal</th><th>Kas</th><th>Keterangan</th><th class="num">Masuk</th><th class="num">Keluar</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="ksMenungguIsi"></tbody></table></div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-end mb-2" style="gap:8px">
            <h5 class="m-0" id="ksNama">Mutasi</h5>
            <div class="d-flex" style="gap:8px"><input type="date" id="ksDari" class="form-control" aria-label="Dari tanggal"><input type="date" id="ksSampai" class="form-control" aria-label="Sampai tanggal"></div>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Tanggal</th><th>Nomor</th><th>Keterangan</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Saldo</th></tr></thead><tbody id="ksMutasi"></tbody></table></div>
    </div></div>
    @endif
</div>

<div class="modal fade ak" id="ksModal" role="dialog" aria-labelledby="ksJudul" aria-hidden="true" data-backdrop="static"><div class="modal-dialog" role="document"><form class="modal-content" id="ksForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="ksJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <div class="form-row">
            <div class="form-group col-6"><label for="ksTanggal">Tanggal</label><input type="date" id="ksTanggal" class="form-control" required></div>
            <div class="form-group col-6"><label for="ksJumlah">Jumlah (Rp)</label><input id="ksJumlah" class="form-control ak-uang" inputmode="decimal" required></div>
        </div>
        <div class="form-group"><label for="ksKas" id="ksKasLabel"></label><select id="ksKas" class="form-control"></select></div>
        <div class="form-group"><label for="ksAkun" id="ksAkunLabel"></label><select id="ksAkun" class="form-control"></select></div>
        <div class="form-group"><label for="ksUnit">Unit</label><select id="ksUnit" class="form-control"></select><small class="text-muted">Biaya bersama masuk ke unit Umum.</small></div>
        <div class="form-group"><label for="ksKet">Keterangan</label><input id="ksKet" class="form-control" maxlength="500" required></div>
        <div class="form-row">
            <div class="form-group col-6"><label for="ksRef">Nomor nota (boleh kosong)</label><input id="ksRef" class="form-control" maxlength="100"></div>
            <div class="form-group col-6"><label for="ksFoto">Foto bukti (boleh kosong)</label><input type="file" id="ksFoto" class="form-control-file" accept="image/*,application/pdf"><small class="text-muted" id="ksFotoInfo"></small></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Ajukan</button></div>
</form></div></div>

<div class="modal fade ak" id="ksTrModal" role="dialog" aria-labelledby="ksTrJudul" aria-hidden="true" data-backdrop="static"><div class="modal-dialog" role="document"><form class="modal-content" id="ksTrForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="ksTrJudul">Setor / Transfer</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <div class="form-row">
            <div class="form-group col-6"><label for="trTanggal">Tanggal</label><input type="date" id="trTanggal" class="form-control" required></div>
            <div class="form-group col-6"><label for="trJumlah">Jumlah (Rp)</label><input id="trJumlah" class="form-control ak-uang" inputmode="decimal" required></div>
        </div>
        <div class="form-group"><label for="trDari">Dari</label><select id="trDari" class="form-control"></select></div>
        <div class="form-group"><label for="trKe">Ke</label><select id="trKe" class="form-control"></select></div>
        <div class="form-group d-none" id="trAntar"><label for="trLunas">Uang ini</label><select id="trLunas" class="form-control"><option value="0">Dipinjamkan ke badan usaha tujuan</option><option value="1">Untuk melunasi hutang ke badan usaha tujuan</option></select></div>
        <div class="form-row">
            <div class="form-group col-7"><label for="trKet">Keterangan (boleh kosong)</label><input id="trKet" class="form-control" maxlength="500"></div>
            <div class="form-group col-5"><label for="trRef">Nomor bukti (boleh kosong)</label><input id="trRef" class="form-control" maxlength="100"></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>

<div class="modal fade ak" id="ksCairModal" role="dialog" aria-labelledby="ksCairJudul" aria-hidden="true" data-backdrop="static"><div class="modal-dialog modal-lg" role="document"><form class="modal-content" id="ksCairForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title m-0" id="ksCairJudul">Pencairan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <div class="alert alert-danger ak-pesan d-none galat"></div>
        <p class="text-muted">Centang dana yang sudah masuk rekening, lalu isi uang yang benar-benar diterima. Selisihnya dicatat sebagai potongan.</p>
        <div class="table-responsive mb-3" style="max-height:320px"><table class="table table-sm mb-0"><thead><tr><th style="width:30px"><input type="checkbox" id="ksCairSemua" aria-label="Pilih semua"></th><th>Dana</th><th class="num">Belum cair</th><th class="num">Yang cair</th></tr></thead><tbody id="ksCairIsi"></tbody></table></div>
        <div class="form-row">
            <div class="form-group col-sm-6 col-md-3"><label for="crTanggal">Tanggal masuk</label><input type="date" id="crTanggal" class="form-control" required></div>
            <div class="form-group col-sm-6 col-md-5"><label for="crKe">Masuk ke</label><select id="crKe" class="form-control"></select></div>
            <div class="form-group col-sm-6 col-md-4"><label for="crTerima">Uang diterima (Rp)</label><input id="crTerima" class="form-control ak-uang" inputmode="decimal" required></div>
        </div>
        <div id="crHitung" class="font-weight-bold"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi')), IS_ADMIN = @json($isAdmin), BU = @json($badanUsaha), KAS = @json($kasBank), UNIT = @json($unit), AKUN = @json($akun->values());
    if (!BU.length) { $('#ksJalankan').hide(); return; }
    var R = null, pilih = null, ubah = null, jenis = null, HARI_INI = moment().format('YYYY-MM-DD');
    $('#ksDari').val(moment().startOf('month').format('YYYY-MM-DD')); $('#ksSampai').val(HARI_INI);
    var q = new URLSearchParams(window.location.search);
    if (q.get('bu') && BU.some(function (b) { return b.id === +q.get('bu'); })) $('#ksBu').val(q.get('bu'));

    function bu() { return +$('#ksBu').val(); }
    function kode(id) { return (BU.filter(function (b) { return b.id === id; })[0] || {}).kode || ''; }
    function opsiKas(semua) { // own accounts first, those of other companies with their code
        return KAS.filter(function (k) { return k.is_active && (semua || k.badan_usaha_id === bu()); }).sort(function (a, b) { return (b.badan_usaha_id === bu()) - (a.badan_usaha_id === bu()); })
            .map(function (k) { return '<option value="' + k.id + '" data-jenis="' + k.jenis + '" data-bu="' + k.badan_usaha_id + '">' + AK.esc(k.nama + (k.badan_usaha_id === bu() ? '' : ' (' + kode(k.badan_usaha_id) + ')')) + '</option>'; }).join('');
    }
    function warna(s) { return s < 0 ? ' class="text-danger"' : ''; }

    // ---------- overview
    function muat() {
        return $.getJSON(BASE + '/kas/' + bu() + '/ringkas').done(function (r) {
            R = r;
            $('#ksProses').text(r.proses ? 'Terakhir diperiksa ' + r.proses : 'Belum pernah diperiksa');
            if (!r.kas.some(function (k) { return k.id === pilih; })) pilih = r.kas.length ? r.kas[0].id : null;
            var cair = r.belum_cair.reduce(function (s, c) { return s + c.sen; }, 0);
            $('#ksSaldo').html(r.kas.map(function (k) { return '<button type="button" data-kas="' + k.id + '" class="' + (k.id === pilih ? 'aktif' : '') + '"><small class="text-muted">' + AK.esc(k.nama) + '</small><b' + warna(k.saldo) + '>' + AK.uang(k.saldo) + '</b></button>'; }).join('')
                + (cair ? '<button type="button" data-ks="cair"><small class="text-muted">EDC, QRIS &amp; marketplace belum cair</small><b' + warna(cair) + '>' + AK.uang(cair) + '</b></button>' : '')
                || '<span class="text-muted">Belum ada kas atau rekening. Tambahkan di Pengaturan &gt; Kas &amp; Bank.</span>');
            $('#ksMenunggu').toggleClass('d-none', !r.menunggu.length);
            $('#ksMenungguIsi').html(r.menunggu.map(function (j) {
                var masuk = j.jenis === 'kas_masuk', tunggu = j.status === 'menunggu', b = '';
                if (j.lampiran) b += '<a class="btn btn-secondary" target="_blank" rel="noopener" href="' + BASE + '/kas/lampiran/' + j.id + '">Bukti</a>';
                if (tunggu && IS_ADMIN) b += '<button type="button" class="btn btn-danger" data-m="tolak">Tolak</button>';
                if (!tunggu) b += '<button type="button" class="btn btn-info" data-m="ubah">Ubah</button><button type="button" class="btn btn-danger" data-m="hapus">Hapus</button>';
                return '<tr data-id="' + j.id + '">' + (IS_ADMIN ? '<td>' + (tunggu ? '<input type="checkbox" class="ks-pilih" aria-label="Pilih ' + AK.esc(j.keterangan) + '">' : '') + '</td>' : '') + '<td class="text-nowrap">' + AK.tanggal(j.tanggal) + '</td><td>' + AK.esc(j.kas) + '</td><td>' + AK.esc(j.keterangan)
                    + '<br><small class="text-muted">' + AK.esc([j.akun, j.unit, j.oleh ? 'oleh ' + j.oleh : ''].filter(Boolean).join(' · ')) + '</small>' + (j.alasan_tolak && j.status === 'ditolak' ? '<br><small class="text-danger">Ditolak: ' + AK.esc(j.alasan_tolak) + '</small>' : '') + '</td>'
                    + '<td class="num">' + (masuk ? AK.uang(j.jumlah) : '') + '</td><td class="num">' + (masuk ? '' : AK.uang(j.jumlah)) + '</td><td>' + AK.status(j.status, j.status_label) + '</td><td><div class="btn-group btn-group-sm">' + b + '</div></td></tr>';
            }).join(''));
            $('#ksSemua').prop('checked', false); $('#ksSetujui').prop('disabled', true);
            mutasi();
        }).fail(function () { $('#ksSaldo').html('<span class="text-danger">Gagal dimuat. Muat ulang halaman.</span>'); });
    }
    function mutasi() {
        var k = R.kas.filter(function (x) { return x.id === pilih; })[0], $b = $('#ksMutasi');
        $('#ksNama').text(k ? 'Mutasi ' + k.nama : 'Mutasi');
        if (!k) { $b.html(''); return; }
        $.getJSON(BASE + '/kas/' + k.id + '/mutasi', { dari: $('#ksDari').val(), sampai: $('#ksSampai').val() }).done(function (r) {
            if (k.id !== pilih) return;
            $b.html('<tr class="text-muted"><td colspan="5">Saldo sebelumnya</td><td class="num">' + AK.uang(r.awal) + '</td></tr>' + r.baris.map(function (m) {
                return '<tr><td class="text-nowrap">' + AK.tanggal(m.tanggal) + '</td><td class="text-nowrap"><a href="' + BASE + '/jurnal?buka=' + m.id + '">' + AK.esc(m.nomor) + '</a></td><td>' + AK.esc(m.keterangan) + (m.lampiran ? ' <a target="_blank" rel="noopener" href="' + BASE + '/kas/lampiran/' + m.id + '">Bukti</a>' : '') + '</td><td class="num">' + (m.masuk ? AK.uang(m.masuk) : '') + '</td><td class="num">' + (m.keluar ? AK.uang(m.keluar) : '') + '</td><td class="num"><span' + warna(m.saldo) + '>' + AK.uang(m.saldo) + '</span></td></tr>';
            }).join('') + (r.baris.length ? '' : '<tr><td colspan="6" class="text-muted">Tidak ada mutasi pada tanggal ini.</td></tr>'));
        }).fail(function (x) { $b.html('<tr><td colspan="6" class="text-danger">' + (x.status === 422 ? 'Periksa tanggalnya.' : 'Mutasi gagal dimuat.') + '</td></tr>'); });
    }
    $('#ksBu').on('change', function () { pilih = null; window.history.replaceState(null, '', '?bu=' + this.value); muat(); });
    $('#ksDari, #ksSampai').on('change', mutasi);
    $('#ksSaldo').on('click', '[data-kas]', function () { pilih = $(this).data('kas'); $('#ksSaldo button').removeClass('aktif'); $(this).addClass('aktif'); mutasi(); });
    $('#ksJalankan').on('click', function () { AK.kunci($(this).text('Memeriksa…'), AK.kirim('POST', BASE + '/proses', {})).done(function (r) { AK.beres(r.message); muat(); }).always(function () { $('#ksJalankan').text('Proses sekarang'); }); });

    // ---------- approval
    function centang() { $('#ksSetujui').prop('disabled', !$('.ks-pilih:checked').length); }
    $('#ksSemua').on('change', function () { $('.ks-pilih').prop('checked', this.checked); centang(); });
    $('#ksMenungguIsi').on('change', '.ks-pilih', centang).on('click', '[data-m]', function () {
        var j = R.menunggu.filter(function (x) { return x.id === +$(this).closest('tr').data('id'); }.bind(this))[0], aksi = $(this).data('m'), url = BASE + '/jurnal/' + j.id, sebut = j.keterangan + '\nRp ' + AK.uang(j.jumlah);
        function beres(r) { AK.beres(r.message); muat(); }
        if (aksi === 'ubah') buka(j.jenis, j);
        if (aksi === 'tolak') AK.tanyaAlasan('Tolak?', sebut, 'Tolak').then(function (r) { if (r.value) AK.kirim('POST', url + '/tolak', { alasan: r.value }).done(beres); });
        if (aksi === 'hapus') AK.tanya('Hapus?', sebut, 'Hapus').then(function (r) { if (r.value) AK.kirim('DELETE', url).done(beres); });
    });
    $('#ksSetujui').on('click', function () {
        var ids = $('.ks-pilih:checked').map(function () { return $(this).closest('tr').data('id'); }).get(), $b = $(this);
        AK.kunci($b, AK.kirim('POST', BASE + '/kas/setujui', { ids: ids })).done(function (r) {
            if (r.gagal) Swal.fire({ icon: 'warning', title: 'Sebagian belum disetujui', html: '<div class="ak-pesan">' + AK.esc(r.message) + '</div>' }); else AK.beres(r.message);
            muat();
        });
    });

    // ---------- kas masuk / keluar
    function opsiAkun(dipilih) {
        var grup = {};
        AKUN.forEach(function (a) { (grup[a.grup] = grup[a.grup] || []).push(a); });
        return '<option value=""></option>' + Object.keys(grup).map(function (g) { return '<optgroup label="' + AK.esc(g) + '">' + grup[g].map(function (a) { return '<option value="' + a.id + '"' + (a.id === dipilih ? ' selected' : '') + '>' + AK.esc(a.label) + '</option>'; }).join('') + '</optgroup>'; }).join('');
    }
    function buka(j, lama) {
        jenis = j; ubah = lama || null;
        var masuk = j === 'kas_masuk';
        $('#ksForm')[0].reset(); $('#ksForm .galat').addClass('d-none');
        $('#ksJudul').text((lama ? 'Ubah ' : '') + (masuk ? 'Kas Masuk' : 'Kas Keluar'));
        $('#ksKasLabel').text(masuk ? 'Masuk ke' : 'Dibayar dari'); $('#ksAkunLabel').text(masuk ? 'Uang dari (akun)' : 'Untuk (akun)');
        $('#ksKas').html(opsiKas()).val(lama ? lama.kas_bank_id : pilih);
        $('#ksUnit').html('<option value="">–</option>' + UNIT.filter(function (u) { return u.badan_usaha_id === bu(); }).map(function (u) { return '<option value="' + u.id + '">' + AK.esc(u.nama) + '</option>'; }).join('')).val(lama && lama.unit_id ? lama.unit_id : '');
        if ($('#ksAkun').data('select2')) $('#ksAkun').select2('destroy');
        $('#ksAkun').html(opsiAkun(lama ? lama.akun_id : null)).select2({ width: '100%', placeholder: 'Pilih akun', dropdownParent: $('#ksModal') });
        $('#ksTanggal').val(lama ? lama.tanggal : HARI_INI); $('#ksJumlah').val(lama ? AK.uang(lama.jumlah) : ''); $('#ksKet').val(lama ? lama.keterangan : ''); $('#ksRef').val(lama ? lama.referensi : '');
        $('#ksFotoInfo').text(lama && lama.lampiran ? 'Kosongkan bila buktinya tetap.' : 'Foto atau PDF, paling besar 5 MB.');
        $('#ksModal').modal('show');
    }
    $('#ksForm').on('submit', function (e) {
        e.preventDefault();
        var $g = $(this).find('.galat'), s = AK.sen($('#ksJumlah').val()), f = new FormData(), foto = $('#ksFoto')[0].files[0];
        if (!s) { $g.text('Isi jumlahnya. Contoh: 1.500.000').removeClass('d-none'); return; }
        if (!$('#ksAkun').val()) { $g.text('Pilih akunnya.').removeClass('d-none'); return; }
        $.each({ jenis: jenis, kas_bank_id: $('#ksKas').val(), tanggal: $('#ksTanggal').val(), jumlah: AK.kirimUang(s), akun_id: $('#ksAkun').val(), unit_id: $('#ksUnit').val(), keterangan: $('#ksKet').val(), referensi: $('#ksRef').val() }, function (k, v) { f.append(k, v || ''); });
        if (foto) f.append('lampiran', foto);
        AK.kunci($(this).find('.modal-footer .btn-primary'), AK.kirim('POST', BASE + '/kas' + (ubah ? '/ubah/' + ubah.id : ''), f, $g)).done(function (r) { $('#ksModal').modal('hide'); AK.beres(r.message); muat(); });
    });

    // ---------- setor / transfer
    function antar() { $('#trAntar').toggleClass('d-none', $('#trDari :selected').data('bu') === $('#trKe :selected').data('bu')); }
    function bukaTransfer() {
        $('#ksTrForm')[0].reset(); $('#ksTrForm .galat').addClass('d-none');
        $('#trDari').html(opsiKas(true)).val(pilih); $('#trKe').html(opsiKas(true));
        var bank = $('#trKe option').filter(function () { return $(this).data('jenis') !== 'kas' && +this.value !== pilih; }).first().val() || $('#trKe option').filter(function () { return +this.value !== pilih; }).first().val();
        $('#trKe').val(bank); $('#trTanggal').val(HARI_INI); antar(); $('#ksTrModal').modal('show');
    }
    $('#trDari, #trKe').on('change', antar);
    $('#ksTrForm').on('submit', function (e) {
        e.preventDefault();
        var $g = $(this).find('.galat'), s = AK.sen($('#trJumlah').val());
        if (!s) { $g.text('Isi jumlahnya. Contoh: 1.500.000').removeClass('d-none'); return; }
        AK.kunci($(this).find('.modal-footer .btn-primary'), AK.kirim('POST', BASE + '/kas/transfer', { dari_id: $('#trDari').val(), ke_id: $('#trKe').val(), tanggal: $('#trTanggal').val(), jumlah: AK.kirimUang(s), keterangan: $('#trKet').val() || null, referensi: $('#trRef').val() || null, melunasi: $('#trLunas').val() === '1' && !$('#trAntar').hasClass('d-none') }, $g))
            .done(function (r) { $('#ksTrModal').modal('hide'); AK.beres(r.message); muat(); });
    });

    // ---------- payout
    function hitungCair() {
        var total = 0, salah = false, terima = AK.sen($('#crTerima').val());
        $('#ksCairIsi tr').each(function () { var c = R.belum_cair[$(this).data('i')]; if (!$(this).find('.cr-pilih').is(':checked')) return; var s = c.sen < 0 ? c.sen : AK.sen($(this).find('.ak-uang').val()); if (s === null) salah = true; total += s || 0; });
        $('#crHitung').html(salah || terima === null ? '<span class="text-danger">Ada nominal yang tidak terbaca.</span>' : total ? 'Dipilih ' + AK.uang(total) + (terima ? terima > total ? ' <span class="text-danger">· uang diterima lebih besar ' + AK.uang(terima - total) + '</span>' : ' · potongan ' + AK.uang(total - terima) : '') : '');
    }
    function bukaCair() {
        $('#ksCairForm')[0].reset(); $('#ksCairForm .galat').addClass('d-none');
        $('#ksCairIsi').html(R.belum_cair.map(function (c, i) {
            return '<tr data-i="' + i + '"><td><input type="checkbox" class="cr-pilih" id="cr' + i + '"></td><td><label class="m-0" for="cr' + i + '">' + AK.esc(c.label) + '</label></td><td class="num">' + AK.uang(c.sen) + '</td><td class="num">' + (c.sen < 0 ? AK.uang(c.sen) : '<input class="form-control form-control-sm ak-uang" inputmode="decimal" aria-label="Yang cair" value="' + AK.uang(c.sen) + '" disabled>') + '</td></tr>';
        }).join('') || '<tr><td colspan="4" class="text-muted">Tidak ada dana yang menunggu cair.</td></tr>');
        $('#crKe').html(opsiKas(true)); $('#crKe').val($('#crKe option').filter(function () { return $(this).data('jenis') !== 'kas'; }).first().val() || $('#crKe option').first().val());
        $('#crTanggal').val(HARI_INI); hitungCair(); $('#ksCairModal').modal('show');
    }
    $('#ksCairIsi').on('change', '.cr-pilih', function () { $(this).closest('tr').find('.ak-uang').prop('disabled', !this.checked); hitungCair(); }).on('input blur', '.ak-uang', hitungCair);
    $('#ksCairSemua').on('change', function () { $('.cr-pilih').prop('checked', this.checked).trigger('change'); });
    $('#crTerima').on('input blur', hitungCair);
    $('#ksCairForm').on('submit', function (e) {
        e.preventDefault();
        var $g = $(this).find('.galat'), terima = AK.sen($('#crTerima').val()), salah = !terima, baris = [];
        $('#ksCairIsi tr').each(function () {
            if (!$(this).find('.cr-pilih').is(':checked')) return;
            var c = R.belum_cair[$(this).data('i')], s = c.sen < 0 ? 0 : AK.sen($(this).find('.ak-uang').val());
            if (s === null) salah = true;
            baris.push({ akun_id: c.akun_id, unit_id: c.unit_id, kunci: c.kunci, jumlah: c.sen < 0 ? null : AK.kirimUang(s || 0) });
        });
        if (!baris.length) { $g.text('Centang dana yang cair.').removeClass('d-none'); return; }
        if (salah) { $g.text('Isi uang yang diterima. Contoh: 1.500.000').removeClass('d-none'); return; }
        AK.kunci($(this).find('.modal-footer .btn-primary'), AK.kirim('POST', BASE + '/kas/cair', { badan_usaha_id: bu(), ke_id: $('#crKe').val(), tanggal: $('#crTanggal').val(), diterima: AK.kirimUang(terima), baris: baris }, $g))
            .done(function (r) { $('#ksCairModal').modal('hide'); AK.beres(r.message); muat(); });
    });

    $(document).on('click', '[data-ks]', function () {
        if (!R) return;
        var a = $(this).data('ks');
        if (!R.kas.length) { Swal.fire('Belum bisa', 'Tambahkan dulu kas atau rekeningnya di Pengaturan > Kas & Bank.', 'info'); return; }
        if (a === 'transfer') bukaTransfer(); else if (a === 'cair') bukaCair(); else buka(a);
    });
    muat();
});
</script>
@endsection
