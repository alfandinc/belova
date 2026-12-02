{{--
    Best sellers table (Item Terlaris): # · Nama · Jumlah · Omset. Clicking Jumlah or Omset re-sorts every
    table of the widget (script in dashboard/index, [data-rank-sort]); the table shows the first $limit rows
    of the current order. $items carry top-$limit by omset AND by quantity, ordered by omset.
    With $detailUrl (+ $category, $klinikId) a click on a row opens the item detail modal (dashboard.item-detail).
    $items [(object) name, total, qty], $empty text, optional $limit.
--}}
@php
    use App\Support\Dashboard\Fmt;
    $limit = $limit ?? 5;
@endphp

@if (empty($items))
    <p class="dw-rank-empty">{{ $empty }}</p>
@else
    <table class="dw-rank{{ !empty($detailUrl) ? ' is-clickable' : '' }}" data-rank-limit="{{ $limit }}"
        @if (!empty($detailUrl)) data-item-detail="{{ $detailUrl }}" data-category="{{ $category }}" data-klinik="{{ $klinikId }}" @endif>
        <thead>
            <tr>
                <th class="dw-rank-no">#</th>
                <th>Nama</th>
                <th class="dw-rank-qty"><button type="button" data-rank-sort="qty" aria-label="Urutkan menurut jumlah">Jumlah <span class="dw-rank-arrow" aria-hidden="true"></span></button></th>
                <th class="dw-rank-val"><button type="button" data-rank-sort="total" class="is-sorted" aria-label="Urutkan menurut omset">Omset <span class="dw-rank-arrow" aria-hidden="true">↓</span></button></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr data-qty="{{ $item->qty }}" data-total="{{ $item->total }}" data-item-name="{{ $item->name }}"
                    @if (!empty($detailUrl)) tabindex="0" title="Klik untuk detail penjualan {{ $item->name }}" @endif
                    @if ($loop->iteration > $limit) hidden @endif>
                    <td class="dw-rank-no">{{ $loop->iteration }}</td>
                    <td class="dw-rank-name" title="{{ $item->name }}">{{ $item->name }}</td>
                    <td class="dw-rank-qty">{{ Fmt::num($item->qty, floor($item->qty) == $item->qty ? 0 : 1) }}</td>
                    <td class="dw-rank-val">{{ Fmt::rpShort($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
