@extends('layouts.finance.app')
@section('title', 'Perlu Dicek')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<div class="container-fluid ak">
    <div class="ak-kepala">
        <div>
            <h4>Perlu Dicek</h4>
            <p class="text-muted">Transaksi yang belum bisa masuk buku atau perlu dilihat. Hilang sendiri setelah dibereskan.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap:10px"><span class="text-muted" id="pcProses"></span><button type="button" class="btn btn-secondary" id="pcJalankan">Proses sekarang</button></div>
    </div>

    <div class="card"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px"><h5 class="m-0">Laporan dibanding buku</h5><input type="month" id="pcBulan" class="form-control" style="max-width:180px" aria-label="Bulan"></div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Klinik</th><th class="num">Omset laporan</th><th class="num">Omset buku</th><th class="num">Uang masuk laporan</th><th class="num">Uang masuk buku</th><th></th></tr></thead><tbody id="pcBanding"></tbody></table></div>
    </div></div>

    <div class="card"><div class="card-body">
        <div class="ak-saring">
            <div class="lebar"><label for="pcBu">Badan usaha</label><select id="pcBu" class="form-control"><option value="">Semua</option>@foreach($badanUsaha as $b)<option value="{{ $b->id }}">{{ $b->nama }}</option>@endforeach</select></div>
            <div><label for="pcTampil">Tampilkan</label><select id="pcTampil" class="form-control"><option value="0">Belum beres</option><option value="1">Sudah diterima</option></select></div>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Masalah</th><th>Tanggal</th><th>Penjelasan</th><th>Aksi</th></tr></thead><tbody id="pcIsi"></tbody></table></div>
    </div></div>
</div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi')), IS_ADMIN = @json($isAdmin), baris = [];
    function muat() {
        var terima = $('#pcTampil').val() === '1';
        $.getJSON(BASE + '/perlu-dicek/data', { badan_usaha_id: $('#pcBu').val(), diterima: terima ? 1 : 0 }).done(function (r) {
            baris = r.baris;
            $('#pcProses').text(r.proses ? 'Terakhir diperiksa ' + r.proses : 'Belum pernah diperiksa');
            var grup = null;
            $('#pcIsi').html(r.baris.map(function (c) {
                var g = c.menahan ? 'Belum masuk buku' : 'Peringatan', h = g !== grup ? '<tr class="grup"><td colspan="4">' + g + '</td></tr>' : ''; grup = g;
                return h + '<tr data-id="' + c.id + '"><td>' + AK.esc(c.jenis) + (c.kode_bu ? '<br><small class="text-muted">' + AK.esc(c.kode_bu) + '</small>' : '') + '</td><td class="text-nowrap">' + AK.tanggal(c.tanggal) + '</td><td>' + AK.esc(c.pesan) + (c.alasan ? '<br><small class="text-muted">Diterima ' + AK.esc(c.oleh) + ': ' + AK.esc(c.alasan) + '</small>' : '') + '</td>'
                    + '<td><div class="btn-group btn-group-sm">' + (c.tempat ? '<a class="btn btn-info" href="' + AK.esc(c.tempat[1]) + '">' + AK.esc(c.tempat[0]) + '</a>' : '') + (IS_ADMIN && c.bisa_diterima && !terima ? '<button type="button" class="btn btn-secondary" data-terima>Terima</button>' : '') + '</div></td></tr>';
            }).join('') || '<tr><td colspan="4" class="text-muted">' + (terima ? 'Belum ada yang diterima.' : 'Tidak ada yang perlu dicek.') + '</td></tr>');
        }).fail(function () { $('#pcIsi').html('<tr><td colspan="4" class="text-danger">Gagal dimuat. Muat ulang halaman.</td></tr>'); });
    }
    function sel(k, kelas) {
        function n(a, b) { return '<td class="num">' + AK.uang(k[a]) + '</td><td class="num' + (k[a] !== k[b] ? ' text-danger font-weight-bold' : '') + '">' + AK.uang(k[b]) + '</td>'; }
        return n('omset', 'omset_buku') + n('uang', 'uang_buku');
    }
    function banding() {
        var $b = $('#pcBanding').html('<tr><td colspan="6" class="text-muted">Menghitung…</td></tr>');
        $.getJSON(BASE + '/perlu-dicek/banding', { bulan: $('#pcBulan').val() }).done(function (r) {
            $b.html(r.klinik.map(function (k) {
                var sama = !r.beda.some(function (b) { return b.nama === k.nama; });
                return '<tr><td>' + AK.esc(k.nama) + '</td>' + sel(k) + '<td>' + (sama ? '<span class="badge badge-soft-success">Sama</span>' : '<span class="badge badge-soft-danger">Beda</span>') + '</td></tr>'
                    + r.beda.filter(function (b) { return b.nama === k.nama; }).map(function (b) { return '<tr><td style="padding-left:28px" class="text-muted">' + AK.tanggal(b.tanggal) + '</td>' + sel(b) + '<td></td></tr>'; }).join('');
            }).join('') || '<tr><td colspan="6" class="text-muted">Belum ada klinik yang menjadi unit.</td></tr>');
        }).fail(function () { $b.html('<tr><td colspan="6" class="text-danger">Pembanding gagal dimuat.</td></tr>'); });
    }
    $('#pcBulan').val(moment().format('YYYY-MM')).on('change', function () { if (this.value) banding(); });
    $('#pcBu, #pcTampil').on('change', muat);
    $('#pcIsi').on('click', '[data-terima]', function () {
        var c = baris.filter(function (x) { return x.id === +$(this).closest('tr').data('id'); }.bind(this))[0];
        AK.tanyaAlasan('Terima?', c.jenis + '\n' + c.pesan, 'Terima').then(function (r) { if (r.value) AK.kirim('POST', BASE + '/perlu-dicek/' + c.id + '/terima', { alasan: r.value }).done(function (r) { AK.beres(r.message); muat(); banding(); }); });
    });
    $('#pcJalankan').on('click', function () { AK.kunci($(this).text('Memeriksa…'), AK.kirim('POST', BASE + '/proses', {})).done(function (r) { AK.beres(r.message); muat(); banding(); }).always(function () { $('#pcJalankan').text('Proses sekarang'); }); });
    muat(); banding();
});
</script>
@endsection
