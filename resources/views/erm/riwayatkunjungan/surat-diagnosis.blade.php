<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Keterangan Diagnosis</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 14px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
    }
    td, th {
      padding: 6px;
      vertical-align: top;
    }
    .no-border td {
      border: none;
    }
    .header-logo {
      width: 120px;
    }
    .bold {
      font-weight: bold;
    }
    .center {
      text-align: center;
    }
    .identity-table {
      width: 100%;
      margin-top: 10px;
    }
    .identity-table td {
      padding: 6px;
      vertical-align: top;
    }
    .identity-table .label {
      text-align: right;
      width: 30%;
      padding-right: 10px;
    }
    .identity-table .value {
      text-align: left;
      width: 70%;
    }
  </style>
  @include('erm.riwayatkunjungan.partials.surat-spasi')
</head>
<body>

@include('erm.riwayatkunjungan.partials.kop')

<h3 class="center">SURAT KETERANGAN DIAGNOSIS</h3>

<p>Yang bertanda tangan di bawah ini, dokter {{ \Illuminate\Support\Str::title($kop['nama']) }}, menerangkan bahwa:</p>

<table class="identity-table no-border">
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>No RM</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['no_rm'] }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Nama</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['nama'] }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>{{ $identitas['label_id'] }}</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['no_id'] }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Tgl Lahir / Umur</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['lahir_umur'] }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Jenis Kelamin</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['gender'] }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Alamat</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ $identitas['alamat'] }}</td>
  </tr>
</table>

<p>Telah dilakukan pemeriksaan pada:</p>

<table class="identity-table no-border">
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Tanggal</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{{ \Carbon\Carbon::parse($tanggal_visit)->translatedFormat('d F Y') }}</td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Dengan diagnosis</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">
      @forelse($diagnosis_list as $diagnosis)
        <div class="diagnosis">{{ $loop->iteration }}. {{ $diagnosis }}</div>
      @empty
        -
      @endforelse
    </td>
  </tr>
  <tr>
    <td style="width: 30%; line-height: 1.2;"><strong>Keterangan</strong></td>
    <td class="sep"><strong>:</strong></td>
    <td style="line-height: 1.2;">{!! nl2br(e($keterangan)) !!}</td>
  </tr>
</table>

<p style="margin-top: 20px;">Demikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

<table style="width: 100%; margin-top: 20px;" class="no-border ttd">
  <tr>
    <td style="width: 50%;"></td>
    <td style="width: 50%; text-align: center;">
      <p>Surakarta, {{ \Carbon\Carbon::parse($tanggal_visit)->translatedFormat('d F Y') }}</p>
      
      @if(!empty($ttd_image_path))
        <img src="{{ $ttd_image_path }}" alt="Tanda Tangan" width="100">
      @else
        <div style="height: 60px;"></div>
      @endif
      <p style="margin-top: 10px;">
        <strong>{{ $nama_dokter }}</strong><br>
        {{ $spesialisasi }}
      </p>
    </td>
  </tr>
</table>

</body>
</html>
