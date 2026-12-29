<!-- Modal Surat Diagnosis -->
<div class="modal fade" id="diagnosisModal" tabindex="-1" role="dialog" aria-labelledby="diagnosisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="diagnosisModalLabel">Surat Keterangan Diagnosis</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="diagnosisForm">
                    <input type="hidden" id="visitation_id" name="visitation_id">
                    
                    <!-- Identitas Pasien -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Identitas Pasien</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama</label>
                                        <p id="pasien_nama" class="form-control-static"></p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>No. RM</label>
                                        <p id="pasien_rm" class="form-control-static"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Lahir</label>
                                        <p id="pasien_lahir" class="form-control-static"></p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jenis Kelamin</label>
                                        <p id="pasien_gender" class="form-control-static"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Alamat</label>
                                <p id="pasien_alamat" class="form-control-static"></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Diagnosis -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Diagnosis</h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info py-2 small d-none" id="diagnosis_berubah">Diagnosis di asesmen sudah berubah sejak surat ini dibuat. Klik <b>Simpan</b> untuk memakai diagnosis di bawah ini.</div>
                            <div id="diagnosis_list">
                                <!-- Diagnoses will be populated here -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- Keterangan -->
                    <div class="form-group">
                        <label for="diagnosis_keterangan">Keterangan</label>
                        <textarea class="form-control" id="diagnosis_keterangan" name="keterangan" rows="4" maxlength="191"></textarea>
                        <small class="form-text text-muted">Maksimal 191 karakter. Wajib diisi kalau belum ada diagnosis di atas.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="diagnosis_keterangan_en">Keterangan bahasa Inggris</label>
                        <input type="text" class="form-control" id="diagnosis_keterangan_en" maxlength="191">
                        <small class="form-text text-muted">Hanya untuk Cetak (EN), tidak disimpan. Kosong = surat bahasa Inggris tanpa keterangan.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                @include('erm.partials.surat-kertas', ['class' => 'mr-auto'])
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="saveDiagnosis">Simpan</button>
                <button type="button" class="btn btn-success" id="printDiagnosis"><i class="fas fa-print mr-1"></i>Cetak</button>
                <button type="button" class="btn btn-outline-success" id="printDiagnosisEn"><i class="fas fa-print mr-1"></i>Cetak (EN)</button>
            </div>
        </div>
    </div>
</div>
