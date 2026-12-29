{{-- Surat rujuk / permintaan konsultasi; data from RawatJalanController@printRujukSurat. $kopPaper: 148 = A5 --}}
@php
    $a5 = ($kopPaper ?? 210) < 210;
    $rapat = $rapat ?? 0; // less spacing when that saves a page (PdfLetterhead::suratPdf)
    $padat = $rapat > 1;
    $judul = $rujuk->jenis_permintaan === 'Konsultasi' ? 'Surat Permintaan Konsultasi' : 'Surat Rujukan';
    $baris = fn (string $bagian) => implode("\n", $catatan[$bagian] ?? []);
    // What was typed at the rujuk goes first; a part that was not recorded is left out, except the diagnosa
    $isi = array_filter([
        'Anamnesis' => $baris('anamnesis'),
        'Pemeriksaan' => $baris('pemeriksaan'),
        'Penunjang' => trim((string) $rujuk->penunjang) ?: $baris('penunjang'),
        'Diagnosa' => trim((string) $rujuk->keterangan) ?: ($baris('diagnosis') ?: '-'),
        'Terapi' => $baris('terapi'),
    ], fn ($teks) => $teks !== '');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>{{ $judul }} - {{ optional($rujuk->pasien)->nama ?? '-' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        @page { margin: 25mm 15mm; }
    body { font-family: Arial, Helvetica, sans-serif; color:#111; font-size:{{ $a5 ? 10 : 13 }}px }
    .header { display:flex; align-items:center; justify-content:space-between; }
    .logo { width:180px; }
    .clinic { text-align:right; }
    .clinic h4 { margin:0; font-size:15px; }
        .clinic .small { font-size:10px; color:#333 }
        hr.topline { border:0; border-top:2px solid #000; margin-top:6px; }
    .title { text-align:center; margin-top:6px; margin-bottom:8px; font-weight:700; font-size:{{ $a5 ? 13 : 16 }}px; }
    /* Keeps the signature low on the page as before, and lets a long text push it further down */
    .isi { min-height: {{ $rapat || mb_strlen(implode('', $isi)) > 700 ? 0 : ($a5 ? 82 : 145) }}mm; margin-bottom: 10px; }
    .box { border:1px solid #000; padding:{{ $a5 ? 6 : ($padat ? 6 : 12) }}px; margin-top:8px; }
        .box .topcells { display:flex; }
        .topcells .cell { flex:1; border:1px solid #000; padding:6px; font-size:12px }
        .details { margin-top:8px; }
        table.details-table { width:100%; border-collapse:collapse; }
    table.details-table td { vertical-align:top; padding:{{ $a5 ? ($padat ? 1 : 4) : ($padat ? 2 : 8) }}px {{ $a5 ? 4 : 8 }}px; font-size:{{ $a5 ? ($padat ? 9 : 10) : ($padat ? 12 : 13) }}px }
        td.label { width:18%; font-weight:700; white-space:nowrap; }
        td.colon { width:2%; }
        td.value { width:30%; }
        td.label-right { width:18%; font-weight:700; text-align:right; }
        .signature-block { margin-top:40px; }
        .bottom-right { margin-left: 35%; text-align:center; page-break-inside: avoid; }
        .qr { width:{{ $a5 ? ($rapat ? 58 : 72) : ($rapat ? 85 : 110) }}px; height:{{ $a5 ? ($rapat ? 58 : 72) : ($rapat ? 85 : 110) }}px; }
    </style>
</head>
<body>
    {{-- Letterhead of the dokter pengirim's klinik --}}
    @include('erm.riwayatkunjungan.partials.kop')

    <div class="title">{{ mb_strtoupper($judul) }}</div>

    <div class="isi">
    {{-- Top row table moved outside the main box so it appears above the bordered box --}}
    <table style="width:100%; border-collapse:collapse; margin-bottom:6px;">
        <tr>
            <td style="width:50%; border:1px solid #000; padding:6px;">Tanggal: {{ $tanggal_surat }}</td>
            <td style="width:50%; border:1px solid #000; padding:6px;">Klinik: {{ $rujuk->visitation?->klinik?->nama ?? 'Klinik Utama Premiere Belova' }}</td>
        </tr>
    </table>

    <div class="box">
        <div class="details">
            <table class="details-table">
                <tr>
                    <td class="label">Nama</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $identitas['nama'] }}</td>
                    <td class="label-right">No RM</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $identitas['no_rm'] }}</td>
                </tr>
                <tr>
                    <td class="label">{{ $identitas['label_id'] }}</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $identitas['no_id'] }}</td>
                    <td class="label-right">Jenis Kelamin</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $identitas['gender'] }}</td>
                </tr>
                <tr>
                    <td class="label">Tgl Lahir / Umur</td>
                    <td class="colon">:</td>
                    <td class="value" colspan="4">{{ $identitas['lahir_umur'] }}</td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td class="colon">:</td>
                    <td class="value" colspan="4">{{ $identitas['alamat'] }}</td>
                </tr>
                @foreach($isi as $label => $teks)
                <tr>
                    <td class="label">{{ $label }}</td>
                    <td class="colon">:</td>
                    <td class="value" colspan="4">{!! nl2br(e($teks)) !!}</td>
                </tr>
                @endforeach
                <tr>
                    <td class="label">{{ $rujuk->jenis_permintaan === 'Konsultasi' ? 'Konsul Ke' : 'Rujuk Ke' }}</td>
                    <td class="colon">:</td>
                    <td class="value" colspan="4">{{ $rujuk->dokterTujuan?->user?->name ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    </div>

    <div class="bottom-right">
        <div style="margin-bottom:8px;">Surakarta, {{ $tanggal_surat }}</div>
        @if($ttd)
            <div style="margin-bottom:8px;"><img src="{{ $ttd }}" class="qr" /></div>
        @else
            <div class="qr" style="margin:0 auto 8px;"></div>
        @endif
        <div style="font-weight:700;">{{ $nama_dokter }}</div>
    </div>
</body>
</html>
