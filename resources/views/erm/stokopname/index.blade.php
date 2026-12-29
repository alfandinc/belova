@extends('layouts.erm.app')

@section('title', 'Stok Opname')
@section('navbar')
    @include('layouts.erm.navbar-farmasi')
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mt-3 mb-3">
        <div class="col-md-12 d-flex align-items-center justify-content-between flex-wrap flex-md-nowrap">
            <h4 class="mb-0">Stok Opname</h4>
        <div class="d-flex gap-2 flex-wrap">
          <button type="button" class="btn btn-warning mr-2" id="openLemburSoModal">Lembur SO</button>
          <button class="btn btn-success" data-toggle="modal" data-target="#stokOpnameModal">Tambah Stok Opname</button>
        </div>
        </div>
    </div>
    <div class="filter-opname mb-3">
      <select id="filter_gudang" class="form-control" aria-label="Gudang">
        <option value="">Semua gudang</option>
        @foreach($gudangs as $gudang)<option value="{{ $gudang->id }}">{{ $gudang->nama }}</option>@endforeach
      </select>
      <select id="filter_status" class="form-control" aria-label="Status">
        <option value="">Semua status</option>
        <option value="berjalan">Belum selesai</option>
        <option value="selesai">Selesai</option>
        <option value="batal">Batal</option>
      </select>
      <select id="filter_periode_bulan" class="form-control" aria-label="Bulan">
        <option value="">Semua bulan</option>
      </select>
      <select id="filter_periode_tahun" class="form-control" aria-label="Tahun">
        <option value="">Semua tahun</option>
      </select>
    </div>
    <div class="table-responsive">
    <table class="table table-bordered yajra-datatable">
        <thead>
      <tr>
        <th>No</th>
        <th>Periode</th>
        <th>Tanggal Opname</th>
        <th>Status</th>
        <th>Hasil Hitung</th>
        <th>Aksi</th>
      </tr>
        </thead>
        <tbody></tbody>
    </table>
    </div>
</div>

