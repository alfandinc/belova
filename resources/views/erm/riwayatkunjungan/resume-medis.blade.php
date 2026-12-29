<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Ringkasan Pasien Pulang</title>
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
      border: 1px solid #000;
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

<table class="identity-table no-border">
  <tr>
    <td style="width: 15%; line-height: 1.25;"><strong>Nama</strong></td><td class="sep"><strong>:</strong></td><td style="width: 38%; line-height: 1.25;">{{ $identitas['nama'] }}</td>
    <td style="width: 12%; line-height: 1.25;"><strong>No RM</strong></td><td class="sep"><strong>:</strong></td><td style="width: 31%; line-height: 1.25;">{{ $identitas['no_rm'] }}</td>
  </tr>
  <tr>
    <td style="width: 15%; line-height: 1.25;"><strong>{{ $identitas['label_id'] }}</strong></td><td class="sep"><strong>:</strong></td><td style="width: 38%; line-height: 1.25;">{{ $identitas['no_id'] }}</td>
    <td style="width: 12%; line-height: 1.25;"><strong>Tgl Lahir</strong></td><td class="sep"><strong>:</strong></td><td style="width: 31%; line-height: 1.25;">{{ $identitas['lahir_umur'] }}</td>
  </tr>
  <tr>
    <td style="width: 15%; line-height: 1.25;"><strong>Jenis Kelamin</strong></td><td class="sep"><strong>:</strong></td><td style="width: 38%; line-height: 1.25;">{{ $identitas['gender'] }}</td>
    <td style="width: 12%; line-height: 1.25;"><strong>No Telp.</strong></td><td class="sep"><strong>:</strong></td><td style="width: 31%; line-height: 1.25;">{{ $identitas['telp'] }}</td>
  </tr>
  <tr>
    <td style="line-height: 1.25;"><strong>Alamat</strong></td><td class="sep"><strong>:</strong></td><td colspan="4" style="line-height: 1.25;">{{ $identitas['alamat'] }}</td>
  </tr>
</table>

<hr>

<h3 class="center">RINGKASAN PASIEN PULANG (RAWAT JALAN)</h3>

<table>
  <tr>
    <td><strong>Tanggal:</strong> {{ \Carbon\Carbon::parse($tanggal_visit)->translatedFormat('d F Y') }}</td>
    <td><strong>Klinik:</strong> {{ $kop['nama'] }}</td>
  </tr>
</table>

<table>
  <tr>
    <td class="bold">Anamnesis :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $anamnesis])



  <tr>
    <td class="bold">Pemeriksaan Fisik :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $pemeriksaan])

  @if (!empty($odontogram))
  <tr>
    <td class="bold">Status Gigi (Odontogram) :</td>
  </tr>
  <tr>
    <td>@include('erm.riwayatkunjungan.partials.odontogram-print', ['odontogram' => $odontogram])</td>
  </tr>
  @endif



  <tr>
    <td class="bold">Penunjang :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $penunjang])



  <tr>
    <td class="bold">Diagnosis :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $diagnosis])



  <tr>
    <td class="bold">Terapi :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $terapi])



  <tr>
    <td class="bold">Instruksi Tindak Lanjut :</td>
  </tr>
  @include('erm.riwayatkunjungan.partials.resume-isi', ['baris' => $tindak_lanjut])
</table>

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
      <p style="margin-top: 10px;"><strong>{{ $nama_dokter }}</strong></p>
    </td>
  </tr>
</table>

</body>


</html>
