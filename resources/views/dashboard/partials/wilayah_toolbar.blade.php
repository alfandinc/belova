{{-- Sebaran wilayah toolbar: level buttons + search (inside a [data-wilayah] box; script in dashboard/index) --}}
@php($wilayahClass = \App\Support\Dashboard\Wilayah::class)
<div class="dw-wilayah-tools">
    <div class="dw-seg" role="group" aria-label="Kelompokkan wilayah per">
        @foreach ($wilayahClass::LEVELS as $key => $label)
            <button type="button" data-wilayah-level="{{ $key }}" class="{{ $key === $wilayahClass::DEFAULT_LEVEL ? 'is-active' : '' }}"
                aria-pressed="{{ $key === $wilayahClass::DEFAULT_LEVEL ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="dw-search dw-wilayah-search">
        <i data-feather="search"></i>
        <input type="search" data-wilayah-search placeholder="Cari provinsi, kab/kota, kecamatan, atau desa…" aria-label="Cari wilayah">
    </div>
</div>