<!-- Modal Tambah Stok Opname -->
<div class="modal fade" id="stokOpnameModal" tabindex="-1" role="dialog" aria-labelledby="stokOpnameModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="stokOpnameForm">
        <div class="modal-header">
          <h5 class="modal-title" id="stokOpnameModalLabel">Tambah Stok Opname</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="tanggal_opname">Tanggal Opname</label>
            <input type="date" class="form-control" name="tanggal_opname" value="{{ now()->format('Y-m-d') }}" required>
          </div>
          <div class="form-group">
            <label for="gudang_id">Gudang</label>
            <select class="form-control" name="gudang_id" required>
              <option value="">Pilih Gudang</option>
              @foreach($gudangs as $gudang)
                <option value="{{ $gudang->id }}">{{ $gudang->nama }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label for="periode_bulan">Periode Bulan</label>
            <select class="form-control" name="periode_bulan" required>
              <option value="">Pilih Bulan</option>
              @foreach(\App\Http\Controllers\ERM\StokOpnameController::NAMA_BULAN as $no => $nama)
                <option value="{{ $no }}" {{ $no === (int) now()->month ? 'selected' : '' }}>{{ $nama }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label for="periode_tahun">Periode Tahun</label>
            <input type="number" class="form-control" name="periode_tahun" min="2020" max="2100" value="{{ now()->year }}" required>
          </div>
          <div class="form-group">
            <label for="notes">Catatan</label>
            <textarea class="form-control" name="notes"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" id="stokOpnameSimpanBtn">Buat dan mulai hitung</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="lemburSoModal" tabindex="-1" role="dialog" aria-labelledby="lemburSoModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="lemburSoForm">
        <div class="modal-header">
          <h5 class="modal-title" id="lemburSoModalLabel">Lembur SO</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="lembur_so_employee_ids">Karyawan</label>
            <select class="form-control" name="employee_ids[]" id="lembur_so_employee_ids" multiple required></select>
            <small class="form-text text-muted">Pilih satu atau lebih karyawan yang ikut stok opname.</small>
          </div>
          <div class="form-group">
            <label for="lembur_so_tanggal">Tanggal SO</label>
            <input type="date" class="form-control" name="tanggal" id="lembur_so_tanggal" required>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="lembur_so_jam_mulai">Jam Mulai SO</label>
              <input type="time" class="form-control" name="jam_mulai" id="lembur_so_jam_mulai" required>
            </div>
            <div class="form-group col-md-6">
              <label for="lembur_so_jam_selesai">Jam Selesai SO</label>
              <input type="time" class="form-control" name="jam_selesai" id="lembur_so_jam_selesai" required>
            </div>
          </div>
          <div class="alert alert-light border mb-0">
            Sistem akan memotong jam shift karyawan pada tanggal tersebut. Jika SO berada di luar jam shift, seluruh durasi akan dibuatkan pengajuan lembur.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Generate Lembur</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Lihat Temuan (for stok opname) -->
<div class="modal fade" id="temuanModal" tabindex="-1" role="dialog" aria-labelledby="temuanModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="temuanModalLabel">Temuan Stok Opname</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered temuan-datatable" style="width:100%">
          <thead>
            <tr>
              <th><input type="checkbox" id="temuan-select-all"></th>
              <th>No</th>
              <th>Obat</th>
              <th>Qty</th>
              <th>Jenis Selisih</th>
              <th>Status Proses</th>
              <th>Keterangan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      <div class="modal-footer">
        <a href="#" class="btn btn-info" id="export-temuan-btn" target="_blank"><i class="fa fa-file-excel-o"></i> Export Temuan Excel</a>
        <button type="button" class="btn btn-primary" id="process-selected">Proses Terpilih</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<style>
  /* The theme's muted text is too faint to read under the date and in the table */
  .page-content .text-muted, .modal .text-muted { color: #56607f !important; }
  html.theme-dark .page-content .text-muted, html.theme-dark .modal .text-muted { color: #b6bdd3 !important; }
  html.theme-dark .page-content .table td { color: #d5daea; }
/* A wide table must scroll inside the page, not stretch the whole page */
.page-wrapper { min-width: 0; }
.page-wrapper .page-content { display: block; }
.filter-opname { display: flex; flex-wrap: wrap; gap: 8px; }
.filter-opname select { width: auto; flex: 0 1 200px; }
@media (max-width: 767.98px) { .filter-opname select { flex: 1 1 45%; } }
/* Table column sizing helpers */
.yajra-datatable td.aksi-col { white-space: normal; }
.yajra-datatable td.col-no { white-space: nowrap; }
.yajra-datatable td.aksi-col .btn { display: inline-block; margin-bottom: 4px; }
.yajra-datatable th.aksi-col { width: 20%; }
.yajra-datatable th.col-no { width: 6%; }
</style>
<script>
$(function () {
  function formatTemuanQty(value) {
    var number = parseFloat(value);
    if (isNaN(number)) {
      return value;
    }
    if (Math.abs(number - Math.round(number)) < 0.0000001) {
      return String(Math.round(number));
    }
    return number.toFixed(4).replace(/\.?0+$/, '');
  }

  // plus (legacy 'kurang') = explains a selisih plus (fisik lebih); minus (legacy 'lebih') = selisih minus
  function temuanJenisLabel(jenis) {
    if (jenis === 'plus' || jenis === 'kurang') return 'Fisik lebih (selisih +)';
    if (jenis === 'minus' || jenis === 'lebih') return 'Fisik kurang (selisih −)';
    return jenis || '-';
  }

  // Processing undoes the opname adjustment for this qty, for when the real transaction
  // (faktur / penjualan / pemakaian) is input later and would otherwise be counted twice
  var TEMUAN_PROCESS_NOTE = 'Proses hanya jika transaksi penyebabnya (faktur, penjualan, pemakaian) akan diinput belakangan. '
    + 'Proses = membatalkan penyesuaian opname untuk qty ini agar tidak terhitung dua kali. '
    + 'Jika temuan hanya penjelasan (mis. salah hitung periode lalu), jangan diproses.';

  function getTemuanProcessInfo(jenis) {
    if (jenis === 'lebih' || jenis === 'minus') {
      return {
        action: 'tambah',
        label: 'Menambah stok',
        preposition: 'ke stok'
      };
    }

    return {
      action: 'kurang',
      label: 'Mengurangi stok',
      preposition: 'dari stok'
    };
  }

  function escapeHtml(text) {
    return $('<div>').text(text == null ? '' : String(text)).html();
  }

  function confirmTemuanProcess(options) {
    if (typeof Swal === 'undefined') {
      return Promise.resolve(window.confirm(options.fallbackText));
    }

    return Swal.fire({
      title: options.title,
      html: options.html,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: options.confirmText || 'Proses',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#28a745'
    }).then(function(result) {
      return result.value || result.value === true;
    });
  }

  function showTemuanNotification(icon, title, text) {
    if (typeof Swal === 'undefined') {
      alert(title + (text ? '\n' + text : ''));
      return;
    }

    // Escaped text with line breaks kept (bulk results list one failed temuan per line)
    var html = $('<div>').text(text || '').html().replace(/\n/g, '<br>');
    Swal.fire({
      type: icon,
      icon: icon,
      title: title,
      html: '<div style="text-align:left; font-size:14px;">' + html + '</div>',
      timer: icon === 'success' ? 1800 : undefined,
      showConfirmButton: icon !== 'success'
    });
  }

  var now = new Date();

  // Month/year filter options; every periode is shown until one is picked, unfinished opname first
  var bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var $filterBulan = $('#filter_periode_bulan');
  for (var i = 1; i <= 12; i++) {
    $filterBulan.append($('<option>').val(i).text(bulanNames[i]));
  }
  var $filterTahun = $('#filter_periode_tahun');
  var currentYear = now.getFullYear();
  for (var y = currentYear - 5; y <= currentYear + 1; y++) {
    $filterTahun.append($('<option>').val(y).text(y));
  }

  var BAHASA = {
    processing: 'Memuat...', search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', zeroRecords: 'Tidak ada data yang cocok.', emptyTable: 'Belum ada data.',
    info: '_START_–_END_ dari _TOTAL_', infoEmpty: '0 data', infoFiltered: '(dari _MAX_)', paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
  };
  var table = $('.yajra-datatable').DataTable({
    processing: true,
    serverSide: true,
    order: [],
    language: BAHASA,
    // column sizing using percentages to make action buttons fit responsively
    columnDefs: [
      { targets: 0, width: '6%', className: 'col-no text-center' },
      { targets: 1, width: '30%' },
      { targets: 2, width: '16%' },
      { targets: 3, width: '12%' },
      { targets: 4, width: '16%' },
      { targets: 5, width: '20%', className: 'aksi-col' }
    ],
    ajax: {
      url: "{{ route('erm.stokopname.index') }}",
      data: function(d) {
        d.gudang_id = $('#filter_gudang').val();
        d.status = $('#filter_status').val();
        d.periode_bulan = $('#filter_periode_bulan').val();
        d.periode_tahun = $('#filter_periode_tahun').val();
      }
    },
    // add class to cells after row is created to ensure styles apply
    createdRow: function(row, data, dataIndex) {
      $(row).find('td').eq(0).addClass('col-no');
      $(row).find('td').eq(5).addClass('aksi-col');
    },
  columns: [
      {
        data: null,
        name: 'no',
        orderable: false,
        searchable: false,
        render: function (data, type, row, meta) {
          return meta.row + meta.settings._iDisplayStart + 1;
        }
      },
      {data: 'periode_bulan', name: 'periode', render: function(value, type, data) {
        var bulan = data.periode_bulan || '';
        var tahun = data.periode_tahun || '';
        var bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var bulanText = (bulan && typeof bulan === 'number') || (!isNaN(parseInt(bulan))) ? bulanNames[parseInt(bulan)] || bulan : (bulanNames[bulan] || bulan);
        var gudangName = (data.gudang && data.gudang.nama) ? data.gudang.nama : '';
        var out = gudangName ? (gudangName + ' - ' + (bulanText || '') + ' ' + (tahun || '')) : ((bulanText || '') + ' ' + (tahun || ''));
        // A link too: on a phone the Hitung button sits outside the visible part of the table
        return '<a href="{{ url('erm/stokopname') }}/' + data.id + '/create"><strong>' + out.trim() + '</strong></a>'; // already escaped by the server
      }},
      {
        data: 'tanggal_opname',
        name: 'tanggal_opname',
        render: function(data, type, row) {
          var txt = '';
          if (data) {
            var bulan = [
              '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            var d = new Date(data);
            var tgl = d.getDate();
            var bln = bulan[d.getMonth() + 1];
            var thn = d.getFullYear();
            txt = tgl + ' ' + bln + ' ' + thn;
          }
          var createdBy = '';
          if (row && row.user && row.user.name) {
            createdBy = '<br><small class="text-muted">' + row.user.name + '</small>';
          }
          return txt + createdBy;
        }
      },
      {
        data: 'status',
        name: 'status',
        render: function(data) {
          if (data === 'draft') {
            return '<span class="badge badge-primary">Draft</span>';
          } else if (data === 'proses') {
            return '<span class="badge badge-warning text-dark">Proses</span>';
          } else if (data === 'selesai') {
            return '<span class="badge badge-success">Selesai</span>';
          } else if (data === 'batal') {
            return '<span class="badge badge-secondary">Batal</span>';
          } else {
            return data;
          }
        }
      },
      {
        data: 'selisih_count',
        name: 'selisih_count',
        orderable: false,
        searchable: false,
        render: function(data, type, row) {
          if (!row.total_item) return '<span class="text-muted">Belum ada obat</span>';
          var sudah = row.total_item - row.belum_dihitung;
          var html = sudah + ' dari ' + row.total_item + ' obat dihitung';
          if (sudah > 0) {
            html += data > 0
              ? '<div class="text-danger">' + data + ' selisih belum terjelaskan</div>'
              : '<div class="text-success">Tidak ada selisih yang belum terjelaskan</div>';
          }
          return html;
        }
      },
      {data: 'aksi', name: 'aksi', orderable: false, searchable: false},
    ]
    });

    // konfirmasiUlang = the user accepted creating a second opname for a periode that is already selesai
    function simpanStokOpname(formData, konfirmasiUlang) {
        var $btn = $('#stokOpnameSimpanBtn').prop('disabled', true).text('Menyiapkan daftar obat...');
        $.ajax({
            url: "{{ route('erm.stokopname.store') }}",
            method: 'POST',
            data: formData + (konfirmasiUlang ? '&konfirmasi_ulang=1' : ''),
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
            success: function(res){
                window.location.href = res.url;
            },
            error: function(xhr){
                $btn.prop('disabled', false).text('Buat dan mulai hitung');
                var res = xhr.responseJSON || {};
                var hasSwal = typeof Swal !== 'undefined';
                if (xhr.status === 409 && res.needs_confirm) {
                    var ok = hasSwal
                        ? Swal.fire({ icon: 'warning', title: 'Opname ulang?', text: res.message, showCancelButton: true, confirmButtonText: 'Ya, buat opname ulang', cancelButtonText: 'Batal' }).then(function(r) { return !!r.value; })
                        : Promise.resolve(window.confirm(res.message));
                    ok.then(function(yes) { if (yes) simpanStokOpname(formData, true); });
                    return;
                }
                if (xhr.status === 422 && res.url) {
                    if (hasSwal) {
                        Swal.fire({ icon: 'error', title: 'Masih ada opname aktif', text: res.message, showCancelButton: true, confirmButtonText: 'Buka opname tersebut', cancelButtonText: 'Tutup' })
                            .then(function(r) { if (r.value) window.location.href = res.url; });
                    } else if (window.confirm(res.message + '\n\nBuka opname tersebut?')) {
                        window.location.href = res.url;
                    }
                    return;
                }
                var msg = res.message || 'Gagal menyimpan data!';
                if (hasSwal) { Swal.fire({ icon: 'error', title: 'Gagal', text: msg }); } else { alert(msg); }
            }
        });
    }

    $('#stokOpnameForm').submit(function(e){
        e.preventDefault();
        simpanStokOpname($(this).serialize(), false);
    });

    // Cancel an opname that was never submitted (stok is untouched); final, it cannot be reopened
    var updateStatusUrlTemplate = "{{ url('erm/stokopname') }}/__ID__/update-status";
    $(document).on('click', '.btn-batal-opname', function() {
        var id = $(this).data('id');
        var text = 'Stok tidak berubah karena opname ini belum di-Submit. Opname yang dibatalkan tidak bisa dibuka lagi.';
        var ask = typeof Swal !== 'undefined'
            ? Swal.fire({ icon: 'warning', title: 'Batalkan stok opname ini?', text: text, showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak', confirmButtonColor: '#d33' }).then(function(r) { return !!r.value; })
            : Promise.resolve(window.confirm('Batalkan stok opname ini?\n' + text));
        ask.then(function(yes) {
            if (!yes) return;
            $.ajax({
                url: updateStatusUrlTemplate.replace('__ID__', id),
                method: 'POST',
                data: { status: 'batal' },
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                success: function() { table.ajax.reload(null, false); },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal membatalkan opname.';
                    if (typeof Swal !== 'undefined') { Swal.fire({ icon: 'error', title: 'Gagal', text: msg }); } else { alert(msg); }
                }
            });
        });
    });

    // reload table when periode filters change
    $('#filter_gudang, #filter_status, #filter_periode_bulan, #filter_periode_tahun').on('change', function() {
      table.ajax.reload();
    });

    // Temuan modal & DataTable
    var temuanTable = null;
    var temuanUrlTemplate = "{{ url('erm/stokopname') }}/__ID__/temuan-data";
    var lemburSoUrl = "{{ route('erm.stokopname.generateLemburSo') }}";
    var employeeSearchUrl = "{{ url('/api/hrd/employees') }}";

    $('#lembur_so_employee_ids').select2({
      width: '100%',
      dropdownParent: $('#lemburSoModal'),
      placeholder: 'Pilih karyawan',
      ajax: {
        url: employeeSearchUrl,
        dataType: 'json',
        delay: 250,
        data: function(params) {
          return { q: params.term };
        },
        processResults: function(data) {
          return {
            results: $.map(data, function(item) {
              return {
                id: item.id,
                text: item.nama
              };
            })
          };
        },
        cache: true
      }
    });

    $('#openLemburSoModal').on('click', function() {
      var today = moment().format('YYYY-MM-DD'); // local date (toISOString is UTC: yesterday until 07.00)
      $('#lembur_so_tanggal').val(today);
      $('#lemburSoModalLabel').text('Lembur SO');
      $('#lemburSoModal').modal('show');
    });

    $('#lemburSoModal').on('hidden.bs.modal', function() {
      $('#lemburSoForm')[0].reset();
      $('#lembur_so_employee_ids').val(null).trigger('change');
    });

    $('#lemburSoForm').on('submit', function(e) {
      e.preventDefault();

      $.ajax({
        url: lemburSoUrl,
        method: 'POST',
        data: $(this).serialize(),
        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
        success: function(res) {
          var generated = res.results && res.results.generated ? res.results.generated : [];
          var skipped = res.results && res.results.skipped ? res.results.skipped : [];
          var message = 'Pengajuan lembur dibuat: ' + generated.length;
          if (skipped.length > 0) {
            message += '\nLewat: ' + skipped.length;
            message += '\n' + skipped.map(function(item) {
              return '- ' + item.employee_name + ': ' + item.reason;
            }).join('\n');
          }
          $('#lemburSoModal').modal('hide');
          showTemuanNotification('info', 'Lembur SO', message);
        },
        error: function(xhr) {
          var message = 'Gagal generate lembur SO.';
          if (xhr.responseJSON && xhr.responseJSON.message) {
            message = xhr.responseJSON.message;
          }
          showTemuanNotification('error', 'Lembur SO', message);
        }
      });
    });

    $(document).on('click', '.btn-show-temuan', function(e){
      e.preventDefault();
      var opnameId = $(this).data('id');
      var url = temuanUrlTemplate.replace('__ID__', opnameId);
      $('#temuanModalLabel').text('Temuan ' + $('<div>').html($(table.cell($(this).closest('tr'), 1).node()).html()).text());
      // set export temuan link for this opname
      var exportUrl = "{{ url('erm/stokopname') }}" + '/' + opnameId + '/export-temuan';
      $('#export-temuan-btn').attr('href', exportUrl);
      if (temuanTable) {
        temuanTable.ajax.url(url).load();
      } else {
        temuanTable = $('.temuan-datatable').DataTable({
          processing: true,
          serverSide: true,
          language: BAHASA,
          ajax: url,
          columns: [
            { data: null, orderable: false, searchable: false, render: function(data, type, row){
              // Only temuan that can still be processed
              return String(row.aksi).indexOf('process-temuan') === -1 ? '' : '<input type="checkbox" class="temuan-select" data-id="'+row.id+'">';
            } },
            { data: null, orderable: false, searchable: false, render: function(data, type, row, meta){ return meta.row + meta.settings._iDisplayStart + 1; } },
            { data: 'obat', name: 'obat' },
            { data: 'qty', name: 'qty', render: function(data, type, row){
              return formatTemuanQty(data);
            } },
            { data: 'jenis', name: 'jenis', render: function(data){ return escapeHtml(temuanJenisLabel(data)); } },
            { data: 'process_status', name: 'process_status', searchable: false },
            { data: 'keterangan', name: 'keterangan' },
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false }
          ],
          order: []
        });
      }
      $('#temuanModal').modal('show');
      // show/hide bulk process button depending on opname status returned by server
      if (temuanTable) {
        temuanTable.off('xhr.temuanStatus').on('xhr.temuanStatus', function() {
          try {
            var json = temuanTable.ajax.json();
            // temuan can only be processed after Submit Stok applied the opname
            if (json && json.opname_applied) {
              $('#process-selected').show();
            } else {
              $('#process-selected').hide();
            }
          } catch (e) {
            console.error('Failed to read temuanTable xhr json', e);
            $('#process-selected').hide();
          }
        });
      }
    });

    // handle select-all checkbox
    $(document).on('change', '#temuan-select-all', function(){
      var checked = $(this).is(':checked');
      $('.temuan-select').prop('checked', checked);
    });

    // when table draws, uncheck select-all
    $(document).on('draw.dt', '.temuan-datatable', function(){
      $('#temuan-select-all').prop('checked', false);
    });

    // Process selected bulk
    $('#process-selected').on('click', function(){
      var ids = [];
      var selectedRows = [];
      $('.temuan-select:checked').each(function(){
        ids.push($(this).data('id'));
        if (temuanTable) {
          var rowData = temuanTable.row($(this).closest('tr')).data();
          if (rowData) {
            selectedRows.push(rowData);
          }
        }
      });
      if (ids.length === 0) {
        showTemuanNotification('warning', 'Belum ada temuan dipilih', 'Pilih minimal 1 temuan untuk diproses.');
        return;
      }

      var summary = {
        tambahCount: 0,
        tambahQty: 0,
        kurangCount: 0,
        kurangQty: 0
      };

      selectedRows.forEach(function(row) {
        var info = getTemuanProcessInfo(row.jenis);
        var qty = parseFloat(row.qty) || 0;
        if (info.action === 'tambah') {
          summary.tambahCount += 1;
          summary.tambahQty += qty;
        } else {
          summary.kurangCount += 1;
          summary.kurangQty += qty;
        }
      });

      var bulkHtml = '<div class="text-left">' +
        '<p>Proses <strong>' + ids.length + '</strong> temuan terpilih ke stok?</p>' +
        '<p class="mb-1 text-success"><strong>Menambah stok:</strong> ' + summary.tambahCount + ' temuan (qty ' + formatTemuanQty(summary.tambahQty) + ')</p>' +
        '<p class="mb-0 text-danger"><strong>Mengurangi stok:</strong> ' + summary.kurangCount + ' temuan (qty ' + formatTemuanQty(summary.kurangQty) + ')</p>' +
        '<p class="mt-2 mb-0 small text-muted">' + TEMUAN_PROCESS_NOTE + '</p>' +
        '</div>';
      var bulkText = 'Proses ' + ids.length + ' temuan ke stok?\n' +
        'Menambah stok: ' + summary.tambahCount + ' temuan (qty ' + formatTemuanQty(summary.tambahQty) + ')\n' +
        'Mengurangi stok: ' + summary.kurangCount + ' temuan (qty ' + formatTemuanQty(summary.kurangQty) + ')';

      confirmTemuanProcess({
        title: 'Proses Temuan Terpilih?',
        html: bulkHtml,
        fallbackText: bulkText,
        confirmText: 'Ya, Proses'
      }).then(function(confirmed) {
        if (!confirmed) {
          return;
        }

        $.ajax({
          url: '/erm/stokopname-temuan/bulk-process',
          method: 'POST',
          data: { ids: ids },
          headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
          success: function(res){
            if (res.success) {
              var ok = res.results.processed.length;
              var failed = res.results.failed || {};
              var failIds = Object.keys(failed);
              var text = 'Berhasil diproses: ' + ok + ', gagal: ' + failIds.length + '.';
              if (failIds.length) {
                // Name the failed temuan (obat) with the server's reason
                var namaById = {};
                selectedRows.forEach(function(r) { namaById[String(r.id)] = r.obat; });
                text += '\n\nGagal:\n' + failIds.map(function(id) {
                  return '- ' + $('<textarea>').html(namaById[id] || ('Temuan #' + id)).text() + ': ' + failed[id];
                }).join('\n');
              }
              showTemuanNotification(failIds.length ? 'warning' : 'success', 'Proses temuan selesai', text);
              temuanTable.ajax.reload();
              table.ajax.reload(null, false);
            } else {
              showTemuanNotification('error', 'Bulk proses gagal', 'Temuan terpilih tidak berhasil diproses.');
            }
          },
          error: function(xhr){
            var message = 'Gagal melakukan bulk proses.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              message = xhr.responseJSON.message;
            }
            showTemuanNotification('error', 'Bulk proses gagal', message);
          }
        });
      });
    });

    // process temuan
    $(document).on('click', '.process-temuan', function(){
      var id = $(this).data('id');
      var rowData = temuanTable ? temuanTable.row($(this).closest('tr')).data() : null;
      var info = getTemuanProcessInfo(rowData ? rowData.jenis : null);
      var obatName = rowData && rowData.obat ? $('<textarea>').html(rowData.obat).text() : 'obat ini';
      var qtyText = formatTemuanQty(rowData ? rowData.qty : '');
      var jenisText = temuanJenisLabel(rowData ? rowData.jenis : null);

      var singleHtml = '<div class="text-left">' +
        '<p>Temuan ini akan diproses ke stok.</p>' +
        '<p class="mb-1"><strong>Obat:</strong> ' + escapeHtml(obatName) + '</p>' +
        '<p class="mb-1"><strong>Qty:</strong> ' + escapeHtml(qtyText) + '</p>' +
        '<p class="mb-1"><strong>Jenis Selisih:</strong> ' + escapeHtml(jenisText) + '</p>' +
        '<p class="mb-0 ' + (info.action === 'tambah' ? 'text-success' : 'text-danger') + '"><strong>' + info.label + ':</strong> qty ' + escapeHtml(qtyText) + ' ' + info.preposition + '</p>' +
        '<p class="mt-2 mb-0 small text-muted">' + TEMUAN_PROCESS_NOTE + '</p>' +
        '</div>';
      var singleText = 'Proses temuan ini ke stok?\n' +
        'Obat: ' + obatName + '\n' +
        'Qty: ' + qtyText + '\n' +
        'Jenis Selisih: ' + jenisText + '\n' +
        info.label + ': qty ' + qtyText + ' ' + info.preposition;

      confirmTemuanProcess({
        title: 'Proses Temuan Ini?',
        html: singleHtml,
        fallbackText: singleText,
        confirmText: 'Ya, Proses'
      }).then(function(confirmed) {
        if (!confirmed) {
          return;
        }

        $.ajax({
          url: '/erm/stokopname-temuan/' + id + '/process',
          method: 'POST',
          headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
          success: function(res){
            showTemuanNotification('success', 'Temuan berhasil diproses', res.message || 'Stok berhasil diperbarui dari temuan ini.');
            temuanTable.ajax.reload();
            // reload main table to update selisih counts
            table.ajax.reload(null, false);
          },
          error: function(xhr){
            var message = 'Gagal memproses temuan.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              message = xhr.responseJSON.message;
            }
            showTemuanNotification('error', 'Proses temuan gagal', message);
          }
        });
      });
    });

    // delete temuan
    $(document).on('click', '.delete-temuan', function(){
      var id = $(this).data('id');
      Swal.fire({ icon: 'warning', title: 'Hapus temuan ini?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#d33' }).then(function(r) {
        if (!r.value) return;
        $.ajax({
          url: '/erm/stokopname-temuan/' + id + '/delete',
          method: 'POST',
          headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
          success: function(res){
            temuanTable.ajax.reload(null, false);
            table.ajax.reload(null, false);
          },
          error: function(xhr){
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus temuan.';
            showTemuanNotification('error', 'Hapus temuan gagal', msg);
          }
        });
      });
    });
});
</script>
@endpush
