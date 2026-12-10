{{--
    Body of one Omset dan Target block (a clinic card, or "Semua klinik" with $wide = true), always in the same
    order so the cards line up: 2×2 omset / kunjungan figures, the month target (with the saldo carried from
    earlier months, RevenueTargets::carryOver), the year target, and the foldable saldo table.
    $r: row of RevenueKlinikWidget (mtd, mom, ytd, yoy, monthTarget, ytdTarget, ytdPct, ytdGap, carry, kunjungan)
--}}
@php
    use App\Support\Dashboard\Fmt;
    $wide = $wide ?? false;
    $carry = $r->carry;
    $tone = fn ($v) => $v < -0.5 ? 'is-minus' : ($v > 0.5 ? 'is-plus' : '');
    $signed = fn ($v) => ($v < 0 ? '−' : '+') . Fmt::rpShort(abs($v));
    $k = $r->kunjungan;

    // Month target: the target set for this month; the saldo carried from earlier months is extra info below
    $monthPct = $r->monthTarget > 0 ? $r->monthPct : null;
    $effectivePct = $carry['effective'] > 0 ? $carry['effectivePct'] : 100.0;
    $kpis = [
        ['Omset ' . $monthLabel . ' (MTD)', Fmt::rp($r->mtd), $r->mom, 'vs bln lalu', null],
        ['Kunjungan (MTD)', Fmt::num($k['mtd']['visits']), $k['mtd']['trend'], 'vs bln lalu', Fmt::num($k['mtd']['pasien']) . ' pasien · ' . Fmt::num($k['mtd']['perHari'], 1) . '/hari'],
        ['Omset YTD', Fmt::rp($r->ytd), $r->yoy, 'vs thn lalu', null],
        ['Kunjungan YTD', Fmt::num($k['ytd']['visits']), $k['ytd']['trend'], 'vs thn lalu', Fmt::num($k['ytd']['pasien']) . ' pasien · ' . Fmt::num($k['ytd']['perHari'], 1) . '/hari'],
    ];
    $barClass = fn ($pct, $pace = null) => $pct >= 100 ? 'is-done' : ($pace !== null && $pct < $pace ? 'is-behind' : '');
@endphp

