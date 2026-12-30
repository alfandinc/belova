@extends('layouts.finance.app')
@section('title', 'Jurnal')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<style>
#juBaris td { padding: 4px; vertical-align: top; }
#juBaris .k-akun { min-width: 260px; } #juBaris .k-unit { min-width: 150px; } #juBaris .k-uang { min-width: 140px; } #juBaris .k-ket { min-width: 160px; }
.ju-info { display: flex; flex-wrap: wrap; gap: 6px 28px; margin-bottom: 12px; } .ju-info small { display: block; }
</style>
<div class="container-fluid ak">
    <div class="ak-kepala">
        <div>
            <h4>Jurnal</h4>
            <p class="text-muted">Jurnal otomatis mengikuti transaksinya. Jurnal lain dibuat Finance dan disetujui Admin.</p>
        </div>
        <button type="button" class="btn btn-primary" id="juBuat" @if($badanUsaha->where('aktif', true)->isEmpty() || $akun->isEmpty()) disabled title="Lengkapi dulu Pengaturan Akuntansi" @endif>Buat Jurnal</button>
    </div>

    <div class="card"><div class="card-body">
        <div class="ak-saring rapat" id="juSaring">
            <div><label for="fBu">Badan usaha</label><select id="fBu" data-k="badan_usaha_id" class="form-control"><option value="">Semua</option>@foreach($badanUsaha as $b)<option value="{{ $b['id'] }}">{{ $b['nama'] }}</option>@endforeach</select></div>
            <div><label for="fDari">Dari</label><input type="date" id="fDari" data-k="dari" class="form-control"></div>
            <div><label for="fSampai">Sampai</label><input type="date" id="fSampai" data-k="sampai" class="form-control"></div>
            <div><label for="fJenis">Jenis</label><select id="fJenis" data-k="jenis" class="form-control"><option value="">Semua</option>@foreach(\App\Models\Akuntansi\Jurnal::JENIS as $k => $j)<option value="{{ $k }}">{{ $j[0] }}</option>@endforeach</select></div>
            <div><label for="fStatus">Status</label><select id="fStatus" data-k="status" class="form-control"><option value="">Semua</option>@foreach(\App\Models\Akuntansi\Jurnal::STATUS as $k => $s)<option value="{{ $k }}">{{ $s }}@if($k === 'menunggu' && $menunggu) ({{ $menunggu }})@endif</option>@endforeach</select></div>
            <div class="lebar"><label for="fAkun">Akun</label><select id="fAkun" data-k="akun_id" class="form-control"><option value="">Semua</option>@foreach($akun as $a)<option value="{{ $a['id'] }}">{{ $a['label'] }}</option>@endforeach</select></div>
            <div style="flex:0 0 auto;max-width:none" class="pb-2"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="fBatal"><label class="custom-control-label" for="fBatal">Tampilkan jurnal otomatis yang batal</label></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm" id="juTabel" style="width:100%"><thead><tr><th>Tanggal</th><th>Nomor</th><th>Badan usaha</th><th>Keterangan</th><th class="num">Total (Rp)</th><th>Status</th><th>Aksi</th></tr></thead></table>
        </div>
    </div></div>
</div>

<div class="modal fade ak" id="juModal" role="dialog" aria-labelledby="juModalJudul" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document"><form class="modal-content" id="juForm" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title m-0" id="juModalJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
        <div class="modal-body">
            <div class="alert alert-danger ak-pesan d-none" id="juGalat"></div>
            <div class="form-row">
                <div class="form-group col-md-4"><label for="juBu">Badan usaha</label><select id="juBu" class="form-control" required>@foreach($badanUsaha as $b)@if($b['aktif'])<option value="{{ $b['id'] }}">{{ $b['nama'] }}</option>@endif @endforeach</select></div>
                <div class="form-group col-6 col-md-2"><label for="juTanggal">Tanggal</label><input type="date" id="juTanggal" class="form-control" required></div>
                <div class="form-group col-6 col-md-2"><label for="juJenis">Jenis</label><select id="juJenis" class="form-control">@foreach(\App\Models\Akuntansi\Jurnal::JENIS_MANUAL as $k)<option value="{{ $k }}">{{ \App\Models\Akuntansi\Jurnal::JENIS[$k][0] }}</option>@endforeach</select></div>
                <div class="form-group col-md-4"><label for="juRef">Referensi (boleh kosong)</label><input id="juRef" class="form-control" maxlength="100" placeholder="Nomor nota atau kuitansi"></div>
                <div class="form-group col-12"><label for="juKet">Keterangan</label><input id="juKet" class="form-control" maxlength="500" required></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-2"><thead><tr><th>Akun</th><th>Unit</th><th class="num">Debit</th><th class="num">Kredit</th><th>Catatan</th><th></th></tr></thead><tbody id="juBaris"></tbody>
                    <tfoot><tr><td colspan="2"><button type="button" class="btn btn-secondary btn-sm" id="juTambah">Tambah baris</button></td><td class="num font-weight-bold" id="juD">0</td><td class="num font-weight-bold" id="juK">0</td><td colspan="2" id="juSelisih"></td></tr></tfoot>
                </table>
            </div>
            <small class="text-muted">Unit wajib untuk pendapatan, HPP, dan beban. Biaya bersama masuk ke unit Umum.</small>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="button" class="btn btn-info ju-simpan" data-ajukan="0">Simpan Draf</button><button type="button" class="btn btn-primary ju-simpan" data-ajukan="1">Simpan &amp; Ajukan</button></div>
    </form></div>
