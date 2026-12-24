@if($canManage)
{{-- Salin campaign: the same campaign at another date, as a new draft --}}
<div class="modal fade wf-modal pk-modal" id="csModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="csTitle">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" id="csForm" autocomplete="off" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="csTitle">Salin campaign</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body pk-errform">
                <div class="pk-step-error" role="alert" hidden></div>
                <div class="form-group">
                    <label for="csNama">Nama campaign baru</label>
                    <input type="text" id="csNama" class="form-control" maxlength="150">
                </div>
                <div class="form-group">
                    <label for="csProgram">Masuk ke program</label>
                    <select id="csProgram" class="form-control"></select>
                </div>
                <div class="form-group">
                    <label for="csMulai">Tanggal mulai</label>
                    <input type="text" id="csMulai" class="form-control">
                    <small class="wf-muted">Lamanya mengikuti campaign asal.</small>
                </div>
                <div class="form-group mb-2">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="csItem">
                        <label class="custom-control-label" for="csItem">Buat juga event dan promonya, dengan tanggal yang ikut bergeser</label>
                    </div>
                </div>
                <p class="wf-muted small mb-0">Rencana biaya ikut disalin. Konten, hasil, proposal, dan kode promo tidak.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Salin campaign</button>
            </div>
        </form>
    </div>
</div>
@endif
