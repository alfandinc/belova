{{-- Content of #slimming_tindakan_list; also returned alone by SlimmingController::riwayatTindakan after add / cancel --}}
@forelse($riwayatTindakanOptions as $riwayatTindakan)
    @include('erm.slimming.partials.riwayat-item', ['quota' => $paketQuota[$riwayatTindakan->id] ?? null])
@empty
    <div class="slimming-empty-state">Belum ada riwayat tindakan slimming untuk pasien ini.</div>
@endforelse
