{{-- Event tab of Timeline & Program (rencana_tahunan/index.blade.php) --}}
    <div class="cp-top">
        <div>
            <h4>Event</h4>
            <p>Jadwal event, pasien yang datang, dan billing event.</p>
        </div>
        <div class="cp-top-actions">
            <button type="button" id="btn-add-event" class="btn btn-primary cp-new"><i class="fas fa-plus mr-1"></i> Event</button>
        </div>
    </div>

@include('marketing.rencana_tahunan.partials.tablist', ['id' => 'events-table'])

<div class="modal fade wf-modal pk-modal" id="eventModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="eventModalTitle">Tambah Event</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="event-form" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="event-id" name="id">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="kode_event">Kode event <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="kode_event" name="kode_event" required>
                        </div>
                        <div class="form-group col-md-8">
                            <label for="nama_event">Nama event <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_event" name="nama_event" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="deskripsi_event">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi_event" name="deskripsi_event" rows="3"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="tanggal_mulai">Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="tanggal_mulai" name="tanggal_mulai" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="tanggal_selesai">Selesai</label>
                            <input type="datetime-local" class="form-control" id="tanggal_selesai" name="tanggal_selesai">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="klinik_id">Klinik <span class="text-danger">*</span></label>
                            <select class="form-control" id="klinik_id" name="klinik_id" required>
                                <option value="">Pilih klinik</option>
                                @foreach($kliniks as $klinik)
                                    <option value="{{ $klinik->id }}">{{ $klinik->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="lokasi">Lokasi</label>
                            <input type="text" class="form-control" id="lokasi" name="lokasi">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="target_market">Target market</label>
                            <input type="text" class="form-control" id="target_market" name="target_market">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <select class="form-control" id="status" name="status" required>
                                <option value="aktif">Aktif</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                        <div class="form-group col-md-8">
                            <label for="promo_ids">Promo terkait</label>
                            <select class="form-control" id="promo_ids" name="promo_ids[]" multiple>
                            </select>
                            <small class="form-text text-muted">Billing event hanya bisa menjual item dari promo yang dipilih di sini.</small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="dokumen_proposal">Proposal</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input event-file-input" id="dokumen_proposal" name="dokumen_proposal" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <label class="custom-file-label" for="dokumen_proposal">Pilih file</label>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="dokumen_laporan">Laporan</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input event-file-input" id="dokumen_laporan" name="dokumen_laporan" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <label class="custom-file-label" for="dokumen_laporan">Pilih file</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
