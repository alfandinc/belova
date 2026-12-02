@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · omset per kategori setiap klinik'">
    <x-slot:actions>
        @if ($data['itemsUrl'] && $data['total'] > 0)
            <button type="button" class="dw-more-btn" data-dash-items="{{ $data['itemsUrl'] }}" data-category="tindakan">
                Semua item <i data-feather="list"></i>
            </button>
        @endif
    </x-slot:actions>

    @if ($data['total'] <= 0)
        <x-dash.empty icon="pie-chart" title="Belum ada omset pada periode ini" />
    @else
        <div class="dw-clinics is-columns">
            @foreach ($data['clinics'] as $c)
                <x-dash.clinic :klinik="$c['klinik']" :meta="'Omset ' . Fmt::rp($c['total'])">
                    @if ($c['total'] <= 0)
                        <div class="dw-clinic-empty">Belum ada omset pada periode ini.</div>
                    @else
                        <x-dash.pie class="is-stacked" :chart="$c['chart']" :slices="$c['categories']" :label="'Omset ' . $c['klinik']->nama . ' per kategori'" />
                        @if ($c['metodeBayar'])
                            <p class="dw-note mb-0">
                                Metode bayar: Umum <strong>{{ Fmt::pct($c['metodeBayar']['umum']['pct']) }}</strong>
                                · Asuransi <strong>{{ Fmt::pct($c['metodeBayar']['asuransi']['pct']) }}</strong>
                                @if (!empty($c['metodeBayar']['insurers']))
                                    ({{ collect($c['metodeBayar']['insurers'])->map(fn ($i) => $i['label'] . ' ' . Fmt::pct($i['pct']))->implode(', ') }})
                                @endif
                            </p>
                        @endif
                    @endif
                </x-dash.clinic>
            @endforeach
        </div>
        <p class="dw-note">Diskon/pajak tingkat invoice dibagi proporsional ke item, jadi total kategori = omset klinik. Item terlaris ada di widget Tindakan Terlaris, Obat &amp; Produk Terlaris, dan Lab Terlaris.</p>
    @endif
</x-dash.card>
