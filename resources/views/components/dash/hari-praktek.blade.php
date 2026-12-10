{{--
    Hari praktek / libur of a period (App\Support\Dashboard\HariPraktek::summary): the counts as a clickable line,
    opening the libur days per month (Sunday and national holidays marked) and, when praktek is split by asesmen,
    the praktek days without asesmen (only beli obat / produk etc.).
    $hari: the summary; $title: prefix such as "Bulan ini"; $empty: text when there is no praktek day at all
    (e.g. a doctor without jadwal), shown instead of the counts.
--}}
@props(['hari' => null, 'title' => null, 'empty' => null])

@php
    $split = $hari && $hari['asesmen'] !== null;
    $sections = [];
    if ($hari) {
        $sections[] = ['title' => 'Hari libur', 'count' => $hari['libur'], 'months' => $hari['months'], 'class' => '',
            'none' => 'Tidak ada hari libur s/d ' . $hari['untilLabel'] . '.'];
        if ($split && $hari['tanpaAsesmen'] > 0) {
            $sections[] = ['title' => 'Praktek tanpa asesmen (hanya beli obat / produk dll.)', 'count' => $hari['tanpaAsesmen'],
                'months' => $hari['tanpaAsesmenMonths'], 'class' => ' is-tanpa', 'none' => ''];
        }
    }
@endphp

@if ($hari && $hari['days'] > 0)
    <details {{ $attributes->merge(['class' => 'dw-hari']) }}>
        <summary>
            <i data-feather="calendar"></i>
            <span>
                @if ($title)<span class="dw-hari-title">{{ $title }}:</span>@endif
                @if ($hari['praktek'] === 0 && $empty)
                    {{ $empty }}
                @else
                    <strong>{{ $hari['praktek'] }}</strong> hari praktek
                    @if ($split)
                        <span class="dw-hari-split">({{ $hari['asesmen'] }} dengan asesmen · <span class="{{ $hari['tanpaAsesmen'] > 0 ? 'is-tanpa' : '' }}">{{ $hari['tanpaAsesmen'] }} tanpa asesmen</span>)</span>
                    @endif
                    · <strong class="{{ $hari['libur'] > 0 ? 'is-libur' : '' }}">{{ $hari['libur'] }}</strong> hari libur
                @endif
            </span>
            <span class="dw-hari-more">lihat tanggal</span>
        </summary>
        <div class="dw-hari-body">
            @foreach ($sections as $s)
                <div class="dw-hari-section">{{ $s['title'] }} <span>· {{ $s['count'] }} hari</span></div>
                @if ($s['count'] === 0)
                    <p class="dw-note mb-0">{{ $s['none'] }}</p>
                @endif
                @foreach ($s['months'] as $month)
                    <div class="dw-hari-month">{{ $month['label'] }} <span>· {{ count($month['dates']) }} hari</span></div>
                    <div class="dw-hari-dates">
                        @foreach ($month['dates'] as $d)
                            <span class="dw-hari-date{{ $s['class'] }}{{ $d['weekend'] ? ' is-sunday' : '' }}{{ $d['holiday'] ? ' is-holiday' : '' }}"
                                @if ($d['note']) title="{{ $d['note'] }}" @endif>
                                {{ $d['label'] }}@if ($d['note'])<small>{{ $d['note'] }}</small>@endif
                            </span>
                        @endforeach
                    </div>
                @endforeach
            @endforeach
            <p class="dw-note mt-1 mb-0">
                Dari {{ $hari['days'] }} hari s/d {{ $hari['untilLabel'] }}. Merah = Minggu / libur nasional.
                @if ($split) Dengan asesmen = ada kunjungan yang asesmen perawat / CPPT-nya diisi.@endif
            </p>
        </div>
    </details>
@endif
