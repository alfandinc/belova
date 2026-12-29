<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Keterangan Sehat</title>
  {{-- Shared look of the surat (istirahat / mondok / rujuk / sehat) --}}
  @include('erm.suratistirahat.partials.surat-style')
</head>
<body>
@include('erm.riwayatkunjungan.partials.kop')

<div class="surat-title">{{ $surat->sehat ? 'SURAT KETERANGAN SEHAT' : 'SURAT KETERANGAN KESEHATAN' }}</div>

<p>Yang bertanda tangan di bawah ini, dokter {{ \Illuminate\Support\Str::title($kop['nama']) }}, menerangkan bahwa:</p>

<table class="data-table">
  @include('erm.suratistirahat.partials.surat-identitas')
</table>

<p>Telah menjalani pemeriksaan kesehatan pada tanggal {{ $tanggal_periksa }}@if($pemeriksaan), dengan hasil:@else.@endif</p>

@if($pemeriksaan)
  {{-- Two columns, so the surat stays on one page in A5 --}}
  <table class="data-table">
    @foreach(array_chunk($pemeriksaan, 2, true) as $baris)
      <tr>
        @foreach($baris as $label => $nilai)
          <td class="lbl">{{ $label }}</td><td class="sep">:</td><td style="width: 25%;">{{ $nilai }}</td>
        @endforeach
        @if(count($baris) === 1)
          <td colspan="3"></td>
        @endif
      </tr>
    @endforeach
  </table>
@endif

<p>Berdasarkan hasil pemeriksaan tersebut, yang bersangkutan dinyatakan <strong>{{ $surat->sehat ? 'SEHAT' : 'TIDAK SEHAT' }}</strong>.</p>
@if($surat->catatan)
  <p><strong>Catatan:</strong> {!! nl2br(e($surat->catatan)) !!}</p>
@endif
<p>Surat keterangan ini diberikan untuk keperluan <strong>{{ $surat->keperluan }}</strong>.</p>

@include('erm.suratistirahat.partials.surat-ttd')
</body>
</html>
