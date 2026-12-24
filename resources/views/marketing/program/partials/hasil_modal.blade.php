@if($canManage)
{{-- Catat capaian / Catat biaya terpakai / Tulis evaluasi: one small window, filled by js_hasil --}}
<div class="modal fade wf-modal pk-modal" id="hsForm" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="hsTitle">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="hsTitle">Catat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="hsBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="hsSave">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endif
