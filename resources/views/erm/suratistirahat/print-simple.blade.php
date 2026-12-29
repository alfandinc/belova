<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Keterangan Istirahat</title>
  {{-- Shared look of the A4 surat (istirahat / mondok) --}}
  @include('erm.suratistirahat.partials.surat-style')
</head>
<body>
@include('erm.riwayatkunjungan.partials.kop')

<div class="surat-title">SURAT KETERANGAN ISTIRAHAT</div>

<p>Yang bertanda tangan di bawah ini, dokter {{ \Illuminate\Support\Str::title($kop['nama']) }}, menerangkan bahwa:</p>

<table class="data-table">
  @include('erm.suratistirahat.partials.surat-identitas')
</table>

<p class="justify">
  @php($terbilang = [1 => 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh'][(int) $jumlah_hari] ?? null)
  Berdasarkan hasil pemeriksaan, yang bersangkutan perlu diberikan istirahat karena sakit selama <strong>{{ $jumlah_hari }}{{ $terbilang ? ' (' . $terbilang . ')' : '' }} hari</strong>,
  terhitung mulai tanggal <strong>{{ \Carbon\Carbon::parse($tanggal_mulai)->locale('id')->translatedFormat('j F Y') }}</strong>
  sampai dengan <strong>{{ \Carbon\Carbon::parse($tanggal_selesai)->locale('id')->translatedFormat('j F Y') }}</strong>.
</p>
<p class="justify">Demikian surat keterangan ini diberikan untuk diketahui dan dipergunakan seperlunya.</p>

@include('erm.suratistirahat.partials.surat-ttd')
</body>
</html>
