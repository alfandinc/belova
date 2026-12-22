@extends('layouts.erm.app')

@section('title', 'ERM | Rekap Pasien Slimming')
@section('no_charts', '1')
@section('navbar')
    @include('layouts.erm.navbar')
@endsection

@section('content')
<style>
    .ls-stat .h4 { font-weight: 700; margin-bottom: 0; }
    #lsTable td { vertical-align: middle; }
    .ls-progress { height: 8px; min-width: 70px; }
</style>
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 mb-3" style="gap:8px">
        <div>
            <h4 class="page-title mb-0">Rekap Pasien Slimming</h4>
            <small class="text-muted">Semua pasien yang punya data pengukuran slimming: progress berat badan, target, sisa sesi paket, dan siapa yang perlu dihubungi lagi. "Perlu follow up" = tidak ada kunjungan slimming lebih dari {{ $followUpDays }} hari.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body py-2">
            <form method="GET" class="d-flex flex-wrap align-items-center" style="gap:8px">
                <select name="klinik_id" class="form-control form-control-sm" style="width:auto">
                    <option value="">Semua klinik</option>
                    @foreach($kliniks as $klinik)
                        <option value="{{ $klinik->id }}" @selected((string) $filters['klinik_id'] === (string) $klinik->id)>{{ $klinik->nama }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-control form-control-sm" style="width:auto">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="follow_up" @selected($filters['status'] === 'follow_up')>Perlu follow up</option>
                </select>
                <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" style="width:220px" placeholder="Cari nama / No. RM">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Tampilkan</button>
                @if($filters['klinik_id'] || $filters['status'] || $filters['q'])
                    <a href="{{ route('erm.slimming.laporan') }}" class="btn btn-light btn-sm">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <div class="row">
        @foreach([
            ['Pasien', $summary['pasien'], 'text-dark'],
            ['Aktif', $summary['aktif'], 'text-success'],
            ['Perlu follow up', $summary['follow_up'], 'text-danger'],
            ['Total BB turun', number_format($summary['total_turun'], 1, ',', '.') . ' kg', 'text-primary'],
            ['Rata-rata perubahan', ($summary['rata_turun'] >= 0 ? '−' : '+') . number_format(abs($summary['rata_turun']), 1, ',', '.') . ' kg', 'text-primary'],
            ['Sisa sesi paket', $summary['sisa_sesi'], 'text-dark'],
        ] as [$label, $value, $class])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card ls-stat">
                    <div class="card-body py-2">
                        <small class="text-muted">{{ $label }}</small>
                        <div class="h4 {{ $class }}">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table id="lsTable" class="table table-sm table-bordered table-striped w-100 mb-0">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th class="text-right">Kunjungan</th>
                            <th>Pertama</th>
                            <th>Terakhir</th>
                            <th class="text-right">BB Awal</th>
                            <th class="text-right">BB Terakhir</th>
                            <th class="text-right">Perubahan</th>
                            <th class="text-right">Target</th>
                            <th>Progress</th>
                            <th class="text-right">Sisa Sesi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php
                                $phone = preg_replace('/\D+/', '', (string) $row['no_hp']);
                                if (str_starts_with($phone, '0')) {
                                    $phone = '62' . substr($phone, 1);
                                }
                                $waText = 'Halo ' . $row['nama'] . ', kami dari klinik ingin menanyakan kabar program slimming Anda. Kapan bisa kontrol kembali?';
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $row['nama'] }}</div>
                                    <small class="text-muted">{{ $row['pasien_id'] }}</small>
                                </td>
                                <td class="text-right">{{ $row['kunjungan'] }}</td>
                                <td data-order="{{ $row['first_date'] }}">{{ \Carbon\Carbon::parse($row['first_date'])->format('d/m/Y') }}</td>
                                <td data-order="{{ $row['last_date'] }}">
                                    {{ \Carbon\Carbon::parse($row['last_date'])->format('d/m/Y') }}
                                    @if($row['perlu_follow_up'])
                                        <span class="badge badge-danger">{{ $row['days_since'] }} hari</span>
                                    @else
                                        <span class="badge badge-success">{{ $row['days_since'] }} hari</span>
                                    @endif
                                </td>
                                <td class="text-right" data-order="{{ $row['start_weight'] ?? 0 }}">{{ $row['start_weight'] !== null ? number_format($row['start_weight'], 1, ',', '.') . ' kg' : '-' }}</td>
                                <td class="text-right" data-order="{{ $row['last_weight'] ?? 0 }}">{{ $row['last_weight'] !== null ? number_format($row['last_weight'], 1, ',', '.') . ' kg' : '-' }}</td>
                                <td class="text-right {{ $row['change'] !== null && $row['change'] < 0 ? 'text-success' : ($row['change'] > 0 ? 'text-danger' : '') }}" data-order="{{ $row['change'] ?? 0 }}">
                                    {{ $row['change'] !== null ? ($row['change'] > 0 ? '+' : '') . number_format($row['change'], 1, ',', '.') . ' kg' : '-' }}
                                </td>
                                <td class="text-right">{{ $row['target'] !== null ? number_format($row['target'], 1, ',', '.') . ' kg' : '-' }}</td>
                                <td data-order="{{ $row['progress'] ?? -1 }}">
                                    @if($row['progress'] !== null)
                                        <div class="d-flex align-items-center" style="gap:6px">
                                            <div class="progress ls-progress flex-grow-1"><div class="progress-bar bg-success" style="width: {{ $row['progress'] }}%"></div></div>
                                            <small>{{ $row['progress'] }}%</small>
                                        </div>
                                    @else
                                        <small class="text-muted">-</small>
                                    @endif
                                </td>
                                <td class="text-right">{{ $row['sisa_sesi'] ?: '-' }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('erm.slimming.create', $row['last_visitation_id']) }}" target="_blank" class="btn btn-outline-primary btn-sm" title="Buka data slimming"><i class="fas fa-weight"></i> Buka</a>
                                    @if($phone !== '')
                                        <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm" title="Kirim WhatsApp"><i class="fab fa-whatsapp"></i> WA</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        $('#lsTable').DataTable({
            order: [[3, 'desc']],
            pageLength: 25,
            language: { search: 'Cari:', lengthMenu: 'Tampil _MENU_', info: '_START_-_END_ dari _TOTAL_ pasien', emptyTable: 'Belum ada data slimming', paginate: { previous: '‹', next: '›' } }
        });
    });
</script>
@endsection
