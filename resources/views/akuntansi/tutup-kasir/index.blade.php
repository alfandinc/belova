@extends('layouts.finance.app')
@section('title', 'Tutup Kasir')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
@include('akuntansi.partials.gaya')
<style>
.tk-pecahan { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px 24px; }
.tk-pecahan label { display: flex; align-items: center; gap: 10px; margin: 0; }
.tk-pecahan span { flex: 0 0 90px; text-align: right; font-variant-numeric: tabular-nums; }
.tk-pecahan input { max-width: 110px; text-align: right; }
.tk-jumlah { font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
.tk-kotak { border: 1px solid rgba(128,128,128,.3); border-radius: 4px; padding: 14px 16px; }
.tk-hasil { display: flex; flex-wrap: wrap; gap: 8px 32px; } .tk-hasil small { display: block; } .tk-hasil b { font-size: 17px; font-variant-numeric: tabular-nums; }
</style>
<div class="container-fluid ak">
    <div class="ak-kepala"><div>
        <h4>Tutup Kasir</h4>
        <p class="text-muted">Hitung uang fisik di laci pada akhir hari. Setelah disimpan, sistem membandingkannya dengan buku.</p>
    </div></div>

    @if($laci->isEmpty())
    <div class="card"><div class="card-body">Belum ada kas untuk klinik ini. Finance memilih kas untuk metode bayar Tunai di Pengaturan Akuntansi &gt; Pemetaan Akun.</div></div>
    @else
    <div class="card"><div class="card-body">
        <div class="ak-saring">
            <div class="lebar"><label for="tkKas">Kas</label><select id="tkKas" class="form-control">@foreach($laci as $l)<option value="{{ $l['id'] }}" data-hari="{{ $l['hari'] }}">{{ $l['nama'] }}</option>@endforeach</select></div>
            <div><label for="tkTanggal">Tanggal</label><input type="date" id="tkTanggal" class="form-control"></div>
            <div style="flex:1 1 260px" class="pb-2" id="tkBelum"></div>
        </div>
        <div class="alert alert-danger ak-pesan d-none" id="tkGalat"></div>
        <div id="tkHasil" class="d-none mb-3"></div>
        <form id="tkForm" autocomplete="off">
            <div class="tk-pecahan mb-3">@foreach(\App\Services\Akuntansi\TutupKasirService::PECAHAN as $p)<label><span>{{ number_format($p, 0, ',', '.') }}</span> × <input class="form-control tk-lembar" inputmode="numeric" maxlength="6" data-nominal="{{ $p }}"></label>@endforeach</div>
            <div class="d-flex flex-wrap align-items-end" style="gap:12px 24px">
                <div><small class="text-muted d-block">Jumlah uang fisik</small><span class="tk-jumlah" id="tkJumlah">0</span></div>
                <button class="btn btn-primary" id="tkSimpan">Simpan</button>
            </div>
        </form>
    </div></div>
    <div class="card"><div class="card-body">
        <h5 class="mt-0">Riwayat</h5>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Tanggal</th><th class="num">Uang fisik</th><th class="num">Menurut buku</th><th class="num">Selisih</th><th class="pl-4">Penjelasan</th><th>Dihitung oleh</th><th>Status</th>@if($isAdmin)<th>Aksi</th>@endif</tr></thead><tbody id="tkRiwayat"></tbody></table></div>
    </div></div>
    @endif
</div>
@endsection

@section('scripts')
@include('akuntansi.partials.alat')
<script>
$(function () {
    var BASE = @json(url('/akuntansi/tutup-kasir')), BUKA_JURNAL = @json(url('/akuntansi/jurnal?buka=')), IS_ADMIN = @json($isAdmin), T = null, WARNA = { cocok: 'success', menunggu: 'warning', disetujui: 'secondary' };
    if (!$('#tkKas').length) return;
    var q = new URLSearchParams(window.location.search);
    if (q.get('kas') && $('#tkKas option[value="' + parseInt(q.get('kas'), 10) + '"]').length) $('#tkKas').val(parseInt(q.get('kas'), 10));
    function hariIni() { return $('#tkKas :selected').data('hari'); }
    function selisih(s) { return s === 0 ? '0' : '<span class="text-danger">' + (s > 0 ? '+' : '') + AK.uang(s) + '</span>'; }
    function status(t) { return '<span class="badge badge-soft-' + WARNA[t.status] + '">' + AK.esc(t.status_label) + '</span>'; }

    function jumlah() {
        var n = 0, salah = false;
        $('.tk-lembar').each(function () { var v = this.value.trim(), ok = v === '' || /^\d+$/.test(v); $(this).toggleClass('is-invalid', !ok); if (!ok) salah = true; else n += (+v || 0) * $(this).data('nominal'); });
        $('#tkJumlah').text(AK.uang(n * 100));
        return salah ? null : n;
    }
    function muat() {
        $('#tkGalat').addClass('d-none');
        $.getJSON(BASE + '/' + $('#tkKas').val(), { tanggal: $('#tkTanggal').val() }).done(function (r) {
            T = r.tutup;
            var lain = r.belum.filter(function (h) { return h !== $('#tkTanggal').val(); });
            $('#tkBelum').html(lain.length ? '<span class="text-muted">Belum dihitung: </span>' + lain.map(function (h) { return '<a href="#" data-hari="' + h + '">' + AK.tanggal(h) + '</a>'; }).join(', ') : '');
            $('.tk-lembar').val(function () { return T && T.pecahan[$(this).data('nominal')] || ''; }).removeClass('is-invalid');
            jumlah();
            hasil(r.menunggu);
            var kunci = T && T.status === 'disetujui';
            $('.tk-lembar, #tkSimpan').prop('disabled', !!kunci); $('#tkSimpan').text(T ? 'Hitung Ulang' : 'Simpan');
            $('#tkRiwayat').html(r.riwayat.map(function (t) {
                return '<tr data-id="' + t.id + '"><td class="text-nowrap"><a href="#" data-hari="' + t.tanggal + '">' + AK.tanggal(t.tanggal) + '</a></td><td class="num">' + AK.uang(t.fisik) + '</td><td class="num">' + AK.uang(t.buku) + '</td><td class="num">' + selisih(t.selisih) + '</td><td class="pl-4">' + AK.esc(t.catatan) + '</td><td>' + AK.esc(t.oleh) + '<br><small class="text-muted">' + AK.esc(t.waktu) + '</small></td><td>' + status(t) + (t.penyetuju ? '<br><small class="text-muted">' + AK.esc(t.penyetuju) + '</small>' : '') + '</td>'
                    + (IS_ADMIN ? '<td>' + (t.status === 'menunggu' ? '<button type="button" class="btn btn-success btn-sm" data-setujui' + (t.catatan ? '' : ' disabled title="Penjelasan selisihnya belum diisi"') + '>Setujui</button>' : t.jurnal_id ? '<a class="btn btn-secondary btn-sm" href="' + BUKA_JURNAL + t.jurnal_id + '">Lihat jurnal</a>' : '') + '</td>' : '') + '</tr>';
            }).join('') || '<tr><td colspan="8" class="text-muted">Belum ada hitungan.</td></tr>');
        }).fail(function (x) { $('#tkGalat').text(x.status === 422 ? 'Periksa tanggalnya.' : 'Gagal dimuat. Muat ulang halaman.').removeClass('d-none'); });
    }
    function hasil(menunggu) { // only after counting: the kasir counts without knowing the answer
        if (!T) { $('#tkHasil').addClass('d-none'); return; }
        $('#tkHasil').removeClass('d-none').html('<div class="tk-kotak"><div class="tk-hasil"><div><small class="text-muted">Uang fisik</small><b>' + AK.uang(T.fisik) + '</b></div><div><small class="text-muted">Menurut buku</small><b>' + AK.uang(T.buku) + '</b></div><div><small class="text-muted">Selisih</small><b>' + selisih(T.selisih) + '</b></div><div><small class="text-muted">Status</small>' + status(T) + '</div></div>'
            + (T.status === 'menunggu' ? '<div class="mt-2">' + (menunggu ? 'Ada kas masuk/keluar yang belum disetujui Admin sebesar ' + AK.uang(menunggu) + '. Itu bisa menjadi sebabnya.<br>' : '') + '<label for="tkJelas" class="mt-1">Penjelasan selisih (wajib, dibaca Admin)</label><div class="d-flex" style="gap:8px"><input id="tkJelas" class="form-control" maxlength="500" value="' + AK.esc(T.catatan) + '"><button type="button" class="btn btn-primary" id="tkKirimJelas">Kirim</button></div></div>' : '') + '</div>');
    }
    function pindah(h) { $('#tkTanggal').val(h); muat(); window.scrollTo(0, 0); }

    $('#tkKas').on('change', function () { $('#tkTanggal').attr('max', hariIni()).val(hariIni()); muat(); });
    $('#tkTanggal').attr('max', hariIni()).val(hariIni()).on('change', muat);
    $(document).on('click', '[data-hari]:not(option)', function (e) { e.preventDefault(); pindah($(this).data('hari')); });
    $('.tk-lembar').on('input', jumlah);
    $('#tkForm').on('submit', function (e) {
        e.preventDefault();
        if (jumlah() === null) { $('#tkGalat').text('Jumlah lembar diisi angka saja.').removeClass('d-none'); return; }
        var isi = {};
        $('.tk-lembar').each(function () { if (this.value.trim()) isi[$(this).data('nominal')] = this.value.trim(); });
        function kirim() { AK.kunci($('#tkSimpan'), AK.kirim('POST', BASE + '/' + $('#tkKas').val(), { tanggal: $('#tkTanggal').val(), pecahan: isi }, $('#tkGalat'))).done(function (r) { if (!r.tutup.selisih) AK.beres(r.message); muat(); window.scrollTo(0, 0); }); }
        if ($.isEmptyObject(isi)) AK.tanya('Laci kosong?', 'Belum ada lembar yang diisi, jadi uang fisiknya Rp 0.', 'Ya, kosong').then(function (r) { if (r.value) kirim(); }); else kirim();
    });
    $('#tkHasil').on('click', '#tkKirimJelas', function () { AK.kunci($(this), AK.kirim('POST', BASE + '/' + T.id + '/jelaskan', { catatan: $('#tkJelas').val() }, $('#tkGalat'))).done(function (r) { AK.beres(r.message); muat(); }); });
    $('#tkRiwayat').on('click', '[data-setujui]', function () {
        var $tr = $(this).closest('tr'), $b = $(this);
        AK.tanya('Setujui selisih?', $tr.find('td').eq(0).text() + ', selisih ' + $tr.find('td').eq(3).text() + '\n' + $tr.find('td').eq(4).text() + '\n\nSelisihnya dihitung ulang dari buku saat ini, lalu dicatat ke akun Selisih Kas.', 'Setujui').then(function (r) {
            if (r.value) AK.kunci($b, AK.kirim('POST', BASE + '/' + $tr.data('id') + '/setujui', {})).done(function (r) { AK.beres(r.message); muat(); });
        });
    });
    muat();
});
</script>
@endsection