<div class="ot {{ $wide ? 'is-wide' : '' }}">
    <div class="ot-kpis">
        @foreach ($kpis as [$label, $value, $trend, $trendLabel, $meta])
            <div class="ot-kpi">
                <div class="ot-kpi-label">{{ $label }}</div>
                <div class="ot-kpi-value">{{ $value }}</div>
                <div class="ot-kpi-meta">
                    @if ($trend && $trend['dir'] !== 'new')
                        <x-dash.delta :trend="$trend" class="mt-0" /> <span>{{ $trendLabel }}</span>
                    @else
                        <span>belum ada pembanding</span>
                    @endif
                </div>
                @if ($meta)
                    <div class="ot-kpi-meta">{{ $meta }}</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Hari praktek / libur (day with a transacted invoice = praktek); a click lists the libur dates --}}
    <div class="ot-hari">
        <x-dash.hari-praktek :hari="$r->hari['mtd']" :title="'Bulan ' . $monthLabel" />
        <x-dash.hari-praktek :hari="$r->hari['ytd']" title="Tahun ini" />
    </div>

    <div class="ot-targets">
        {{-- Month target with carry-over --}}
        <div class="ot-target">
            <div class="ot-target-head">
                <span>Target {{ $monthLabel }}</span>
                @if ($monthPct !== null)
                    <strong class="{{ $barClass($monthPct, $pace) }}">{{ Fmt::pct($monthPct, 1) }}</strong>
                @endif
            </div>
            @if ($monthPct === null)
                <div class="ot-line">Target {{ $monthLabel }} belum diisi.</div>
            @else
                <div class="ot-bar {{ $barClass($monthPct, $pace) }}">
                    <span class="ot-bar-fill" style="width: {{ max(0, min(100, $monthPct)) }}%"></span>
                    <span class="ot-bar-pace" style="left: {{ max(0, min(100, $pace)) }}%" title="Seharusnya ±{{ Fmt::pct($pace) }} hari ini"></span>
                </div>
                <div class="ot-line">{{ Fmt::rpShort($r->mtd) }} dari <strong>{{ Fmt::rpShort($r->monthTarget) }}</strong></div>
                <x-dash.target-gap :gap="$r->monthGap" />

                {{-- Saldo carried from earlier months (since January): what the month needs with it --}}
                @if (abs($carry['carry']) >= 0.5)
                    <div class="ot-carry">
                        <div class="ot-chips">
                            <span class="ot-chip {{ $tone($carry['carry']) }}">
                                {{ $carry['carry'] < 0 ? '+ Kekurangan' : '− Kelebihan' }} s/d bulan lalu {{ Fmt::rpShort(abs($carry['carry'])) }}
                            </span>
                            @if ($carry['effective'] > 0)
                                <span class="ot-chip">
                                    Target + saldo {{ Fmt::rpShort($carry['effective']) }} · <strong class="{{ $barClass($effectivePct, $pace) }}">{{ Fmt::pct($effectivePct, 1) }}</strong>
                                </span>
                            @else
                                <span class="ot-chip">Target + saldo: <strong class="is-done">tertutup kelebihan</strong></span>
                            @endif
                        </div>
                        @if ($carry['effective'] > 0 && $carry['effectiveGap'] && !$carry['effectiveGap']['reached'] && $carry['effectiveGap']['perDay'])
                            <div class="ot-line">Termasuk saldo: kurang <strong>{{ Fmt::rp($carry['effectiveGap']['need']) }}</strong> · perlu <strong>{{ Fmt::rp($carry['effectiveGap']['perDay']) }}/hari</strong></div>
                        @endif
                    </div>
                @endif
            @endif
        </div>

        {{-- Year target --}}
        <div class="ot-target">
            <div class="ot-target-head">
                <span>Target {{ $ytdTargetLabel }}</span>
                @if ($r->ytdPct !== null)
                    <strong class="{{ $barClass($r->ytdPct) }}">{{ Fmt::pct($r->ytdPct, 1) }}</strong>
                @endif
            </div>
            @if ($r->ytdPct === null)
                <div class="ot-line">Target tahun ini belum diisi.</div>
            @else
                <div class="ot-bar {{ $barClass($r->ytdPct) }}">
                    <span class="ot-bar-fill" style="width: {{ max(0, min(100, $r->ytdPct)) }}%"></span>
                </div>
                <div class="ot-line">{{ Fmt::rpShort($r->ytd) }} dari <strong>{{ Fmt::rpShort($r->ytdTarget) }}</strong></div>
                <x-dash.target-gap :gap="$r->ytdGap" />
            @endif
        </div>
    </div>

    @if (count($carry['ledger']) > 1)
        <details class="ot-ledger">
            <summary>Saldo per bulan</summary>
            <table class="dw-rank">
                <thead><tr><th>Bln</th><th class="dw-rank-val">Target</th><th class="dw-rank-val">Omset</th><th class="dw-rank-val">Selisih</th><th class="dw-rank-val">Saldo</th></tr></thead>
                <tbody>
                    @foreach ($carry['ledger'] as $row)
                        <tr>
                            <td class="dw-rank-name">{{ $row['label'] }}@if ($row['running']) <small class="text-muted">(berjalan)</small>@endif</td>
                            <td class="dw-rank-val">{{ Fmt::rpShort($row['target']) }}</td>
                            <td class="dw-rank-val">{{ Fmt::rpShort($row['actual']) }}</td>
                            <td class="dw-rank-val {{ $tone($row['selisih']) }}">{{ $signed($row['selisih']) }}</td>
                            <td class="dw-rank-val {{ $tone($row['saldo']) }}"><strong>{{ $signed($row['saldo']) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="dw-note mt-1 mb-0">Minus = kekurangan, dibawa ke bulan berikutnya; plus = kelebihan, mengurangi target berikutnya. Mulai dari nol setiap Januari; bulan tanpa target tidak dihitung.</p>
        </details>
    @endif
</div>
