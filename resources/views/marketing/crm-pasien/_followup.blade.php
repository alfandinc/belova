{{-- Tab "Follow Up": follow up log with stats; its form is also opened from the Pasien tab and the page header --}}
@php
    // Kategori => badge color; which klinik offers each one is in FollowUp::KATEGORI
    $followUpKategori = array_map(fn ($k) => $k['color'], \App\Models\Marketing\FollowUp::KATEGORI);
    $kategoriHex = ['primary' => '#1e88e5', 'pink' => '#e83e8c', 'warning' => '#f5a623', 'purple' => '#6f42c1', 'info' => '#17a2b8', 'success' => '#28a745'];
@endphp
<div class="card">
    <div class="card-body">
        <div class="crm-toolbar mb-3">
            <div class="crm-field crm-field-wide">
                <label for="dateRange">Tanggal follow up</label>
                <input type="text" id="dateRange" class="form-control" autocomplete="off" readonly>
            </div>
            <div class="crm-field crm-field-wide">
                <label for="klinikFilter">Klinik</label>
                {{-- select2 shows each klinik with its logo and color --}}
                <select id="klinikFilter" class="form-control" style="width:100%">
                    <option value="">Semua klinik</option>
                    @foreach($kliniks as $klinik)
                        <option value="{{ $klinik->id }}" data-logo="{{ \App\Models\ERM\Klinik::logoUrl($klinik->logo) }}" data-color="{{ $klinik->color }}">{{ \App\Models\ERM\Klinik::shortName($klinik->nama) }}</option>
                    @endforeach
                    <option value="none">Belum ditentukan</option>
                </select>
            </div>
            <div class="crm-field crm-field-wide">
                <label for="kategoriFilter">Kategori</label>
                <select id="kategoriFilter" class="form-control" multiple="multiple" style="width:100%">
                    @foreach($followUpKategori as $kategori => $color)
                        <option value="{{ $kategori }}">{{ $kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="crm-field">
                <label for="statusResponFilter">Status respon</label>
                <select id="statusResponFilter" class="form-control">
                    <option value="">Semua</option>
                    <option value="Direspon">Direspon</option>
                    <option value="Tidak Direspon">Tidak Direspon</option>
                    <option value="Menunggu">Menunggu respon</option>
                </select>
            </div>
            <div class="crm-field">
                <label for="statusBookingFilter">Status booking</label>
                <select id="statusBookingFilter" class="form-control">
                    <option value="">Semua</option>
                    <option value="Sukses">Sukses</option>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Batal">Batal</option>
                </select>
            </div>
            <div class="crm-actions">
                <button type="button" class="btn btn-outline-secondary" id="followupResetFilter"><i class="fas fa-undo mr-1"></i>Reset</button>
            </div>
        </div>

        {{-- Stats of the chosen dates (and klinik); clicking a number or a row filters the table --}}
        <div class="crm-kpis mb-2">
            <div class="crm-kpi">
                <div class="crm-stat-label">Total follow up</div>
                <div><span class="crm-kpi-value text-primary" id="followUpCount">0</span> <span class="crm-stat-sub" id="followUpRangeLabel">hari ini</span></div>
            </div>
            <div class="crm-kpi" data-filter="status_respon" data-value="Direspon" role="button" tabindex="0">
                <div class="crm-stat-label">Direspon</div>
                <div><span class="crm-kpi-value text-success" id="followUpDirespon">0</span> <span class="crm-stat-sub" id="followUpDiresponPercent">0%</span></div>
            </div>
            <div class="crm-kpi" data-filter="status_respon" data-value="Tidak Direspon" role="button" tabindex="0">
                <div class="crm-stat-label">Tidak direspon</div>
                <div><span class="crm-kpi-value text-danger" id="followUpTidakDirespon">0</span> <span class="crm-stat-sub" id="followUpTidakDiresponPercent">0%</span></div>
            </div>
            <div class="crm-kpi" data-filter="status_respon" data-value="Menunggu" role="button" tabindex="0">
                <div class="crm-stat-label">Menunggu respon</div>
                <div><span class="crm-kpi-value text-warning" id="followUpMenungguRespon">0</span> <span class="crm-stat-sub" id="followUpMenungguResponPercent">0%</span></div>
            </div>
            <div class="crm-kpi" data-filter="status_booking" data-value="Sukses" role="button" tabindex="0">
                <div class="crm-stat-label">Booking sukses</div>
                <div><span class="crm-kpi-value text-success" id="bookingSukses">0</span> <span class="crm-stat-sub" id="bookingSuksesPercent" title="Booking sukses dibanding total follow up">0%</span> <span class="crm-stat-sub">· menunggu <b id="bookingMenunggu">0</b> · batal <b id="bookingBatal">0</b></span></div>
                <div class="crm-stat-sub" title="Total invoice kunjungan yang terjadi dari follow up (setelah retur)">omset <b class="text-success" id="bookingOmset">Rp 0</b></div>
                <div class="crm-stat-sub d-none" id="bookingJenisLainWrap" title="Pasien datang, tapi jenis kunjungannya bukan yang dituju kategori follow up">
                    sesuai kategori <b id="bookingSesuai">0</b> · jenis lain <b id="bookingJenisLain">0</b>
                </div>
            </div>
        </div>

        {{-- Breakdowns: one line per item, the bar is its share of the total --}}
        <div class="crm-breakdowns mb-3">
            <div class="crm-breakdown-card">
                <div class="crm-stat-label">Per klinik</div>
                <ul class="crm-breakdown" id="klinikStats"></ul>
            </div>
            <div class="crm-breakdown-card">
                <div class="crm-stat-label">Per kategori</div>
                <ul class="crm-breakdown" id="kategoriStats"></ul>
            </div>
            <div class="crm-breakdown-card">
                <div class="crm-stat-label d-flex">
                    <span class="mr-auto">Top sales</span>
                    <span class="crm-breakdown-num">FU</span>
                    <span class="crm-breakdown-num">Booking</span>
                </div>
                <ul class="crm-breakdown" id="topSalesList"></ul>
            </div>
        </div>

        <table class="table table-hover crm-table w-100" id="followupTable">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pasien</th>
                    <th>Klinik</th>
                    <th>Kategori</th>
                    <th>Sales</th>
                    <th>Respon</th>
                    <th>Booking</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

@push('crm-modals')
<div class="modal fade" id="followupModal" tabindex="-1" role="dialog" aria-labelledby="followupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form id="followupForm" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="followupModalLabel">Tambah Follow Up</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
          <input type="hidden" id="followup_id" name="followup_id">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="pasienSelect">Pasien <span class="text-danger">*</span></label>
                <select id="pasienSelect" name="pasien_id" class="form-control" style="width:100%"></select>
                <small class="form-text text-muted">Ketik minimal 2 huruf nama atau No RM.</small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="klinikSelect">Klinik <span class="text-danger">*</span></label>
                <select id="klinikSelect" name="klinik_id" class="form-control" style="width:100%">
                  <option value="">Pilih klinik</option>
                  @foreach($kliniks as $klinik)
                      <option value="{{ $klinik->id }}" data-logo="{{ \App\Models\ERM\Klinik::logoUrl($klinik->logo) }}" data-color="{{ $klinik->color }}">{{ $klinik->nama }}</option>
                  @endforeach
                </select>
                <small class="form-text text-muted" id="klinikHint">Otomatis dari kunjungan terakhir pasien.</small>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="d-block">Kategori <span class="text-danger">*</span> <small class="text-muted">(boleh lebih dari satu)</small></label>
                <div class="btn-group-toggle crm-chips" data-toggle="buttons" id="kategoriGroup">
                  @foreach(\App\Models\Marketing\FollowUp::KATEGORI as $kategori => $opt)
                      @php
                          // Kliniks offering it (KATEGORI list + Klinik Setting > Layanan); "0" = none, so never "all"
                          $offeredKliniks = collect($kliniks)->filter(fn ($k) => \App\Models\Marketing\FollowUp::kategoriOfferedFor($kategori, $k->id))->pluck('id');
                      @endphp
                      <label class="btn btn-sm crm-chip-toggle" style="--chip: {{ $kategoriHex[$opt['color']] ?? '#6c757d' }};"
                             data-kliniks="{{ $offeredKliniks->count() === count($kliniks) ? '' : ($offeredKliniks->implode(',') ?: '0') }}">
                          <input type="checkbox" name="kategori[]" value="{{ $kategori }}" autocomplete="off">{{ $kategori }}
                      </label>
                  @endforeach
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="salesSelect">Sales</label>
                <select id="salesSelect" name="sales_id" class="form-control" style="width:100%"></select>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="d-block">Status Respon <span class="text-danger">*</span></label>
                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons" id="statusResponGroup">
                  <label class="btn btn-outline-success"><input type="radio" name="status_respon" value="Direspon" autocomplete="off">Direspon</label>
                  <label class="btn btn-outline-danger"><input type="radio" name="status_respon" value="Tidak Direspon" autocomplete="off">Tidak Direspon</label>
                  <label class="btn btn-outline-warning"><input type="radio" name="status_respon" value="Menunggu" autocomplete="off">Menunggu</label>
                </div>
              </div>
              {{-- Edit only: booking turns Sukses by itself when the pasien's visit is registered; by hand only "Batal" --}}
              <div class="form-group d-none" id="bookingEditWrap">
                <label class="d-block mb-1">Booking: <span id="bookingCurrent"></span></label>
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input" id="bookingBatal" name="booking_batal" value="1">
                  <label class="custom-control-label" for="bookingBatal">Pasien menolak / booking batal</label>
                </div>
              </div>
              <div class="form-group mb-md-0">
                <label for="catatan">Catatan</label>
                <textarea class="form-control" name="catatan" id="catatan" rows="4" placeholder="Rencana tindak lanjut, hasil percakapan, dll."></textarea>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="bukti_respon">Bukti Respon (screenshot)</label>
                {{-- Paste (Ctrl+V anywhere in the form), drop, or click to pick; the image ends up in the file input --}}
                <input type="file" class="d-none" name="bukti_respon" id="bukti_respon" accept="image/*">
                <div class="crm-paste-zone" id="buktiZone" tabindex="0" role="button" aria-label="Tempel, seret, atau pilih gambar bukti">
                  <div id="buktiEmpty">
                    <i class="fas fa-paste mb-1" style="font-size:1.3rem;opacity:.6;"></i>
                    <div><b>Tempel gambar (Ctrl+V)</b></div>
                    <div class="small text-muted">atau seret ke sini / klik untuk pilih file</div>
                  </div>
                  <div id="buktiPreview" class="d-none"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                  <small class="text-muted" id="buktiInfo"></small>
                  <button type="button" class="btn btn-link btn-sm text-danger p-0 d-none" id="buktiClear"><i class="fas fa-times mr-1"></i>Hapus gambar</button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" id="followupSubmit">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endpush

@push('scripts')
<script>
if (!$('link[href*="select2.min.css"]').length) {
    $('head').append('<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />');
}

window.crmPasien.kategoriColors = @json($followUpKategori);
window.crmPasien.kategoriHex = @json(array_map(fn ($c) => $kategoriHex[$c] ?? '#6c757d', $followUpKategori));

// Klinik as its logo + name (`nama` already escaped); no logo = an initial in the klinik's color
window.crmPasien.klinikLabel = function (nama, color, logo) {
    var esc = window.crmPasien.esc;
    var text = $('<div>').html(nama || '').text();
    var icon = logo
        ? '<img src="' + esc(logo) + '" alt="" class="crm-klinik-logo" loading="lazy">'
        : '<span class="crm-klinik-logo is-initial" style="background:' + esc(color || '#94a3b8') + '">' + esc(text.charAt(0) || '?') + '</span>';
    return '<span class="crm-klinik" style="--klinik:' + esc(color || '#94a3b8') + '">' + icon + '<span class="crm-klinik-name">' + nama + '</span></span>';
};
window.crmPasien.klinikNone = '<span class="crm-klinik crm-muted"><span class="crm-klinik-logo is-initial is-empty">?</span><span class="crm-klinik-name">Belum ditentukan</span></span>';

// Follow up form: set up on page load because the Pasien tab and the page header open it too
$(function () {
    var crm = window.crmPasien;
    var defaultSales = @json($defaultSales);

    $('#pasienSelect').select2({
        placeholder: 'Cari pasien',
        dropdownParent: $('#followupModal'),
        ajax: {
            url: "{{ route('marketing.followup.pasien-search') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { search: params.term };
            },
            processResults: function (data) {
                return {
                    results: $.map(data, function (item) {
                        return { id: item.id, text: item.nama + ' (' + item.id + ')' };
                    })
                };
            }
        },
        minimumInputLength: 2
    });

    $('#salesSelect').select2({
        placeholder: 'Cari sales',
        allowClear: true,
        dropdownParent: $('#followupModal'),
        ajax: {
            url: '/api/hrd/employees',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                // EmployeeController.searchForSelect2 expects the query param 'q'
                return { q: params.term };
            },
            processResults: function (data) {
                return {
                    results: $.map(data, function (item) {
                        return { id: item.id, text: item.nama };
                    })
                };
            }
        },
        minimumInputLength: 2
    });

    // Replaces the select's options with one selected option (or none)
    function setSelectOption($select, id, text) {
        $select.empty();
        if (id && text) {
            $select.append(new Option(text, id, true, true));
        }
        $select.trigger('change');
    }

    // Checks the radios/checkboxes of a btn-group-toggle whose value is in `values` (a value or a list)
    function setToggle($group, values) {
        values = [].concat(values || []);
        $group.find('input').each(function () {
            var on = values.indexOf(this.value) !== -1;
            $(this).prop('checked', on).closest('label').toggleClass('active', on);
        });
    }

    function resetForm() {
        $('#followupForm')[0].reset();
        $('#followup_id').val('');
        clearBukti();
        setToggle($('#kategoriGroup'), null);
        savedKategori = [];
        $('#bookingEditWrap').addClass('d-none');
        klinikPicked = false;
        setKlinik('', 'Otomatis dari kunjungan terakhir pasien.');
    }

    var savedKategori = []; // kategori of the follow up being edited: kept even when no longer offered for its klinik

    // Kategori offered for the chosen klinik; one not offered is unticked and hidden (the server refuses it too)
    function syncKategoriForKlinik() {
        var klinikId = $('#klinikSelect').val();
        $('#kategoriGroup label').each(function () {
            var $input = $(this).find('input');
            var kliniks = String($(this).attr('data-kliniks') || ''); // attr, not data(): "0" (offered nowhere) must stay truthy
            var keep = !kliniks || !klinikId || kliniks.split(',').indexOf(klinikId) !== -1
                || savedKategori.indexOf($input.val()) !== -1;
            if (!keep && $input.prop('checked')) {
                $input.prop('checked', false);
                $(this).removeClass('active');
            }
            $(this).toggleClass('d-none', !keep);
        });
    }

    var klinikPicked = false; // the user chose the klinik: stop filling it from the pasien

    // Klinik options with their logo and color
    $('#klinikSelect').select2({
        placeholder: 'Pilih klinik',
        dropdownParent: $('#followupModal'),
        minimumResultsForSearch: Infinity,
        templateResult: klinikFormOption,
        templateSelection: klinikFormOption
    });
    function klinikFormOption(opt) {
        if (!opt.id) return opt.text;
        var $opt = $(opt.element);
        return $(crm.klinikLabel(crm.esc(opt.text), $opt.data('color'), $opt.data('logo')));
    }

    // Sets the klinik without counting as the user's pick ("change.select2" only redraws select2)
    function setKlinik(id, hint) {
        $('#klinikSelect').val(id ? String(id) : '').trigger('change.select2');
        $('#klinikHint').text(hint || '');
        syncKategoriForKlinik();
    }
    $('#klinikSelect').on('change', function () {
        klinikPicked = true;
        $('#klinikHint').text('');
        syncKategoriForKlinik();
    });

    // New follow up: default klinik = the pasien's last visit
    $('#pasienSelect').on('change', function () {
        var pasienId = $(this).val();
        if (!pasienId || $('#followup_id').val() || klinikPicked) return;
        $.get("{{ route('marketing.followup.pasien-search') }}", { id: pasienId }, function (res) {
            if ($('#pasienSelect').val() !== pasienId || klinikPicked) return;
            setKlinik(res.last_klinik_id, res.last_klinik_id ? 'Dari kunjungan terakhir pasien.' : 'Pasien belum pernah berkunjung, pilih klinik.');
        });
    });

    // ---- Bukti respon: paste / drop / pick ----
    var buktiInput = document.getElementById('bukti_respon');
    var buktiObjectUrl = null;

    // Shows an image (File or URL) in the zone; `info` is the caption
    function showBukti(src, info) {
        if (buktiObjectUrl) { URL.revokeObjectURL(buktiObjectUrl); buktiObjectUrl = null; }
        if (src instanceof File) src = buktiObjectUrl = URL.createObjectURL(src);
        $('#buktiPreview').html($('<img alt="Bukti respon">').attr('src', src)).removeClass('d-none');
        $('#buktiEmpty').addClass('d-none');
        $('#buktiInfo').text(info || '');
    }

    function clearBukti() {
        if (buktiObjectUrl) { URL.revokeObjectURL(buktiObjectUrl); buktiObjectUrl = null; }
        buktiInput.value = '';
        $('#buktiPreview').empty().addClass('d-none');
        $('#buktiEmpty').removeClass('d-none');
        $('#buktiInfo').text('');
        $('#buktiClear').addClass('d-none');
    }

    // Puts the image into the file input so it is sent with the form
    function setBuktiFile(file) {
        if (!file || !/^image\//.test(file.type)) {
            Swal.fire('Bukan gambar', 'Bukti respon harus berupa gambar (JPG / PNG / GIF).', 'warning');
            return;
        }
        // Pasted screenshots come without a real name
        if (!file.name || file.name === 'image.png') {
            var ext = (file.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
            file = new File([file], 'bukti-' + moment().format('YYYYMMDD-HHmmss') + '.' + ext, { type: file.type });
        }
        var transfer = new DataTransfer();
        transfer.items.add(file);
        buktiInput.files = transfer.files;
        showBukti(file, file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)');
        $('#buktiClear').removeClass('d-none');
    }

    function imageFrom(items) {
        for (var i = 0; i < (items || []).length; i++) {
            var item = items[i];
            var file = item.getAsFile ? (item.kind === 'file' ? item.getAsFile() : null) : item;
            if (file && /^image\//.test(file.type)) return file;
        }
        return null;
    }

    // Ctrl+V anywhere in the open form (text pastes into textareas still work normally)
    $(document).on('paste', function (e) {
        if (!$('#followupModal').hasClass('show')) return;
        var data = e.originalEvent.clipboardData;
        var file = data && imageFrom(data.items);
        if (!file) return;
        e.preventDefault();
        setBuktiFile(file);
    });

    $('#buktiZone')
        .on('click', function () { buktiInput.click(); })
        .on('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); buktiInput.click(); } })
        .on('dragover dragenter', function (e) { e.preventDefault(); $(this).addClass('is-over'); })
        .on('dragleave dragend drop', function () { $(this).removeClass('is-over'); })
        .on('drop', function (e) {
            e.preventDefault();
            var file = imageFrom(e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files);
            if (file) setBuktiFile(file);
        });
    $(buktiInput).on('change', function () {
        if (this.files && this.files[0]) setBuktiFile(this.files[0]);
    });
    $('#buktiClear').on('click', clearBukti);

    // New follow up, optionally for a given pasien ({id, nama}); from Perlu Follow Up also {klinik_id, kategori, catatan}
    crm.openFollowUp = function (pasien) {
        resetForm();
        setSelectOption($('#pasienSelect'), pasien && pasien.id, pasien && (pasien.nama + ' (' + pasien.id + ')'));
        if (pasien && pasien.klinik_id) {
            setKlinik(pasien.klinik_id, 'Dari saran Perlu Follow Up.');
            klinikPicked = true; // the pasien lookup must not replace it
        }
        if (pasien && pasien.kategori) setToggle($('#kategoriGroup'), pasien.kategori);
        if (pasien && pasien.catatan) $('#catatan').val(pasien.catatan);
        setSelectOption($('#salesSelect'), defaultSales && defaultSales.id, defaultSales && defaultSales.nama);
        setToggle($('#statusResponGroup'), 'Menunggu'); // just contacted, reply not in yet
        $('#followupModalLabel').text(pasien ? 'Follow Up: ' + pasien.nama : 'Tambah Follow Up');
        $('#followupModal').modal('show');
    };

    crm.editFollowUp = function (id) {
        $.get('/marketing/followup/' + id, function (data) {
            resetForm();
            $('#followup_id').val(data.id);
            setSelectOption($('#pasienSelect'), data.pasien_id, data.pasien ? data.pasien.nama + ' (' + data.pasien_id + ')' : data.pasien_id);
            setSelectOption($('#salesSelect'), data.sales_id, data.sales && data.sales.nama);
            var kategori = data.kategori;
            if (kategori && !Array.isArray(kategori)) {
                try { kategori = JSON.parse(kategori); } catch (e) { kategori = [kategori]; }
            }
            setToggle($('#kategoriGroup'), kategori);
            savedKategori = [].concat(kategori || []);
            setKlinik(data.klinik_id, data.klinik_id ? '' : 'Follow up lama: klinik belum ditentukan, pilih klinik.');
            setToggle($('#statusResponGroup'), data.status_respon);
            // Booking: shown read-only, Batal is the only manual change (Sukses comes from the visit)
            var booking = data.status_booking || 'Menunggu';
            $('#bookingCurrent').html('<span class="badge badge-' + ({ 'Sukses': 'success', 'Batal': 'danger' }[booking] || 'warning') + '">' + crm.esc(booking) + '</span>');
            $('#bookingBatal').prop('checked', booking === 'Batal');
            $('#bookingEditWrap').toggleClass('d-none', booking === 'Sukses');
            // Old follow ups had a separate Rencana; it is merged into Catatan when saved
            $('#catatan').val([data.rencana_tindak_lanjut, data.catatan].filter(Boolean).join('\n'));
            if (data.bukti_respon) {
                showBukti(data.bukti_respon, 'Bukti tersimpan. Tempel / pilih gambar lain untuk mengganti.');
            }
            $('#followupModalLabel').text('Edit Follow Up' + (data.pasien ? ': ' + data.pasien.nama : ''));
            $('#followupModal').modal('show');
        }).fail(function () {
            Swal.fire('Error', 'Gagal memuat data follow up', 'error');
        });
    };

    $('#followupForm').on('submit', function (e) {
        e.preventDefault();
        // The same checks the server makes, without a round trip
        var missing = [];
        if (!$('#pasienSelect').val()) missing.push('Pasien');
        if (!$('#klinikSelect').val()) missing.push('Klinik');
        if (!$('#kategoriGroup input:checked').length) missing.push('Kategori');
        if (!$('input[name=status_respon]:checked').length) missing.push('Status Respon');
        if (missing.length) {
            Swal.fire('Belum lengkap', 'Isi dulu: ' + missing.join(', '), 'warning');
            return;
        }

        var id = $('#followup_id').val();
        var formData = new FormData(this);
        if (id) formData.append('_method', 'PUT');
        var $submit = $('#followupSubmit').prop('disabled', true).text('Menyimpan...');
        $.ajax({
            url: id ? '/marketing/followup/' + id : '/marketing/followup',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#followupModal').modal('hide');
                crm.reload('followup');
                crm.reload('pasien'); // FU 7 hari column
                crm.reload('saran'); // a followed-up pasien leaves Perlu Follow Up
                Swal.fire({ icon: 'success', title: res.message, timer: 1500, showConfirmButton: false });
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).join('<br>');
                }
                Swal.fire('Error', msg, 'error');
            },
            complete: function () {
                $submit.prop('disabled', false).text('Simpan');
            }
        });
    });
});

window.crmPasien.inits.followup = function () {
    var crm = window.crmPasien;
    var range = { start: moment(), end: moment() };

    function dateParams() {
        return { start_date: range.start.format('YYYY-MM-DD'), end_date: range.end.format('YYYY-MM-DD'), klinik_id: $('#klinikFilter').val() };
    }

    // One line of the Per klinik / Per kategori / Top sales cards: label, a bar of `percent` in `color` (none when null), number(s)
    function breakdownRow(label, nums, percent, color, attrs, cls) {
        var bar = percent === null ? '' : '<span class="crm-breakdown-bar"><span style="width:' + Math.min(100, percent || 0) + '%;background:' + crm.esc(color || '#94a3b8') + ';"></span></span>';
        return '<li class="crm-breakdown-row ' + (cls || '') + '" ' + (attrs || '') + '>'
            + '<span class="crm-breakdown-name">' + label + '</span>' + bar + nums + '</li>';
    }

    function rangeLabel() {
        var start = range.start.format('DD/MM/YYYY'), end = range.end.format('DD/MM/YYYY');
        if (start === end) return start === moment().format('DD/MM/YYYY') ? 'hari ini' : start;
        return start + ' - ' + end;
    }

    // Stats follow the date range only, so a stat stays readable while it filters the table
    // Top cards follow tanggal + klinik; Per klinik / Per kategori also follow kategori + status so they match the table.
    // Paging, sorting and search redraw the last result without a request
    var statsKey = null, statsRes = null, statsXhr = null;
    function updateStats(force) {
        var params = $.extend(dateParams(), {
            kategori: $('#kategoriFilter').val() || [],
            status_respon: $('#statusResponFilter').val(),
            status_booking: $('#statusBookingFilter').val()
        });
        var key = JSON.stringify(params);
        if (!force && key === statsKey) {
            if (statsRes) renderStats(statsRes);
            return;
        }
        statsKey = key;
        if (statsXhr) statsXhr.abort();
        statsXhr = $.get("{{ route('marketing.followup.count-today') }}", params, function (res) {
            statsRes = res;
            renderStats(res);
        }).fail(function (xhr) {
            if (xhr.statusText !== 'abort') statsKey = null;
        });
    }
    // A saved / edited / deleted follow up changes the stats too
    crm.followUpStatsStale = function () { statsKey = null; };

    function renderStats(res) {
        $('#followUpCount').text(res.count);
        $('#followUpRangeLabel').text(rangeLabel());
        $('#followUpDirespon').text(res.direspon);
        $('#followUpTidakDirespon').text(res.tidak_direspon);
        $('#followUpDiresponPercent').text(res.percent_direspon + '%');
        $('#followUpTidakDiresponPercent').text(res.percent_tidak_direspon + '%');
        $('#followUpMenungguRespon').text(res.menunggu_respon ?? 0);
        $('#followUpMenungguResponPercent').text((res.percent_menunggu_respon ?? 0) + '%');
        $('#bookingSukses').text(res.sukses ?? 0);
        $('#bookingSuksesPercent').text((res.count ? Math.round((res.sukses || 0) / res.count * 1000) / 10 : 0) + '%');
        $('#bookingMenunggu').text(res.menunggu ?? 0);
        $('#bookingBatal').text(res.batal ?? 0);
        var jenisLain = res.sukses_jenis_lain || 0;
        $('#bookingJenisLain').text(jenisLain);
        $('#bookingSesuai').text((res.sukses || 0) - jenisLain);
        $('#bookingJenisLainWrap').toggleClass('d-none', !jenisLain);
        $('#bookingOmset').text(crm.rupiah(res.omset));

        var kategoriTotal = res.kategori_total ?? res.count;
        var share = function (n) { return kategoriTotal ? n / kategoriTotal * 100 : 0; };
        var num = function (n) { return '<span class="crm-breakdown-num"><b>' + (n || 0) + '</b></span>'; };

        // Per klinik ignores the klinik filter; the filtered one is highlighted, the others dimmed
        var selectedKlinik = $('#klinikFilter').val();
        var klinikTotal = (res.per_klinik || []).reduce(function (sum, k) { return sum + k.jumlah; }, 0);
        $('#klinikStats').html((res.per_klinik || []).map(function (k) {
            var state = !selectedKlinik ? '' : (String(k.id) === selectedKlinik ? ' is-active' : ' is-dim');
            var label = k.id === 'none' ? crm.klinikNone : crm.klinikLabel(crm.esc(k.nama), k.color, k.logo);
            return breakdownRow(label, num(k.jumlah),
                klinikTotal ? k.jumlah / klinikTotal * 100 : 0, k.color,
                'data-klinik="' + crm.esc(k.id) + '" role="button" tabindex="0" title="Filter ' + crm.esc(k.nama) + '"', 'is-link' + state);
        }).join(''));

        var selectedKategori = $('#kategoriFilter').val() || [];
        $('#kategoriStats').html($.map(res.per_kategori || {}, function (count, kategori) {
            var state = !selectedKategori.length ? '' : (selectedKategori.indexOf(kategori) !== -1 ? ' is-active' : ' is-dim');
            var dot = '<span class="crm-dot" style="background:' + crm.kategoriHex[kategori] + '"></span>';
            return breakdownRow(dot + crm.esc(kategori), num(count), share(count), crm.kategoriHex[kategori],
                'data-kategori="' + crm.esc(kategori) + '" role="button" tabindex="0"', 'is-link' + state);
        }).join(''));

        // Follow ups sent and bookings won; the bar is the conversion
        var sales = (res.top_sales || []).map(function (sale, i) {
            var nums = '<span class="crm-breakdown-num"><b>' + sale.jumlah + '</b></span>'
                + '<span class="crm-breakdown-num ' + (sale.booking ? 'text-success' : 'crm-muted') + '"><b>' + sale.booking + '</b> <small>' + sale.persen + '%</small></span>'
                + (sale.omset ? '<span class="crm-breakdown-num text-success" title="Omset dari follow up"><small>' + crm.rupiah(sale.omset) + '</small></span>' : '');
            return breakdownRow('<span class="crm-rank">' + (i + 1) + '</span><span title="' + crm.esc(sale.nama) + '">' + crm.esc(sale.nama) + '</span>', nums, null);
        });
        $('#topSalesList').html(sales.join('') || '<li class="crm-muted small">Belum ada</li>');
    }

    crm.dateRangePicker($('#dateRange'), range.start, range.end, function (start, end) {
        range = { start: start, end: end };
        table.ajax.reload();
    });

    var responColors = { 'Direspon': 'success', 'Tidak Direspon': 'danger', 'Menunggu': 'warning' };

    function badge(value, colors) {
        if (!value) return '<span class="text-muted">-</span>';
        return '<span class="badge badge-' + (colors[value] || 'secondary') + '">' + value + '</span>';
    }

    var table = $('#followupTable').DataTable({
        processing: true,
        serverSide: true,
        order: [], // server default: newest first
        language: { search: 'Search:', searchPlaceholder: 'Pasien / sales / catatan', processing: 'Memuat...', emptyTable: 'Belum ada follow up di tanggal ini', zeroRecords: 'Follow up tidak ditemukan' },
        ajax: {
            url: "{{ route('marketing.followup.index') }}",
            data: function (d) {
                $.extend(d, dateParams());
                var kategori = $('#kategoriFilter').val();
                if (kategori && kategori.length) d.kategori = kategori;
                d.status_respon = $('#statusResponFilter').val();
                d.status_booking = $('#statusBookingFilter').val();
            }
        },
        // Server fields are HTML-escaped
        columns: [
            { data: 'tanggal', name: 'marketing_follow_ups.created_at', searchable: false, className: 'text-nowrap' },
            { data: 'pasien_nama', name: 'pasien_nama', render: function (data, type, row) {
                if (type !== 'display') return data;
                return '<div class="crm-person-name">' + (data || '-') + '</div><div class="crm-muted-id">' + row.pasien_id + '</div>';
            } },
            { data: 'klinik_nama', name: 'erm_klinik.nama', orderable: false, searchable: false, render: function (data, type, row) {
                if (type !== 'display') return data;
                return data ? crm.klinikLabel(data, row.klinik_color, $('<div>').html(row.klinik_logo || '').text())
                    : crm.klinikNone;
            } },
            { data: 'kategori', name: 'marketing_follow_ups.kategori', orderable: false, searchable: false, render: function (data) {
                var items = Array.isArray(data) ? data : (data ? [data] : []);
                return items.map(function (item) {
                    return '<span class="badge badge-' + (crm.kategoriColors[$('<div>').html(item).text()] || 'secondary') + ' mr-1">' + item + '</span>';
                }).join('') || '<span class="text-muted">-</span>';
            } },
            { data: 'sales_nama', name: 'sales_nama', defaultContent: '-' },
            { data: 'status_respon', name: 'marketing_follow_ups.status_respon', render: function (data, type) {
                if (type !== 'display') return data;
                // The badge is a button: one click to change the reply status
                return '<button type="button" class="btn btn-link p-0 responBtn" title="Ubah status respon">'
                    + badge(data || 'Menunggu', responColors) + ' <i class="fas fa-pen small text-muted"></i></button>';
            } },
            { data: 'status_booking', name: 'marketing_follow_ups.status_booking', render: function (data) {
                return badge(data, { 'Sukses': 'success', 'Menunggu': 'warning', 'Batal': 'danger' });
            } },
            // Catatan; old follow ups may still have a separate Rencana, shown above it
            { data: 'catatan', name: 'marketing_follow_ups.catatan', orderable: false, className: 'crm-wrap', render: function (data, type, row) {
                if (type !== 'display') return data;
                var text = [row.rencana_tindak_lanjut, data].filter(Boolean).join('<br>');
                return text ? '<div class="small">' + text.replace(/\n/g, '<br>') + '</div>' : '<span class="text-muted">-</span>';
            } },
            { data: null, orderable: false, searchable: false, className: 'crm-actions-cell', render: function (data, type, row) {
                // Booked visit: show its date; booked another way (auto Sukses): say so; otherwise offer to register one
                var visit = row.visit_date
                    ? '<span class="badge badge-success mr-1" title="Kunjungan terdaftar dari follow up ini"><i class="fas fa-calendar-check mr-1"></i>Terdaftar ' + row.visit_date + '</span><br class="d-xl-none">'
                    : row.status_booking === 'Sukses'
                        ? '<span class="badge badge-success mr-1" title="Pasien sudah mendaftar kunjungan"><i class="fas fa-calendar-check mr-1"></i>Sudah booking</span><br class="d-xl-none">'
                        : (row.status_booking === 'Batal' ? '' : '<button type="button" class="btn btn-sm btn-success registerVisitBtn"><i class="fas fa-calendar-plus mr-1"></i>Daftarkan</button> ');
                if (row.booked_omset) {
                    visit += '<span class="badge badge-light border border-success text-success mr-1" title="Total invoice kunjungan dari follow up ini">'
                        + crm.rupiah(row.booked_omset) + '</span><br class="d-xl-none">';
                }
                // Still Sukses, but the visit's jenis is not the one the kategori aim at
                if (row.jenis_lain) {
                    visit += '<span class="badge badge-light border border-warning text-dark mr-1" title="Pasien datang, tapi jenis kunjungannya bukan yang dituju kategori follow up">'
                        + '<i class="fas fa-exchange-alt text-warning mr-1"></i>Jenis lain: ' + crm.esc(row.jenis_lain) + '</span><br class="d-xl-none">';
                }
                return visit
                    + '<button type="button" class="btn btn-sm btn-outline-primary editBtn" data-id="' + row.id + '"><i class="fas fa-pen mr-1"></i>Edit</button> '
                    + '<button type="button" class="btn btn-sm btn-outline-danger deleteBtn" data-id="' + row.id + '"><i class="fas fa-trash mr-1"></i>Hapus</button>';
            } },
            // Searchable only: lets the search box match old Rencana text too
            { data: 'rencana_tindak_lanjut', name: 'marketing_follow_ups.rencana_tindak_lanjut', visible: false, orderable: false }
        ],
        drawCallback: function () {
            updateStats();
            syncStatHighlight();
        }
    });

    // Clicking a stat toggles that filter
    function syncStatHighlight() {
        $('#tab-followup .crm-kpi[data-filter]').each(function () {
            var $stat = $(this);
            var $select = $stat.data('filter') === 'status_respon' ? $('#statusResponFilter') : $('#statusBookingFilter');
            $stat.toggleClass('is-active', $select.val() === $stat.data('value'));
        });
    }
    function toggleStat(stat) {
        var $stat = $(stat);
        var $select = $stat.data('filter') === 'status_respon' ? $('#statusResponFilter') : $('#statusBookingFilter');
        $select.val($select.val() === $stat.data('value') ? '' : $stat.data('value')).trigger('change');
    }
    $('#tab-followup')
        .on('click', '.crm-kpi[data-filter]', function () { toggleStat(this); })
        .on('keydown', '.crm-kpi[data-filter]', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleStat(this); }
        });

    $('#kategoriFilter').select2({ placeholder: 'Semua kategori', allowClear: true, width: '100%' });
    // Klinik options with their logo and color
    $('#klinikFilter').select2({
        width: '100%',
        minimumResultsForSearch: Infinity,
        templateResult: klinikOption,
        templateSelection: klinikOption
    });
    function klinikOption(opt) {
        if (!opt.id) return opt.text; // "Semua klinik"
        var $opt = $(opt.element);
        if (opt.id === 'none') return $(crm.klinikNone);
        return $(crm.klinikLabel(crm.esc(opt.text), $opt.data('color'), $opt.data('logo')));
    }
    $('#klinikFilter, #kategoriFilter, #statusResponFilter, #statusBookingFilter').on('change', function () {
        table.ajax.reload();
    });

    // Per klinik / Per kategori rows toggle that filter
    function toggleBreakdown(row) {
        var $row = $(row);
        if ($row.data('klinik') !== undefined) {
            var id = String($row.data('klinik'));
            $('#klinikFilter').val($('#klinikFilter').val() === id ? '' : id).trigger('change');
        } else if ($row.data('kategori') !== undefined) {
            var kategori = String($row.data('kategori'));
            var current = $('#kategoriFilter').val() || [];
            $('#kategoriFilter').val(current.length === 1 && current[0] === kategori ? [] : [kategori]).trigger('change');
        }
    }
    $('#klinikStats, #kategoriStats')
        .on('click', '.crm-breakdown-row.is-link', function () { toggleBreakdown(this); })
        .on('keydown', '.crm-breakdown-row.is-link', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleBreakdown(this); }
        });

    $('#followupResetFilter').on('click', function () {
        range = { start: moment(), end: moment() };
        $('#dateRange').data('daterangepicker').setStartDate(range.start);
        $('#dateRange').data('daterangepicker').setEndDate(range.end);
        $('#kategoriFilter').val(null).trigger('change.select2');
        $('#klinikFilter').val('').trigger('change.select2');
        $('#statusResponFilter, #statusBookingFilter').val('');
        table.search('').ajax.reload();
    });

    $('#followupTable').on('click', '.registerVisitBtn', function () {
        var row = table.row($(this).closest('tr')).data();
        if (!row) return;
        var nama = $('<div>').html(row.pasien_nama || '').text();
        crm.registerVisit({
            id: row.id,
            pasien_id: $('<div>').html(row.pasien_id).text(),
            pasien_nama: nama,
            klinik_id: row.klinik_id,
            mode: row.daftar_mode,
            label: $('<div>').html(row.tanggal + (row.sales_nama ? ' · ' + row.sales_nama : '')).text()
        });
    });

    $('#followupTable').on('click', '.responBtn', function () {
        var row = table.row($(this).closest('tr')).data();
        if (!row) return;
        Swal.fire({
            title: 'Status respon',
            text: $('<div>').html(row.pasien_nama || '').text(),
            input: 'radio',
            inputOptions: { 'Direspon': 'Direspon', 'Tidak Direspon': 'Tidak Direspon', 'Menunggu': 'Menunggu' },
            inputValue: row.status_respon || 'Menunggu',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.value || result.value === row.status_respon) return;
            $.ajax({
                url: '/marketing/followup/' + row.id + '/respon',
                type: 'POST',
                data: { _method: 'PATCH', status_respon: result.value },
                success: function (res) {
                    crm.reload('followup');
                    Swal.fire({ icon: 'success', title: res.message, timer: 1200, showConfirmButton: false });
                },
                error: function () {
                    Swal.fire('Error', 'Gagal mengubah status respon', 'error');
                }
            });
        });
    });

    $('#followupTable').on('click', '.editBtn', function () {
        crm.editFollowUp($(this).data('id'));
    });

    $('#followupTable').on('click', '.deleteBtn', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus follow up ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.value) return;
            $.ajax({
                url: '/marketing/followup/' + id,
                type: 'DELETE',
                success: function (res) {
                    crm.reload('followup');
                    crm.reload('pasien');
                    Swal.fire({ icon: 'success', title: res.message, timer: 1500, showConfirmButton: false });
                },
                error: function () {
                    Swal.fire('Error', 'Gagal menghapus', 'error');
                }
            });
        });
    });

    return table;
};
</script>
@endpush
