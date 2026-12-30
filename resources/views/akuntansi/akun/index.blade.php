@extends('layouts.finance.app')
@section('title', 'Daftar Akun')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<div class="container-fluid ak">
    <div class="ak-kepala">
        <div>
            <h4>Daftar Akun</h4>
            <p class="text-muted">Satu daftar untuk semua badan usaha. Saldo dihitung dari jurnal yang sudah disetujui.</p>
        </div>
        <button type="button" class="btn btn-primary" id="akTambah">Tambah Akun</button>
    </div>

    <div class="card d-none" id="akKosong"><div class="card-body text-center py-5">
        <h5 class="mt-0">Belum ada akun</h5>
        <p class="text-muted">Pasang daftar akun standar klinik, lalu ubah sesuai kebutuhan.</p>
        <button type="button" class="btn btn-primary" id="akStandar">Pasang daftar akun standar</button>
    </div></div>

    <div class="card" id="akIsi"><div class="card-body">
        <div class="ak-saring">
            <div class="lebar"><label for="akCari">Cari</label><input type="search" id="akCari" class="form-control" placeholder="Kode atau nama akun"></div>
            <div class="lebar"><label for="akBu">Saldo</label>
                <select id="akBu" class="form-control"><option value="">Semua badan usaha</option>
                    @foreach($badanUsaha as $b)<option value="{{ $b->id }}">{{ $b->nama }}</option>@endforeach
                </select>
            </div>
            <div class="custom-control custom-checkbox mb-2" style="flex:0 0 auto"><input type="checkbox" class="custom-control-input" id="akMati"><label class="custom-control-label" for="akMati">Tampilkan yang nonaktif</label></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0"><thead><tr><th style="width:110px">Kode</th><th>Nama akun</th><th>Kategori</th><th class="num">Saldo (Rp)</th><th style="width:80px">Aksi</th></tr></thead><tbody id="akTabel"><tr><td colspan="5" class="text-muted">Memuat…</td></tr></tbody></table>
        </div>
    </div></div>
</div>

