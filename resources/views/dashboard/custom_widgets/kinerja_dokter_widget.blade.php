@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · growth omset vs ' . $data['previousLabel'] . ' · klik dokter untuk detail'">
    <x-slot:actions>
        @if ($data['compareUrl'])
            <button type="button" class="dw-more-btn" data-dokter-compare="{{ $data['compareUrl'] }}" data-ids="{{ $data['compareIds'] }}">
                <i data-feather="users"></i> Head to head
            </button>
        @endif
    </x-slot:actions>

    @if ($data['total'] <= 0 && $data['visits'] === 0)
        <x-dash.empty icon="user-check" title="Belum ada kunjungan atau omset dokter pada periode ini" />
    @else
        <div class="dw-clinics is-columns">
            @foreach ($data['clinics'] as $c)
                <x-dash.clinic :klinik="$c['klinik']" :meta="Fmt::num($c['visits']) . ' kunjungan · ' . Fmt::rp($c['total'])">
                    {{-- Sort by Kunjungan / Omset: the [data-rank-sort] script in dashboard/index (all tables of the widget) --}}
                    <table class="dw-rank dw-dokter-table{{ $data['detailUrl'] ? ' is-clickable' : '' }}" data-rank-limit="999"
                        @if ($data['detailUrl']) data-dokter-detail="{{ $data['detailUrl'] }}" @endif>
                        <thead><tr>
                            <th>Dokter</th>
                            <th class="dw-rank-qty"><button type="button" data-rank-sort="visits" aria-label="Urutkan menurut kunjungan">Kunjungan <span class="dw-rank-arrow" aria-hidden="true"></span></button></th>
                            <th class="dw-rank-val"><button type="button" data-rank-sort="total" class="is-sorted" aria-label="Urutkan menurut omset">Omset <span class="dw-rank-arrow" aria-hidden="true">↓</span></button></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($c['rows'] as $row)
                                <tr data-visits="{{ $row->visits }}" data-total="{{ $row->total }}" data-dokter-id="{{ $row->id }}"
                                    @if ($data['detailUrl']) tabindex="0" title="Klik untuk detail {{ $row->nama }}" @endif>
                                    <td class="dw-rank-name">
                                        <span class="dw-dokter">
                                            @if ($row->photo)
                                                <img src="{{ $row->photo }}" alt="" class="dw-dokter-photo" loading="lazy">
                                            @else
                                                <span class="dw-dokter-photo is-initial" aria-hidden="true">{{ $row->initials }}</span>
                                            @endif
                                            <span class="dw-dokter-text">
                                                <span class="dw-dokter-name">{{ $row->nama }}</span>
                                                <small class="dw-rank-parent">{{ $row->spesialis ?: 'Dokter' }} · {{ Fmt::rpShort($row->average) }}/kunjungan</small>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="dw-rank-qty">
                                        {{ Fmt::num($row->visits) }}
                                        <small class="dw-rank-parent">{{ Fmt::num($row->patients) }} pasien</small>
                                    </td>
                                    <td class="dw-rank-val">
                                        {{ Fmt::rpShort($row->total) }}
                                        <small class="d-block">
                                            @if ($row->trend['dir'] === 'new')
                                                {{-- No omset in the previous period: short label for the narrow column --}}
                                                <span class="dw-trend dw-delta is-flat mt-0" title="Periode pembanding belum ada omset">baru</span>
                                            @else
                                                <x-dash.delta :trend="$row->trend" class="mt-0" />
                                            @endif
                                        </small>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-dash.clinic>
            @endforeach
        </div>
        <p class="dw-note">Kunjungan = kunjungan yang sudah diperiksa (menurut tanggal kunjungan). Omset = invoice lunas/sebagian dari kunjungan dokter itu (menurut tanggal bayar), dikurangi retur.</p>
    @endif
</x-dash.card>
