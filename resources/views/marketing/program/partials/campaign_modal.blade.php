@if($canManage)
{{-- + Campaign on the program page and the Campaign tab ($pilihProgram = with a choice of program): only what a new campaign needs. Kontribusi, biaya umum and proposal are in the full form (Edit). --}}
<div class="modal fade wf-modal pk-modal" id="cqModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="cqTitle">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" id="cqForm" autocomplete="off" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="cqTitle">Tambah Campaign</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body pk-errform">
                <div class="pk-step-error" role="alert" hidden></div>
                @if($pilihProgram ?? false)
                <div class="form-group">
                    <label for="cqProgram">Program <span class="text-danger">*</span></label>
                    <select id="cqProgram" class="form-control"></select>
                </div>
                @endif
                <div class="form-group">
                    <label for="cqNama">Nama campaign <span class="text-danger">*</span></label>
                    <input type="text" id="cqNama" class="form-control" maxlength="150" placeholder="mis. Glow Ramadan">
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label for="cqMulai">Mulai <span class="text-danger">*</span></label>
                        <input type="text" id="cqMulai" class="form-control">
                    </div>
                    <div class="form-group col-6">
                        <label for="cqSelesai">Selesai <span class="text-danger">*</span></label>
                        <input type="text" id="cqSelesai" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label for="cqPic">PIC</label>
                    <select id="cqPic" class="form-control">
                        <option value="">— belum ditentukan —</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label for="cqDesk">Deskripsi singkat</label>
                    <textarea id="cqDesk" class="form-control" rows="2" maxlength="5000" placeholder="Ide / pesan utama campaign"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-link btn-sm px-0 mr-auto" id="cqFull" href="#">Buka form lengkap</a>
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif
