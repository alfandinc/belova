{{-- Tindakan Terlaris / Obat & Produk Terlaris (App\Support\Dashboard\Widgets\BestSellerWidget): tables per clinic --}}
@php
    $data = $widget->data;
    // The tables show only the top items: say so, and "Lihat selengkapnya" (modal fed by dashboard.omset-items) at the bottom
    $topNote = fn ($group) => count($group['items']) > 0 && $group['sold'] > $group['limit']
        ? 'Menampilkan ' . $group['limit'] . ' teratas dari ' . \App\Support\Dashboard\Fmt::num($group['sold']) . ' item terjual'
        : null;
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · per klinik · item terlaris saja, klik Jumlah / Omset untuk mengurutkan'">

    @if (!$data['hasItems'])
        <x-dash.empty icon="shopping-bag" title="Belum ada penjualan pada periode ini" />
    @else
        <div class="dw-clinics is-columns">
            @foreach ($data['clinics'] as $c)
                <x-dash.clinic :klinik="$c['klinik']">
                    @if (!$c['hasItems'])
                        <div class="dw-clinic-empty">Belum ada penjualan pada periode ini.</div>
                    @else
                        @foreach ($c['sections'] as $section)
                            {{-- A heading only when the widget has more than one section (Tindakan + Lab) --}}
                            @if (count($c['sections']) > 1 || $section['hasItems'])
                                @if (count($c['sections']) > 1)
                                    <div class="dw-section-label {{ $loop->first ? 'mt-0' : '' }}">{{ $section['label'] }}</div>
                                @endif
                            @endif
                            @foreach ($section['groups'] as $group)
                                @if (count($section['groups']) > 1)
                                    <div class="dw-sublabel">{{ $group['label'] }}</div>
                                @endif
                                @include('dashboard.partials.item_bars', [
                                    'items' => $group['items'],
                                    'limit' => $group['limit'],
                                    'empty' => $group['label'] ? 'Belum ada ' . strtolower($group['label']) . ' terjual.' : $section['empty'],
                                    'detailUrl' => $data['detailUrl'],
                                    'category' => $section['category'],
                                    'klinikId' => $c['klinik']->id,
                                ])
                                @if ($topNote($group))
                                    <p class="dw-top-note">{{ $topNote($group) }}</p>
                                @endif
                            @endforeach
                            @if ($section['hasItems'] && $data['itemsUrl'])
                                <button type="button" class="dw-more-bottom" data-dash-items="{{ $data['itemsUrl'] }}" data-category="{{ $section['category'] }}" data-klinik="{{ $c['klinik']->id }}">
                                    Lihat selengkapnya <i data-feather="arrow-right"></i>
                                </button>
                            @endif
                        @endforeach
                    @endif
                </x-dash.clinic>
            @endforeach
        </div>
        @if ($data['itemsUrl'])
            <button type="button" class="dw-more-bottom is-all" data-dash-items="{{ $data['itemsUrl'] }}" data-category="{{ $data['firstCategory'] }}">
                Lihat selengkapnya semua klinik <i data-feather="arrow-right"></i>
            </button>
        @endif
    @endif
</x-dash.card>
