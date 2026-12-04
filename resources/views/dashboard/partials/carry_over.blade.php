{{--
    Target with carry-over (RevenueTargets::carryOver): this month's target, the saldo brought from the
    months before (kekurangan adds, kelebihan subtracts), the effective target with its meter and gap, and a
    foldable saldo table per month. $carry, $monthTarget, $monthLabel, $pace, $mtd
--}}
@php
    use App\Support\Dashboard\Fmt;
    $tone = fn ($v) => $v < -0.5 ? 'is-minus' : ($v > 0.5 ? 'is-plus' : '');
@endphp

<div class="dw-section-label">Target {{ $monthLabel }} <span class="dw-carry-tag">+ saldo bulan lalu</span></div>
@if ($monthTarget <= 0)
    <div class="dw-stat-meta">Target {{ $monthLabel }} belum diisi.</div>
@else
    <table class="dw-carry">
        <tr><td>Target bulan ini</td><td class="dw-num">{{ Fmt::rp($monthTarget) }}</td></tr>
        @if (abs($carry['carry']) >= 0.5)
            <tr class="{{ $tone($carry['carry']) }}">
                <td>{{ $carry['carry'] < 0 ? '+ Kekurangan' : '− Kelebihan' }} s/d bulan lalu</td>
                <td class="dw-num">{{ Fmt::rp(abs($carry['carry'])) }}</td>
            </tr>
        @endif
        <tr class="dw-carry-total"><td>= Target efektif</td><td class="dw-num">{{ Fmt::rp($carry['effective']) }}</td></tr>
    </table>
    @if ($carry['effective'] > 0)
        <x-dash.meter :pct="$carry['effectivePct']" :pace="$pace" />
        <div class="dw-stat-meta">{{ Fmt::rpShort($mtd) }} / {{ Fmt::rpShort($carry['effective']) }} · tercapai {{ Fmt::pct($carry['effectivePct'], 1) }}</div>
        <x-dash.target-gap :gap="$carry['effectiveGap']" />
    @else
        <div class="dw-gap is-done"><i data-feather="check-circle"></i><span>Kelebihan bulan-bulan sebelumnya sudah menutup target {{ $monthLabel }}.</span></div>
    @endif

    @if (count($carry['ledger']) > 1)
        <details class="dw-carry-ledger">
            <summary>Saldo per bulan</summary>
            <table class="dw-rank">
                <thead><tr><th>Bln</th><th class="dw-rank-val">Target</th><th class="dw-rank-val">Omset</th><th class="dw-rank-val">Selisih</th><th class="dw-rank-val">Saldo</th></tr></thead>
                <tbody>
                    @foreach ($carry['ledger'] as $row)
                        <tr>
                            <td class="dw-rank-name">{{ $row['label'] }}@if ($row['running']) <small class="text-muted">(berjalan)</small>@endif</td>
                            <td class="dw-rank-val">{{ Fmt::rpShort($row['target']) }}</td>
                            <td class="dw-rank-val">{{ Fmt::rpShort($row['actual']) }}</td>
                            <td class="dw-rank-val {{ $tone($row['selisih']) }}">{{ ($row['selisih'] < 0 ? '−' : '+') . Fmt::rpShort(abs($row['selisih'])) }}</td>
                            <td class="dw-rank-val {{ $tone($row['saldo']) }}"><strong>{{ ($row['saldo'] < 0 ? '−' : '+') . Fmt::rpShort(abs($row['saldo'])) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="dw-note mt-1 mb-0">Saldo minus = kekurangan yang dibawa ke bulan berikutnya, plus = kelebihan yang mengurangi target berikutnya. Mulai lagi dari nol setiap Januari; bulan tanpa target tidak dihitung.</p>
        </details>
    @endif
@endif
