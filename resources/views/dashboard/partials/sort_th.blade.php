{{--
    Header button of a sortable detail table (table[data-sort-table], script in dashboard/index):
    $key = the rows' data-<key> ("order" = original order), $label, optional $active, optional $class (th class).
--}}
<th class="{{ $class ?? '' }}">
    <button type="button" data-sort-key="{{ $key }}" class="{{ !empty($active) ? 'is-sorted' : '' }}" aria-pressed="{{ !empty($active) ? 'true' : 'false' }}"
        aria-label="Urutkan menurut {{ strtolower($label) }}">{{ $label }} <span class="dw-rank-arrow" aria-hidden="true">{{ !empty($active) && $key !== 'order' ? '↓' : '' }}</span></button>
</th>
