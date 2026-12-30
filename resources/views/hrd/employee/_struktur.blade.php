{{-- Atasan langsung & bawahan: modal content loaded into #strukturModal on the karyawan list --}}
@php
    $inisial = fn($nama) => collect(preg_split('/\s+/', trim((string) $nama)))->filter()->take(2)
        ->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
    $kelompok = [
        ['judul' => 'Atasan langsung', 'daftar' => $atasan],
        ['judul' => 'Bawahan langsung', 'daftar' => $bawahan],
    ];
@endphp
<div class="modal-header bg-primary text-white">
    <h5 class="modal-title text-white"><i class="fas fa-sitemap mr-2"></i>Atasan &amp; Bawahan</h5>
    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
<div class="modal-body">
    <div class="font-weight-bold">{{ $employee->nama }}</div>
    <div class="text-muted small">{{ $employee->positions->pluck('name')->implode(', ') ?: '-' }}</div>

    @if($employee->positions->isEmpty())
        <div class="alert alert-warning small mt-3 mb-0">Karyawan ini belum punya posisi, jadi atasan dan bawahannya belum bisa ditentukan. Isi posisinya lewat tombol Edit.</div>
    @else
        @foreach($kelompok as $i => $grup)
            <h6 class="border-bottom pb-2 mt-4 mb-2">{{ $grup['judul'] }} @if($grup['daftar']->isNotEmpty())<span class="text-muted font-weight-normal">({{ $grup['daftar']->count() }})</span>@endif</h6>
            @foreach($grup['daftar'] as $orang)
                <div class="d-flex align-items-center py-2">
                    @if($orang->photo)
                        <img src="{{ asset('storage/' . $orang->photo) }}" alt="" class="emp-avatar" width="34" height="34" loading="lazy">
                    @else
                        <span class="emp-avatar emp-avatar-initials">{{ $inisial($orang->nama) }}</span>
                    @endif
                    <div>
                        <div>{{ $orang->nama }}</div>
                        <div class="text-muted small">{{ $orang->positions->pluck('name')->implode(', ') }}@if($divisi = $orang->positions->flatMap->divisions->pluck('name')->unique()->implode(', ')) · {{ $divisi }}@endif</div>
                    </div>
                </div>
            @endforeach

            @if($i === 0)
                @if(!$punyaPosisiAtasan)
                    <div class="text-muted small">Posisi ini tidak memiliki atasan langsung.</div>
                @elseif($posisiKosong->isNotEmpty())
                    <div class="text-muted small">Posisi atasan yang belum ada yang mengisi: {{ $posisiKosong->implode(', ') }}</div>
                @elseif($atasan->isEmpty())
                    <div class="text-muted small">Posisi atasannya dipegang oleh karyawan ini sendiri.</div>
                @endif
            @elseif($bawahan->isEmpty())
                <div class="text-muted small">Tidak ada bawahan langsung.</div>
            @endif
        @endforeach
    @endif
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
</div>
