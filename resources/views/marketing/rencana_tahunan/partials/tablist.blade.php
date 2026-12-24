{{-- Filter bar + table of a tab (Program Kerja, Campaign, Event, Promo), drawn by RencanaTabs.table(). $id = id of the table, $perlu = with "Perlu tindakan" --}}
    <div class="card pl-filter-card">
        <div class="card-body pl-filterbar">
            <div class="btn-group btn-group-sm pl-year" role="group" aria-label="Tahun">
                <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="Tahun sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <span class="btn btn-outline-secondary disabled pl-year-text"></span>
                <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="Tahun berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <select class="form-control form-control-sm pl-select pl-unit" aria-label="Unit bisnis">
                <option value="">Semua unit</option>
                @foreach($brands as $b)
                    <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                @endforeach
            </select>
            <select class="form-control form-control-sm pl-select pl-status" aria-label="Status"></select>
            @if($perlu ?? false)
                <button type="button" class="btn btn-sm btn-outline-secondary pl-perlu" aria-pressed="false" hidden>Perlu tindakan <b></b></button>
            @endif
            <button type="button" class="btn btn-sm btn-link pl-reset d-none">Reset filter</button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table id="{{ $id }}" class="table table-bordered w-100 pk-list-table"></table>
        </div>
    </div>
