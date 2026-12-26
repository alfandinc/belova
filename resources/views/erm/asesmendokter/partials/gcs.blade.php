{{-- GCS (E, V, M + total), the same in every spesialisasi form. New asesmen starts at 4/5/6; a saved one shows what was saved. --}}
@php
    $gcsPilihan = [
        'e' => ['E (Eye Opening)', '4', ['4' => 'Spontan', '3' => 'Perintah Suara', '2' => 'Nyeri', '1' => 'Tidak Ada Respon']],
        'v' => ['V (Verbal)', '5', ['5' => 'Orientasi Baik', '4' => 'Bingung', '3' => 'Kata Tidak Tepat', '2' => 'Kata Tidak Dimengerti', '1' => 'Tidak Ada Suara']],
        'm' => ['M (Motorik)', '6', ['6' => 'Perintah Tepat', '5' => 'Lokal Nyeri', '4' => 'Menarik', '3' => 'Fleksi Abnormal', '2' => 'Ekstensi Abnormal', '1' => 'Tidak Ada Gerakan']],
    ];
    $gcsNilai = [];
    foreach ($gcsPilihan as $gcsKey => [, $gcsDefault]) {
        $gcsNilai[$gcsKey] = (string) old($gcsKey, $asesmen ? $asesmen->$gcsKey : $gcsDefault);
    }
    // Asesmen saraf did not store V before 25/12/2026: work it out from the saved total
    if ($asesmen && $gcsNilai['v'] === '' && is_numeric($asesmen->hsl) && is_numeric($gcsNilai['e']) && is_numeric($gcsNilai['m'])) {
        $gcsV = (int) $asesmen->hsl - (int) $gcsNilai['e'] - (int) $gcsNilai['m'];
        $gcsNilai['v'] = $gcsV >= 1 && $gcsV <= 5 ? (string) $gcsV : '';
    }
    $gcsTotal = array_sum(array_map('intval', $gcsNilai));
@endphp
@foreach ($gcsPilihan as $gcsKey => [$gcsLabel, , $gcsOpsi])
    <div class="col-md-3">
        <div class="form-group">
            <label for="{{ $gcsKey }}">{{ $gcsLabel }}</label>
            <select class="form-control" id="{{ $gcsKey }}" name="{{ $gcsKey }}">
                <option value="">Pilih</option>
                @foreach ($gcsOpsi as $gcsAngka => $gcsTeks)
                    <option value="{{ $gcsAngka }}" {{ $gcsNilai[$gcsKey] === (string) $gcsAngka ? 'selected' : '' }}>{{ $gcsTeks }} ({{ $gcsAngka }})</option>
                @endforeach
            </select>
        </div>
    </div>
@endforeach
<div class="col-md-3">
    <div class="form-group">
        <label for="hsl">Total GCS</label>
        <input value="{{ $gcsTotal ?: '' }}" type="number" id="hsl" name="hsl" class="form-control" readonly>
    </div>
</div>
