{{-- Identity rows of the Surat Istirahat, Mondok and Sehat ($identitas from App\Support\IdentitasPasien) --}}
<tr><td class="lbl">Nama</td><td class="sep">:</td><td>{{ $identitas['nama'] }}</td></tr>
<tr><td class="lbl">{{ $identitas['label_id'] }}</td><td class="sep">:</td><td>{{ $identitas['no_id'] }}</td></tr>
<tr><td class="lbl">Tgl Lahir / Umur</td><td class="sep">:</td><td>{{ $identitas['lahir_umur'] }}</td></tr>
<tr><td class="lbl">Jenis Kelamin</td><td class="sep">:</td><td>{{ $identitas['gender'] }}</td></tr>
@if($pekerjaan ?? true)
<tr><td class="lbl">Pekerjaan</td><td class="sep">:</td><td>{{ $identitas['pekerjaan'] }}</td></tr>
@endif
<tr><td class="lbl">Alamat</td><td class="sep">:</td><td>{{ $identitas['alamat'] }}</td></tr>
