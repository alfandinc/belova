@php($rilisUpdate = \App\Support\SystemUpdates::semua())
@php($rilisTerbaru = $rilisUpdate[0])
<!-- System Update Modal -->
{{-- Releases + auto-open version come from App\Support\SystemUpdates; add a new release there. --}}
<div class="modal fade" id="systemUpdateModal" tabindex="-1" role="dialog" aria-labelledby="systemUpdateModalLabel" aria-hidden="true"
     data-version="{{ $rilisTerbaru['versi'] }}" data-url="{{ url('/riwayat-update') }}">
  <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="systemUpdateModalLabel">Informasi Update</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-0">
        <div class="su-layout">
          <nav class="su-nav" aria-label="Riwayat Update">
            <div class="su-nav-title">Riwayat Update</div>
            @foreach ($rilisUpdate as $i => $rilis)
              <button type="button" class="su-nav-item {{ $i === 0 ? 'active' : '' }}" data-versi="{{ $rilis['versi'] }}">
                <span class="su-nav-judul">{{ $rilis['judul'] }}</span>
                <span class="su-nav-tgl">{{ $rilis['tanggal'] }}@if ($i === 0) <span class="su-badge">Terbaru</span>@endif</span>
              </button>
            @endforeach
          </nav>
          <div class="su-content">
            <h6 class="su-content-judul">{{ $rilisTerbaru['judul'] }}</h6>
            <div class="su-content-body" data-versi="{{ $rilisTerbaru['versi'] }}">
              @include(\App\Support\SystemUpdates::view($rilisTerbaru['versi']))
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<style>
  #systemUpdateModal .su-layout { display: flex; min-height: 60vh; }
  #systemUpdateModal .su-nav { flex: 0 0 240px; border-right: 1px solid rgba(128,128,128,.25); padding: 12px 0; }
  #systemUpdateModal .su-nav-title { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; opacity: .7; padding: 0 16px 8px; }
  #systemUpdateModal .su-nav-item { display: block; width: 100%; text-align: left; background: none; border: 0; border-left: 3px solid transparent; padding: 8px 16px 8px 13px; color: inherit; cursor: pointer; }
  #systemUpdateModal .su-nav-item:hover { background: rgba(128,128,128,.08); }
  #systemUpdateModal .su-nav-item.active { border-left-color: #1761fd; background: rgba(23,97,253,.08); }
  #systemUpdateModal .su-nav-item.active .su-nav-judul { font-weight: 700; }
  #systemUpdateModal .su-nav-judul { display: block; font-size: 13px; }
  #systemUpdateModal .su-nav-tgl { display: block; font-size: 12px; opacity: .7; }
  #systemUpdateModal .su-badge { display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 3px; background: #1761fd; color: #fff; font-size: 11px; opacity: 1; }
  #systemUpdateModal .su-content { flex: 1 1 auto; min-width: 0; padding: 16px 20px; }
  #systemUpdateModal .su-content-judul { font-weight: 700; margin-bottom: 12px; }
  #systemUpdateModal .su-content-body ul ul { margin-bottom: 8px; }
  @media (max-width: 767.98px) {
    #systemUpdateModal .su-layout { display: block; }
    #systemUpdateModal .su-nav { border-right: 0; border-bottom: 1px solid rgba(128,128,128,.25); display: flex; overflow-x: auto; padding: 8px; }
    #systemUpdateModal .su-nav-title { display: none; }
    #systemUpdateModal .su-nav-item { flex: 0 0 auto; width: auto; border-left: 0; border-bottom: 3px solid transparent; padding: 6px 10px; }
    #systemUpdateModal .su-nav-item.active { border-bottom-color: #1761fd; }
  }
</style>
