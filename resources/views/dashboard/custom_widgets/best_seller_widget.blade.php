{{-- Tindakan Terlaris / Obat & Produk Terlaris (App\Support\Dashboard\Widgets\BestSellerWidget): tables per clinic --}}
@php
    $data = $widget->data;
    // "Lihat semua" of one category for one clinic (modal fed by dashboard.omset-items)
    $moreBtn = fn ($category, $klinikId) => $data['itemsUrl']
        ? '<button type="button" class="dw-more-btn" data-dash-items="' . e($data['itemsUrl']) . '" data-category="' . e($category) . '" data-klinik="' . e($klinikId) . '">Lihat semua</button>'
        : '';
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · per klinik · klik Jumlah / Omset untuk mengurutkan'">
    <x-slot:actions>
        @if ($data['itemsUrl'] && $data['hasItems'])
            <button type="button" class="dw-more-btn" data-dash-items="{{ $data['itemsUrl'] }}" data-category="{{ $data['firstCategory'] }}">
                Semua item <i data-feather="list"></i>
            </button>
        @endif
    </x-slot:actions>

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
                                <div class="dw-section-row {{ $loop->first ? 'mt-0' : '' }}">
                                    <div class="dw-section-label">{{ count($c['sections']) > 1 ? $section['label'] : '' }}</div>
                                    @if ($section['hasItems']) {!! $moreBtn($section['category'], $c['klinik']->id) !!} @endif
                                </div>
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
                            @endforeach
                        @endforeach
                    @endif
                </x-dash.clinic>
            @endforeach
        </div>
    @endif
</x-dash.card>
