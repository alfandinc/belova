{{-- Atasan langsung & bawahan per jabatan: modal content loaded into #strukturModal on the karyawan list --}}
@php
    $inisial = fn($nama) => collect(preg_split('/\s+/', trim((string) $nama)))->filter()->take(2)
        ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
@endphp
<div class="modal-header bg-primary text-white py-2">
    <h5 class="modal-title text-white"><i class="fas fa-sitemap mr-2"></i>{{ $employee->nama }}</h5>
    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
<div class="modal-body py-2">
    @if($jabatan->isEmpty())
        <div class="alert alert-warning small my-2">Karyawan ini belum punya posisi, jadi atasan dan bawahannya belum bisa ditentukan. Isi posisinya lewat tombol Edit.</div>
    @endif

    @foreach($jabatan as $item)
        <div data-posisi="{{ $item['posisi']->id }}" class="py-2 {{ $loop->first ? '' : 'border-top' }}">
            <div class="font-weight-bold mb-1">
                {{ $item['posisi']->name }}
                @if($item['utama'] && $jabatan->count() > 1)<span class="badge badge-primary ml-1">Utama</span>@endif
            </div>

            @foreach(['atasan' => 'Atasan', 'bawahan' => 'Bawahan'] as $jenis => $judul)
                <div class="struktur-baris">
                    <div class="struktur-label text-muted small">{{ $judul }}</div>
                    <div class="struktur-isi">
                        @foreach($item[$jenis] as $baris)
                            <div class="d-flex align-items-center py-1">
                                @if($baris['karyawan']->photo)
                                    <img src="{{ asset('storage/' . $baris['karyawan']->photo) }}" alt="" class="emp-avatar photo-zoom" loading="lazy" data-name="{{ $baris['karyawan']->nama }}" title="Lihat foto">
                                @else
                                    <span class="emp-avatar emp-avatar-initials">{{ $inisial($baris['karyawan']->nama) }}</span>
                                @endif
                                <div class="struktur-nama">
                                    <div>{{ $baris['karyawan']->nama }}</div>
                                    <div class="text-muted small">{{ $baris['posisi']->pluck('name')->implode(', ') }}</div>
                                </div>
                            </div>
                        @endforeach

                        @if($jenis === 'bawahan')
                            @if($item['bawahan']->isEmpty())
                                <div class="text-muted small struktur-ket">Tidak ada bawahan langsung</div>
                            @endif
                        @elseif(!$item['punyaPosisiAtasan'])
                            <div class="text-muted small struktur-ket">Posisi ini tidak memiliki atasan langsung</div>
                        @elseif($item['posisiKosong']->isNotEmpty())
                            <div class="text-muted small struktur-ket">Posisi atasan yang belum ada yang mengisi: {{ $item['posisiKosong']->implode(', ') }}</div>
                        @elseif($item['atasan']->isEmpty())
                            <div class="text-muted small struktur-ket">Posisi atasannya dipegang oleh karyawan ini sendiri</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