</div>

<div class="modal fade ak" id="juLihat" tabindex="-1" role="dialog" aria-labelledby="juLihatJudul" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title m-0" id="juLihatJudul">Jurnal</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
        <div class="modal-body" id="juLihatIsi"></div>
        <div class="modal-footer" id="juLihatAksi"></div>
    </div></div>
</div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi/jurnal')), SALDO_AWAL = @json(route('akuntansi.pengaturan', ['tab' => 'saldo-awal'])), KAS = @json(url('/akuntansi/kas')), JENIS_KAS = @json(\App\Models\Akuntansi\Jurnal::JENIS_KAS), IS_ADMIN = @json($isAdmin);
    var BU = @json($badanUsaha->values()), UNIT = @json($unit), AKUN = @json($akun->values()), JENIS_MANUAL = @json(\App\Models\Akuntansi\Jurnal::JENIS_MANUAL);
    var q = new URLSearchParams(window.location.search), ubah = null, akunById = {};
    AKUN.forEach(function (a) { akunById[a.id] = a; });

    // ---------- list
    $('#juSaring [data-k]').each(function () { var v = q.get($(this).data('k')); if (v) $(this).val(v); });
    $('#fAkun').select2({ width: '100%' });
    function tombol(j) {
        var b = [], manual = JENIS_MANUAL.indexOf(j.jenis) >= 0, bisaUbah = j.status === 'draf' || j.status === 'ditolak';
        if (bisaUbah) {
            b.push(manual ? '<button type="button" class="btn btn-info" data-aksi="ubah">Ubah</button>' : '<a class="btn btn-info" href="' + (JENIS_KAS.indexOf(j.jenis) >= 0 ? KAS : SALDO_AWAL) + '">Ubah</a>');
            b.push('<button type="button" class="btn btn-primary" data-aksi="ajukan">Ajukan</button>', '<button type="button" class="btn btn-danger" data-aksi="hapus">Hapus</button>');
        }
        if (IS_ADMIN && j.status === 'menunggu') b.push('<button type="button" class="btn btn-success" data-aksi="setujui">Setujui</button>', '<button type="button" class="btn btn-danger" data-aksi="tolak">Tolak</button>');
        if (IS_ADMIN && j.status === 'disetujui' && j.jenis !== 'pembalik' && !j.pembalik && !j.otomatis) b.push('<button type="button" class="btn btn-warning" data-aksi="balik">Balik</button>');
        return b.join('');
    }
    var dt = $('#juTabel').DataTable({
        serverSide: true, processing: true, autoWidth: false, pageLength: 25, order: [[0, 'desc']],
        ajax: { url: BASE + '/data', data: function (d) { $('#juSaring [data-k]').each(function () { d[$(this).data('k')] = $(this).val(); }); d.batal = $('#fBatal').is(':checked') ? 1 : 0; }, error: function () { $('#juTabel_processing').hide(); Swal.fire('Tidak bisa', 'Daftar jurnal gagal dimuat. Muat ulang halaman.', 'error'); } },
        columns: [
            { data: 'tanggal', className: 'text-nowrap', render: AK.tanggal },
            { data: 'nomor', className: 'text-nowrap', render: function (v) { return v ? AK.esc(v) : '<span class="text-muted">–</span>'; } },
            { data: 'kode', render: AK.esc },
            { data: 'keterangan', render: function (v, t, j) { return AK.esc(v) + (j.pembalik ? '<br><small class="text-muted">Sudah dibalik dengan ' + AK.esc(j.pembalik) + '</small>' : ''); } },
            { data: 'total', className: 'num', render: function (v) { return AK.uang(AK.dariServer(v)); } },
            { data: 'status', render: function (v, t, j) { return AK.status(v, j.status_label); } },
            { data: null, orderable: false, render: function (j) { return '<div class="btn-group btn-group-sm"><button type="button" class="btn btn-secondary" data-aksi="lihat">Lihat</button>' + tombol(j) + '</div>'; } }
        ],
        language: { lengthMenu: 'Tampilkan _MENU_ data', search: 'Cari:', info: '_START_–_END_ dari _TOTAL_ jurnal', infoEmpty: 'Tidak ada jurnal', infoFiltered: '', zeroRecords: 'Tidak ada jurnal yang cocok', emptyTable: 'Belum ada jurnal', processing: 'Memuat…', paginate: { next: 'Berikutnya', previous: 'Sebelumnya', first: 'Pertama', last: 'Terakhir' } }
    });
    $('#juSaring [data-k], #fBatal').on('change', function () { dt.ajax.reload(); });
    function segar(r) { if (r) AK.beres(r.message); dt.ajax.reload(null, false); }

    // ---------- actions, from the list and from the detail window
    function aksi(nama, j, $btn) {
        var url = BASE + '/' + j.id, sebut = (j.nomor ? j.nomor + '\n' : '') + j.keterangan + '\nRp ' + AK.uang(AK.dariServer(j.total));
        function kirim(method, u, data) { return AK.kunci($btn, AK.kirim(method, u, data)).done(segar); }
        if (nama === 'lihat') lihat(j.id);
        if (nama === 'ubah') $.getJSON(url).done(buka).fail(function () { Swal.fire('Tidak bisa', 'Jurnal gagal dimuat.', 'error'); });
        if (nama === 'ajukan') kirim('POST', url + '/ajukan', {});
        if (nama === 'setujui') AK.tanya('Setujui jurnal?', sebut + '\n\nSetelah disetujui, jurnal tidak bisa diubah.', 'Setujui').then(function (r) { if (r.value) kirim('POST', url + '/setujui', {}); });
        if (nama === 'tolak') AK.tanyaAlasan('Tolak jurnal?', sebut, 'Tolak').then(function (r) { if (r.value) kirim('POST', url + '/tolak', { alasan: r.value }); });
        if (nama === 'hapus') AK.tanya('Hapus jurnal?', sebut, 'Hapus').then(function (r) { if (r.value) kirim('DELETE', url); });
        if (nama === 'balik') {
            var hariIni = moment().format('YYYY-MM-DD');
            Swal.fire({
                title: 'Balik jurnal?', showCancelButton: true, confirmButtonText: 'Balik', cancelButtonText: 'Batal',
                html: '<div class="ak-pesan mb-3">' + AK.esc(sebut) + '\n\nDibuat jurnal lawannya, langsung disetujui.</div><div class="ak text-left"><label for="swTgl">Tanggal pembalik</label><input type="date" id="swTgl" class="form-control mb-2" min="' + j.tanggal + '" value="' + (hariIni < j.tanggal ? j.tanggal : hariIni) + '"><label for="swAlasan">Alasan</label><textarea id="swAlasan" class="form-control" maxlength="400"></textarea></div>',
                preConfirm: function () {
                    var t = $('#swTgl').val(), a = $('#swAlasan').val().trim();
                    if (!t || !a) { Swal.showValidationMessage('Tanggal dan alasan wajib diisi.'); return false; }
                    return { tanggal: t, alasan: a };
                }
            }).then(function (r) { if (r.value) kirim('POST', url + '/balik', r.value); });
        }
    }
    $('#juTabel').on('click', '[data-aksi]', function () { aksi($(this).data('aksi'), dt.row($(this).closest('tr')).data(), $(this)); });
    $('#juLihatAksi').on('click', '[data-aksi]', function () { // the window closes first: an open Bootstrap modal takes the focus away from the reason field
        var $b = $(this);
        $('#juLihat').one('hidden.bs.modal', function () { aksi($b.data('aksi'), $(this).data('jurnal'), $b); }).modal('hide');
    });

    function lihat(id) {
        $.getJSON(BASE + '/' + id).done(function (j) {
            var total = AK.uang(AK.dariServer(j.total));
            $('#juLihat').data('jurnal', j);
            $('#juLihatJudul').text(j.nomor || 'Jurnal belum bernomor');
            function info(l, v) { return v ? '<div><small class="text-muted">' + l + '</small>' + v + '</div>' : ''; }
            $('#juLihatIsi').html('<div class="ju-info">' + info('Status', AK.status(j.status, j.status_label)) + info('Tanggal', AK.tanggal(j.tanggal)) + info('Badan usaha', AK.esc(j.badan_usaha)) + info('Jenis', AK.esc(j.jenis_label)) + info('Referensi', AK.esc(j.referensi)) + info('Membalik', AK.esc(j.asal)) + info('Dibalik dengan', AK.esc(j.pembalik)) + info('Transaksi', j.sumber ? '<a href="' + AK.esc(j.sumber) + '">Buka billing</a>' : '') + info('Bukti', j.lampiran ? '<a target="_blank" rel="noopener" href="' + KAS + '/lampiran/' + j.id + '">Lihat</a>' : '') + '</div>'
                + '<p>' + AK.esc(j.keterangan) + '</p>' + (j.alasan_tolak ? '<div class="alert alert-warning">Ditolak: ' + AK.esc(j.alasan_tolak) + '</div>' : '')
                + '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Akun</th><th>Unit</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead><tbody>' + j.baris.map(function (b) {
                    var d = AK.dariServer(b.debit), k = AK.dariServer(b.kredit);
                    return '<tr><td' + (k ? ' style="padding-left:28px"' : '') + '>' + AK.esc(b.akun) + (b.keterangan ? '<br><small class="text-muted">' + AK.esc(b.keterangan) + '</small>' : '') + '</td><td>' + AK.esc(b.unit) + '</td><td class="num">' + (d ? AK.uang(d) : '') + '</td><td class="num">' + (k ? AK.uang(k) : '') + '</td></tr>';
                }).join('') + '</tbody><tfoot><tr><th colspan="2">Total</th><th class="num">' + total + '</th><th class="num">' + AK.uang(j.baris.reduce(function (s, b) { return s + AK.dariServer(b.kredit); }, 0)) + '</th></tr></tfoot></table></div>'
                + '<small class="text-muted">' + j.riwayat.map(function (r) { return AK.esc(r.aksi + ' oleh ' + r.oleh + ', ' + r.waktu + (r.catatan ? ': ' + r.catatan : '')); }).join('<br>') + '</small>');
            $('#juLihatAksi').html('<button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>' + tombol(j));
            $('#juLihat').modal('show');
        }).fail(function () { Swal.fire('Tidak bisa', 'Jurnal tidak ditemukan.', 'error'); });
    }

    // ---------- form
    function opsiAkun(dipilih) {
        var bu = +$('#juBu').val(), grup = {};
        AKUN.forEach(function (a) { if ((a.aktif && (!a.bu || a.bu === bu)) || a.id === dipilih) (grup[a.grup] = grup[a.grup] || []).push(a); });
        return '<option value=""></option>' + Object.keys(grup).map(function (g) { return '<optgroup label="' + AK.esc(g) + '">' + grup[g].map(function (a) { return '<option value="' + a.id + '"' + (a.id === dipilih ? ' selected' : '') + '>' + AK.esc(a.label) + '</option>'; }).join('') + '</optgroup>'; }).join('');
    }
    function opsiUnit(dipilih) {
        var bu = +$('#juBu').val();
        return '<option value="">–</option>' + UNIT.filter(function (u) { return u.badan_usaha_id === bu; }).map(function (u) { return '<option value="' + u.id + '"' + (u.id === dipilih ? ' selected' : '') + '>' + AK.esc(u.nama) + '</option>'; }).join('');
    }
    function tambahBaris(b) {
        b = b || {};
        var d = AK.dariServer(b.debit), k = AK.dariServer(b.kredit);
        var $tr = $('<tr><td class="k-akun"><select class="form-control j-akun" aria-label="Akun">' + opsiAkun(b.akun_id) + '</select></td><td class="k-unit"><select class="form-control j-unit" aria-label="Unit">' + opsiUnit(b.unit_id) + '</select></td>'
            + '<td class="k-uang"><input class="form-control ak-uang j-d" inputmode="decimal" aria-label="Debit" value="' + (d ? AK.uang(d) : '') + '"></td><td class="k-uang"><input class="form-control ak-uang j-k" inputmode="decimal" aria-label="Kredit" value="' + (k ? AK.uang(k) : '') + '"></td>'
            + '<td class="k-ket"><input class="form-control j-ket" maxlength="255" aria-label="Catatan" value="' + AK.esc(b.keterangan) + '"></td><td><button type="button" class="btn btn-danger btn-sm j-hapus" title="Hapus baris" aria-label="Hapus baris"><i class="fas fa-times"></i></button></td></tr>');
        $('#juBaris').append($tr);
        $tr.find('.j-akun').select2({ width: '100%', placeholder: 'Pilih akun', dropdownParent: $('#juModal') });
    }
    function hitung() {
        var d = 0, k = 0;
        $('#juBaris tr').each(function () { d += AK.sen($(this).find('.j-d').val()) || 0; k += AK.sen($(this).find('.j-k').val()) || 0; });
        $('#juD').text(AK.uang(d)); $('#juK').text(AK.uang(k));
        $('#juSelisih').html(d === k ? (d ? '<span class="text-success">Seimbang</span>' : '') : '<span class="text-danger">Selisih ' + AK.uang(Math.abs(d - k)) + '</span>');
    }
    function buka(j) {
        ubah = j;
        $('#juGalat').addClass('d-none');
        $('#juModalJudul').text(j ? 'Ubah jurnal' : 'Buat jurnal');
        var bu = BU.filter(function (b) { return b.aktif; }), awal = $('#fBu').val();
        $('#juBu').val(j ? j.badan_usaha_id : bu.some(function (b) { return b.id === +awal; }) ? awal : (bu[0] || {}).id);
        var mulai = (BU.filter(function (b) { return b.id === +$('#juBu').val(); })[0] || {}).mulai, hariIni = moment().format('YYYY-MM-DD');
        $('#juTanggal').val(j ? j.tanggal : hariIni < mulai ? mulai : hariIni);
        $('#juJenis').val(j ? j.jenis : 'umum'); $('#juRef').val(j ? j.referensi : ''); $('#juKet').val(j ? j.keterangan : '');
        $('#juBaris').empty();
        (j ? j.baris : [null, null]).forEach(tambahBaris);
        hitung();
        $('#juModal').modal('show');
    }
    $('#juBuat').on('click', function () { buka(null); });
    $('#juTambah').on('click', function () { tambahBaris(); });
    $('#juBaris').on('click', '.j-hapus', function () { $(this).closest('tr').remove(); if (!$('#juBaris tr').length) tambahBaris(); hitung(); }).on('input blur', '.ak-uang', hitung);
    $('#juBu').on('change', function () { // the lists belong to the company; what does not exist there is emptied
        $('#juBaris tr').each(function () {
            var $a = $(this).find('.j-akun'), a = akunById[$a.val()], bu = +$('#juBu').val();
            $a.html(opsiAkun(a && (!a.bu || a.bu === bu) ? a.id : null)).trigger('change.select2');
            $(this).find('.j-unit').html(opsiUnit(null));
        });
    });
    $('#juForm').on('submit', function (e) { e.preventDefault(); });
    $('.ju-simpan').on('click', function () {
        var ajukan = $(this).data('ajukan') === 1, form = $('#juForm')[0], salah = false, baris = [];
        if (!form.reportValidity()) return;
        $('#juBaris tr').each(function () {
            var d = AK.sen($(this).find('.j-d').val()), k = AK.sen($(this).find('.j-k').val()), akun = $(this).find('.j-akun').val();
            if (d === null || k === null) salah = true;
            if (!akun && !d && !k) return; // an empty line
            baris.push({ akun_id: akun || null, unit_id: $(this).find('.j-unit').val() || null, debit: AK.kirimUang(d || 0), kredit: AK.kirimUang(k || 0), keterangan: $(this).find('.j-ket').val() });
        });
        if (salah) { $('#juGalat').text('Ada nominal yang tidak terbaca. Contoh yang benar: 1.500.000 atau 1.500.000,50').removeClass('d-none'); return; }
        AK.kunci($('.ju-simpan'), AK.kirim(ubah ? 'PUT' : 'POST', BASE + (ubah ? '/' + ubah.id : ''), {
            badan_usaha_id: $('#juBu').val(), tanggal: $('#juTanggal').val(), jenis: $('#juJenis').val(), referensi: $('#juRef').val(), keterangan: $('#juKet').val(), baris: baris
        }, $('#juGalat')).then(function (r) {
            if (!ajukan) return r;
            ubah = { id: r.id }; // already kept as a draft: a second try changes that one
            return AK.kirim('POST', BASE + '/' + r.id + '/ajukan', {}, $('#juGalat')).fail(function () { dt.ajax.reload(null, false); });
        })).done(function (r) { $('#juModal').modal('hide'); segar(r); });
    });

    if (/^\d+$/.test(q.get('buka') || '')) lihat(q.get('buka'));
});
</script>
@endsection
