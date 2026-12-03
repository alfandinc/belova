@php
    $badge = ['diajukan' => 'badge-warning', 'menunggu_retur' => 'badge-warning', 'diapprove' => 'badge-success', 'ditolak' => 'badge-danger'][$retur->status] ?? 'badge-secondary';
    $pending = in_array($retur->status, ['diajukan', 'menunggu_retur'], true);
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-start mb-3">
    <div>
        <div class="h5 mb-1">{{ $retur->no_retur }} <span class="badge {{ $badge }}">{{ $statusLabel }}</span></div>
        <div class="small text-muted">
            Tanggal retur {{ $retur->tanggal_retur ? \Carbon\Carbon::parse($retur->tanggal_retur)->format('d/m/Y') : '-' }}
            · Faktur {{ optional($retur->fakturbeli)->no_faktur ?? '-' }}
            · {{ optional($retur->pemasok)->nama ?? '-' }}
        </div>
    </div>
</div>

@if($pending)
    <div class="alert alert-warning small py-2">Menunggu persetujuan. <strong>Stok belum berkurang</strong> sampai retur disetujui.</div>
@elseif($retur->status === 'diapprove')
    <div class="alert alert-success small py-2">Disetujui{{ $approver ? ' oleh ' . $approver->name : '' }}{{ $retur->approved_at ? ' pada ' . $retur->approved_at->format('d/m/Y H:i') : '' }}. Stok sudah dikurangi.</div>
@elseif($retur->status === 'ditolak')
    <div class="alert alert-danger small py-2">Ditolak{{ $approver ? ' oleh ' . $approver->name : '' }}. Stok tidak berubah.@if($retur->rejected_reason)<br>Alasan: {{ $retur->rejected_reason }}@endif</div>
@endif

<div class="table-responsive">
    <table class="table table-bordered table-sm">
        <thead class="thead-light">
            <tr>
                <th>Obat</th>
                <th>Gudang</th>
                <th>Batch / ED</th>
                <th class="text-right">Qty Retur</th>
                <th class="text-right" title="Harga netto dari faktur: setelah diskon & pajak item, diskon & pajak global (tanpa ongkir)">Harga Satuan</th>
                <th class="text-right">Nilai</th>
                <th>Alasan</th>
            </tr>
        </thead>
        <tbody>
            @php
                $rp = function ($n) { return 'Rp ' . number_format(round((float) $n), 0, ',', '.'); };
                $totalNilai = 0;
            @endphp
            @foreach($retur->items as $item)
            @php
                $harga = $hargaSatuan[$item->fakturbeli_item_id] ?? 0;
                $nilai = (float) $item->qty * $harga;
                $totalNilai += $nilai;
            @endphp
            <tr>
                <td>{{ $item->obat->nama ?? '-' }}</td>
                <td>{{ $item->gudang->nama ?? '-' }}</td>
                <td><code>{{ $item->batch ?? '-' }}</code>{{ $item->expiration_date ? ' · ' . \Carbon\Carbon::parse($item->expiration_date)->format('d/m/Y') : '' }}</td>
                <td class="text-right font-weight-bold">{{ $item->qty }}</td>
                <td class="text-right">{{ $rp($harga) }}</td>
                <td class="text-right">{{ $rp($nilai) }}</td>
                <td>{{ $item->alasan ?: '-' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-weight-bold">
                <td colspan="5" class="text-right">Total Nilai Retur</td>
                <td class="text-right">{{ $rp($totalNilai) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
@if($retur->notes)
    <p class="small text-muted mb-2"><strong>Catatan:</strong> {{ $retur->notes }}</p>
@endif

<div class="d-flex flex-wrap justify-content-end">
    @if($retur->status === 'diapprove' && $potonganInkaso)
        {{-- settled as money: no faktur pengganti --}}
        <span class="small text-muted mr-auto align-self-center"><i class="fas fa-money-bill-wave"></i> Sudah memotong pembayaran Inkaso {{ optional($potonganInkaso->pengajuan)->kode_pengajuan }}</span>
    @elseif($retur->status === 'diapprove')
        <a href="{{ route('erm.fakturbeli.create', ['replace_retur_id' => $retur->id]) }}" class="btn btn-outline-primary btn-sm mr-auto btn-faktur-pengganti" data-retur="{{ $retur->id }}"><i class="fas fa-file-medical"></i> Buat Faktur Pengganti</a>
    @endif
    @if($pending && $canDecide)
        <button class="btn btn-outline-danger btn-sm mr-2" id="btn-reject-retur" data-id="{{ $retur->id }}" data-nomor="{{ $retur->no_retur }}"><i class="fas fa-times"></i> Tolak</button>
        <button class="btn btn-success btn-sm" id="btn-approve-retur" data-id="{{ $retur->id }}" data-nomor="{{ $retur->no_retur }}"><i class="fas fa-check"></i> Setujui & kurangi stok</button>
    @endif
</div>
