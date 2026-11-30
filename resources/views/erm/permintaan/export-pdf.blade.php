<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<title>Rekap Permintaan Pembelian</title>
	<style>
		body { font-family: sans-serif; font-size: 10px; color: #222; }
		table { width: 100%; border-collapse: collapse; }
		.grid th, .grid td { border: 1px solid #999; padding: 3px 4px; vertical-align: top; }
		.grid th { background: #e9eef5; text-align: left; }
		.r { text-align: right; }
		.c { text-align: center; }
		.muted { color: #666; }
		.total-row td { background: #f3f6fa; font-weight: bold; }
		h3 { font-size: 12px; margin: 14px 0 4px 0; }
		.status-waiting_approval { color: #b07d00; font-weight: bold; }
		.status-approved { color: #1e7e34; font-weight: bold; }
		.status-rejected { color: #c82333; font-weight: bold; }
		.warn { color: #b07d00; font-size: 8px; }
	</style>
</head>
<body>
	@php
		$rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
		$num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
		$tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
	@endphp

	<table style="margin-bottom: 8px;">
		<tr>
			<td style="width:70px; vertical-align:top;">
				<img src="{{ \App\Support\PdfLetterhead::klinikLogo(2, 'img/header-belova.png') }}" alt="Logo" style="height:60px;">
			</td>
			<td style="text-align:right; vertical-align:top;">
				<span style="font-size:18px; font-weight:bold;">Rekap Permintaan Pembelian</span><br>
				<span style="font-size:11px;">Klinik Pratama Belova Skin &amp; Beauty Center</span><br>
				<span class="muted">{{ $rows->count() }} permintaan · dicetak {{ now()->format('d/m/Y H:i') }}{{ $dicetakOleh ? ' oleh ' . $dicetakOleh : '' }}</span>
			</td>
		</tr>
	</table>

	{{-- Summary --}}
	<table class="grid">
		<thead>
			<tr>
				<th class="c" style="width:25px;">No</th>
				<th>No Permintaan</th>
				<th>Tanggal</th>
				<th>Pemasok</th>
				<th>Dibuat oleh</th>
				<th>Status</th>
				<th class="r">Item</th>
				<th class="r">Setelah Diskon</th>
				<th class="r">PPN {{ $num($ppnRate) }}%</th>
				<th class="r">Nilai</th>
			</tr>
		</thead>
		<tbody>
			@foreach($rows as $i => $row)
				@php $p = $row['permintaan']; @endphp
				<tr>
					<td class="c">{{ $i + 1 }}</td>
					<td><b>{{ $p->no_permintaan }}</b></td>
					<td>{{ $tgl($p->request_date) }}</td>
					<td>{{ $row['pemasok'] }}</td>
					<td>{{ optional($p->creator)->name ?? '-' }}</td>
					<td class="status-{{ $p->status }}">{{ $row['status_label'] }}</td>
					<td class="r">{{ $row['items']->count() }}</td>
					<td class="r">{{ $rp($row['setelah_diskon']) }}</td>
					<td class="r">{{ $rp($row['ppn']) }}</td>
					<td class="r"><b>{{ $rp($row['total']) }}</b></td>
				</tr>
			@endforeach
			<tr class="total-row">
				<td colspan="7" class="r">TOTAL</td>
				<td class="r">{{ $rp($grandSetelahDiskon) }}</td>
				<td class="r">{{ $rp($grandPpn) }}</td>
				<td class="r">{{ $rp($grandTotal) }}</td>
			</tr>
		</tbody>
	</table>

	{{-- Detail per permintaan --}}
	@foreach($rows as $row)
		@php $p = $row['permintaan']; @endphp
		<h3>
			{{ $p->no_permintaan }} — {{ $row['pemasok'] }}
			<span class="muted" style="font-weight:normal;">· {{ $tgl($p->request_date) }} · <span class="status-{{ $p->status }}">{{ $row['status_label'] }}</span>
			@if($p->status === 'approved' && $p->approver) oleh {{ $p->approver->name }} @endif
			@if($p->status === 'rejected' && $p->rejected_reason) — {{ $p->rejected_reason }} @endif
			</span>
		</h3>
		@if($p->notes)
			<div class="muted" style="margin-bottom:3px;"><i>Catatan: {{ $p->notes }}</i></div>
		@endif
		<table class="grid">
			<thead>
				<tr>
					<th class="c" style="width:25px;">No</th>
					<th>Obat</th>
					<th>Principal</th>
					<th class="r">Qty</th>
					<th class="r">Box</th>
					<th class="r">Harga</th>
					<th class="r">Diskon</th>
					<th class="r">Setelah Diskon</th>
					<th class="r">PPN</th>
					<th class="r">Total</th>
				</tr>
			</thead>
			<tbody>
				@forelse($row['items'] as $j => $item)
					<tr>
						<td class="c">{{ $j + 1 }}</td>
						<td>{{ $item['nama_obat'] }} <span class="muted">({{ $item['jenis_obat'] }})</span>
							@unless($item['harga_ditemukan'])<br><span class="warn">harga belum ada di Master Pembelian</span>@endunless
						</td>
						<td>{{ $item['principal_name'] }}</td>
						<td class="r">{{ $num($item['qty']) }}</td>
						<td class="r">{{ $num($item['box']) }}</td>
						<td class="r">{{ $rp($item['harga']) }}</td>
						<td class="r">{{ in_array($item['diskon_type'], ['persen', 'percent', '%'], true) ? $num($item['diskon']) . '%' : $rp($item['diskon']) }}</td>
						<td class="r">{{ $rp($item['setelah_diskon']) }}</td>
						<td class="r">{{ $rp($item['ppn']) }}</td>
						<td class="r">{{ $rp($item['total_harga']) }}</td>
					</tr>
				@empty
					<tr><td colspan="10" class="c muted">Belum ada item.</td></tr>
				@endforelse
				<tr class="total-row">
					<td colspan="7" class="r">Subtotal {{ $p->no_permintaan }}</td>
					<td class="r">{{ $rp($row['setelah_diskon']) }}</td>
					<td class="r">{{ $rp($row['ppn']) }}</td>
					<td class="r">{{ $rp($row['total']) }}</td>
				</tr>
			</tbody>
		</table>
	@endforeach

	<p class="muted" style="margin-top:10px;">Nilai adalah perkiraan dari harga Master Pembelian + PPN {{ $num($ppnRate) }}%. Harga final mengikuti faktur dari pemasok.</p>
</body>
</html>
