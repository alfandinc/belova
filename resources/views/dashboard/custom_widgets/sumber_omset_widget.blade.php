@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
    // Three views of the same omset per clinic: by layanan (item category), metode bayar, spesialisasi
    $views = [
        'layanan' => ['label' => 'Per layanan', 'slices' => 'categories', 'chart' => 'chart', 'of' => 'per layanan'],
        'metode' => ['label' => 'Per metode bayar', 'slices' => 'metodeSlices', 'chart' => 'metodeChart', 'of' => 'per metode bayar'],
        'spesialisasi' => ['label' => 'Per spesialisasi', 'slices' => 'spesialisasiSlices', 'chart' => 'spesialisasiChart', 'of' => 'per spesialisasi'],
    ];
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · omset setiap klinik per layanan, metode bayar, dan spesialisasi'">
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
        <div data-dash-tabs>
            <nav class="dw-tabs" role="tablist">
                @foreach ($views as $key => $view)
                    <a href="#" class="{{ $loop->first ? 'active' : '' }}" data-dash-tab="{{ $key }}" role="tab">{{ $view['label'] }}</a>
                @endforeach
            </nav>

            @foreach ($views as $key => $view)
                <div data-dash-pane="{{ $key }}" @if (!$loop->first) hidden @endif>
                    <div class="dw-clinics is-columns">
                        @foreach ($data['clinics'] as $c)
                            <x-dash.clinic :klinik="$c['klinik']" :meta="'Omset ' . Fmt::rp($c['total']) . ' · ' . Fmt::num($c['visits']) . ' kunjungan · ' . Fmt::num($c['pasien']) . ' pasien · '
                                . Fmt::num($c['hari']) . ' hari pelayanan' . ($c['hari'] > 0 ? ' (rata-rata ' . Fmt::rp($c['total'] / $c['hari']) . '/hari)' : '')">
                                @if ($c['total'] <= 0)
                                    <div class="dw-clinic-empty">Belum ada omset pada periode ini.</div>
                                @else
                                    <x-dash.pie class="is-stacked" :chart="$c[$view['chart']]" :slices="$c[$view['slices']]" :label="'Omset ' . $c['klinik']->nama . ' ' . $view['of']" :decimals="2" />
                                    @if ($key === 'metode' && $c['metodeBayar'])
                                        <p class="dw-note mb-0">
                                            Umum <strong>{{ Fmt::pct($c['metodeBayar']['umum']['pct'], 2) }}</strong> ({{ Fmt::num($c['metodeBayar']['umum']['invoices']) }} invoice)
                                            · Asuransi <strong>{{ Fmt::pct($c['metodeBayar']['asuransi']['pct'], 2) }}</strong> ({{ Fmt::num($c['metodeBayar']['asuransi']['invoices']) }} invoice)
                                        </p>
                                    @endif
                                @endif
                            </x-dash.clinic>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <p class="dw-note">Per layanan: diskon/pajak tingkat invoice dibagi proporsional ke item, jadi total = omset klinik. Metode bayar dan spesialisasi mengikuti kunjungan (spesialisasi saat pendaftaran, atau spesialisasi utama dokter); kunjungan tanpa dokter, mis. beli produk, masuk "Tanpa dokter". Kunjungan = kunjungan dengan invoice terbayar pada periode ini; satu kunjungan bisa terhitung di beberapa layanan (mis. konsultasi + obat), jadi angka per layanan tidak dijumlahkan. Hari pelayanan = jumlah hari yang ada transaksinya (mengikuti jam tutup buku klinik). Item terlaris ada di widget Tindakan Terlaris, Obat &amp; Produk Terlaris, dan Lab Terlaris.</p>
    @endif
</x-dash.card>
