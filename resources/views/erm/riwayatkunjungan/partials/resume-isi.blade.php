{{-- The cell under a heading of the resume medis: $baris = its lines ('-' when there are none). One table row per line,
     without lines in between, so a long cell can continue on the next page --}}
@foreach($baris ?: ['-'] as $teks)
  <tr>
    <td style="{{ $loop->first ? '' : 'border-top: none; padding-top: 0;' }}{{ $loop->last ? '' : ' border-bottom: none; padding-bottom: 2px;' }}">{!! nl2br(e($teks)) !!}</td>
  </tr>
@endforeach
