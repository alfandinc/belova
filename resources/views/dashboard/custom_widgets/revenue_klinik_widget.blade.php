@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
    $t = $data['total'];
    $shared = ['monthLabel' => $data['monthLabel'], 'ytdTargetLabel' => $data['ytdTargetLabel'], 'pace' => $data['pace']];
@endphp

<x-dash.card :widget="$widget" :subtitle="'Per ' . $data['refLabel'] . ' · garis tipis pada bar = posisi target seharusnya hari ini'">
    <div class="dw-clinics is-columns">
        @foreach ($data['rows'] as $row)
            <x-dash.clinic :klinik="$row->klinik" :meta="Fmt::pct($row->share) . ' omset bulan ini'">
                @include('dashboard.partials.omset_target_body', $shared + ['r' => $row])
            </x-dash.clinic>
        @endforeach
    </div>

    <div class="dw-section-label">Semua klinik</div>
    @include('dashboard.partials.omset_target_body', $shared + ['r' => $t, 'wide' => true])

    <p class="dw-note">MTD dibanding tanggal yang sama bulan lalu; YTD dibanding tanggal yang sama tahun lalu. Persen target bulan dihitung dari target yang di-set untuk bulan itu; "Target + saldo" menambahkan kekurangan (atau mengurangi kelebihan) bulan-bulan sebelumnya sejak Januari. Kunjungan = kunjungan dengan invoice yang sudah ditransaksikan (dasar yang sama dengan omset); /hari = rata-rata per hari pelayanan. Omset = invoice lunas/sebagian berdasarkan tanggal bayar.</p>
</x-dash.card>