<div class="modal fade ak" id="akModal" tabindex="-1" role="dialog" aria-labelledby="akModalJudul" aria-hidden="true">
    <div class="modal-dialog" role="document"><form class="modal-content" id="akForm" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title m-0" id="akModalJudul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
        <div class="modal-body">
            <div class="alert alert-danger ak-pesan d-none" id="akGalat"></div>
            <div class="form-group"><label for="akInduk">Di bawah akun induk</label><select id="akInduk" class="form-control"></select></div>
            <div class="form-row">
                <div class="form-group col-4"><label for="akKode">Kode</label><input id="akKode" class="form-control" maxlength="20" required></div>
                <div class="form-group col-8"><label for="akNama">Nama</label><input id="akNama" class="form-control" maxlength="150" required></div>
            </div>
            <div class="form-group"><label for="akKategori">Kategori</label>
                <select id="akKategori" class="form-control">@foreach($kategori as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                <small class="text-muted" id="akKategoriKet">Mengikuti akun induknya.</small>
            </div>
            <div class="custom-control custom-checkbox mb-1"><input type="checkbox" class="custom-control-input" id="akJadiInduk"><label class="custom-control-label" for="akJadiInduk">Akun induk (hanya judul, tidak bisa dijurnal)</label></div>
            <div class="custom-control custom-checkbox mb-1"><input type="checkbox" class="custom-control-input" id="akKontra"><label class="custom-control-label" for="akKontra">Pengurang kategorinya (misalnya potongan, retur, prive)</label></div>
            <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="akAktif"><label class="custom-control-label" for="akAktif">Aktif</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-danger mr-auto" id="akHapus">Hapus</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary" id="akSimpan">Simpan</button></div>
    </form></div>
</div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi/akun')), JURNAL = @json(route('akuntansi.jurnal')), AKUN = [], ubah = null;

    function muat() {
        return $.getJSON(BASE + '/data', { badan_usaha_id: $('#akBu').val() }).done(function (r) {
            AKUN = r.akun;
            $('#akKosong').toggleClass('d-none', AKUN.length > 0);
            $('#akIsi, #akTambah').toggleClass('d-none', !AKUN.length);
            gambar();
        }).fail(function () { $('#akTabel').html('<tr><td colspan="5" class="text-danger">Daftar akun gagal dimuat. Muat ulang halaman.</td></tr>'); });
    }
    function gambar() {
        var cari = $('#akCari').val().trim().toLowerCase(), mati = $('#akMati').is(':checked'), tampil = {}, byId = {};
        AKUN.forEach(function (a) { byId[a.id] = a; });
        AKUN.forEach(function (a) { // a match also shows the groups above it
            if ((!a.is_active && !mati) || (cari && (a.kode + ' ' + a.nama).toLowerCase().indexOf(cari) < 0)) return;
            for (var p = a; p; p = byId[p.parent_id]) tampil[p.id] = true;
        });
        var bu = $('#akBu').val();
        $('#akTabel').html(AKUN.filter(function (a) { return tampil[a.id]; }).map(function (a) {
            var saldo = Math.round(a.saldo * 100), teks = saldo ? AK.uang(saldo) : '<span class="text-muted">0</span>';
            if (saldo && !a.is_induk) teks = '<a href="' + JURNAL + '?akun_id=' + a.id + (bu ? '&badan_usaha_id=' + bu : '') + '&status=disetujui" title="Lihat jurnalnya">' + teks + '</a>';
            return '<tr class="' + (a.is_induk ? 'grup' : '') + (a.is_active ? '' : ' mati') + '"><td style="padding-left:' + (8 + a.level * 18) + 'px">' + AK.esc(a.kode) + '</td><td>' + AK.esc(a.nama)
                + (a.kas_bank ? ' <small class="text-muted">' + AK.esc(a.kas_bank) + '</small>' : '') + (a.is_active ? '' : ' <span class="badge badge-soft-secondary">Nonaktif</span>') + '</td><td>' + (a.level ? '' : AK.esc(a.kategori_label)) + '</td><td class="num">' + teks + '</td>'
                + '<td><button type="button" class="btn btn-info btn-sm" data-ubah="' + a.id + '">Ubah</button></td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-muted">Tidak ada akun yang cocok.</td></tr>');
    }
    function cari(id) { return AKUN.filter(function (a) { return a.id === +id; })[0]; }
    function kategori() {
        var induk = cari($('#akInduk').val());
        if (induk) $('#akKategori').val(induk.kategori);
        $('#akKategori').prop('disabled', !!induk);
        $('#akKategoriKet').toggleClass('d-none', !induk);
    }
    function buka(a) {
        ubah = a;
        $('#akGalat').addClass('d-none');
        $('#akModalJudul').text(a ? 'Ubah akun ' + a.kode : 'Tambah akun');
        $('#akInduk').html('<option value="">Tanpa induk</option>' + AKUN.filter(function (x) { return x.is_induk && (!a || x.id !== a.id) && (x.is_active || (a && a.parent_id === x.id)); }).map(function (x) { return '<option value="' + x.id + '">' + AK.esc(x.kode + ' ' + x.nama) + '</option>'; }).join('')).val(a ? a.parent_id || '' : '');
        $('#akKode').val(a ? a.kode : ''); $('#akNama').val(a ? a.nama : ''); $('#akKategori').val(a ? a.kategori : 'beban');
        $('#akJadiInduk').prop('checked', a ? a.is_induk : false); $('#akKontra').prop('checked', a ? a.kontra : false); $('#akAktif').prop('checked', a ? a.is_active : true);
        $('#akHapus').toggleClass('d-none', !a || !a.bisa_dihapus);
        kategori();
        $('#akModal').modal('show');
    }

    $('#akBu').on('change', muat);
    $('#akCari').on('input', gambar); $('#akMati').on('change', gambar);
    $('#akTambah').on('click', function () { buka(null); });
    $('#akInduk').on('change', kategori);
    $('#akTabel').on('click', '[data-ubah]', function () { buka(cari($(this).data('ubah'))); });
    $('#akHapus').on('click', function () {
        var a = ubah;
        AK.tanya('Hapus akun?', a.kode + ' ' + a.nama, 'Hapus').then(function (r) { if (r.value) AK.kirim('DELETE', BASE + '/' + a.id).done(function (r) { $('#akModal').modal('hide'); AK.beres(r.message); muat(); }); });
    });
    $('#akStandar').on('click', function () { AK.kunci($(this), AK.kirim('POST', BASE + '/standar', {})).done(function (r) { AK.beres(r.message); muat(); }); });
    $('#akForm').on('submit', function (e) {
        e.preventDefault();
        AK.kunci($('#akSimpan'), AK.kirim(ubah ? 'PUT' : 'POST', BASE + (ubah ? '/' + ubah.id : ''), {
            parent_id: $('#akInduk').val() || null, kode: $('#akKode').val().trim(), nama: $('#akNama').val().trim(), kategori: $('#akKategori').val(),
            kontra: $('#akKontra').is(':checked'), is_induk: $('#akJadiInduk').is(':checked'), is_active: $('#akAktif').is(':checked')
        }, $('#akGalat'))).done(function (r) { $('#akModal').modal('hide'); AK.beres(r.message); muat(); });
    });
    muat();
});
</script>
@endsection
