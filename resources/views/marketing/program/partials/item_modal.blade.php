@if($canManage)
{{-- + Event / + Promo / + Konten on the campaign page: pick one or make a new one, then its activity measures and budget --}}
<div class="modal fade wf-modal pk-modal" id="itForm" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="itTitle">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="itTitle">Tambah item</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body pk-errform">
                <div class="pk-step-error" role="alert" hidden></div>
                <div class="btn-group btn-group-sm mb-3" role="group" id="itMode" aria-label="Cara menambah">
                    <button type="button" class="btn btn-outline-secondary active" data-mode="pilih"><i class="fas fa-list mr-1"></i>Pilih yang sudah ada</button>
                    <button type="button" class="btn btn-outline-secondary" data-mode="baru"><i class="fas fa-plus mr-1"></i>Buat baru</button>
                </div>
                <div id="itPilih">
                    <input type="search" class="form-control form-control-sm mb-2" id="itSearch" placeholder="Cari nama (semua tanggal)…" aria-label="Cari">
                    <div class="pk-it-list" id="itList"></div>
                    <small class="wf-muted d-block mt-1" id="itTaken"></small>
                </div>
                <div id="itBaru" hidden></div>
                <div id="itFixed" hidden></div>

                <h6 class="pk-it-h">Ukuran kegiatan <small class="wf-muted font-weight-normal">opsional, hasilnya dihitung otomatis</small></h6>
                <table class="pk-edit-table"><tbody id="itTargets"></tbody></table>
                <button type="button" class="btn btn-sm btn-link px-0" id="itAddTarget"><i class="fas fa-plus mr-1"></i>Ukuran</button>

                <h6 class="pk-it-h">Biaya <small class="wf-muted font-weight-normal">opsional, masuk ke anggaran campaign</small></h6>
                <table class="pk-edit-table"><thead><tr><th>Kategori</th><th>Kebutuhan</th><th>Jumlah</th><th>Harga satuan</th><th></th></tr></thead><tbody id="itBiaya"></tbody>
                    <tfoot><tr><td colspan="3">Total</td><td class="num" id="itTotal">Rp 0</td><td></td></tr></tfoot></table>
                <button type="button" class="btn btn-sm btn-link px-0" id="itAddBiaya"><i class="fas fa-plus mr-1"></i>Biaya</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-outline-secondary" id="itSaveMore">Simpan &amp; tambah lagi</button>
                <button type="button" class="btn btn-primary" id="itSave">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endif
