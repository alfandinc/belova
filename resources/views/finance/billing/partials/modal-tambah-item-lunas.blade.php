{{-- Admin: add forgotten items (lab / tindakan / obat) to a visit whose payment was already processed.
     Only the added amount is collected; old lines, payments and retur stay as they are. --}}
<style>
    #modalTambahItemLunas .table td, #modalTambahItemLunas .table th { vertical-align: middle; padding: .35rem .5rem; }
    #modalTambahItemLunas .til-num { max-width: 130px; }
    #modalTambahItemLunas .til-qty { max-width: 80px; }
    #modalTambahItemLunas .til-summary td { padding: .15rem .5rem; border: 0; }
    #modalTambahItemLunas .select2-container { width: 100% !important; }
</style>
<div class="modal fade" id="modalTambahItemLunas" tabindex="-1" role="dialog" aria-labelledby="modalTambahItemLunasLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTambahItemLunasLabel">Tambah Item ke Invoice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="til-loading text-center py-4"><div class="spinner-border text-primary" role="status"><span class="sr-only">Memuat...</span></div></div>
                <div class="til-content" style="display:none;">
                    <div class="alert alert-danger til-blocked" style="display:none;"></div>
                    <div class="alert alert-info py-2 small mb-2">
                        Untuk item yang lupa diinput setelah pembayaran. Item lama, pembayaran dan retur tidak berubah;
                        stok item baru dipotong dan hanya tambahannya yang ditagih. Lab baru langsung muncul di E-Lab untuk diisi hasilnya.
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4 mb-2">
                            <label class="small mb-1">Lab</label>
                            <select class="form-control form-control-sm" id="til-select-lab"></select>
                        </div>
                        <div class="form-group col-md-4 mb-2">
                            <label class="small mb-1">Tindakan</label>
                            <select class="form-control form-control-sm" id="til-select-tindakan"></select>
                        </div>
                        <div class="form-group col-md-4 mb-2">
                            <label class="small mb-1">Obat / Produk</label>
                            <select class="form-control form-control-sm" id="til-select-obat"></select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-2">
                            <thead class="thead-light">
                                <tr>
                                    <th>Item</th>
                                    <th style="width:90px;">Qty</th>
                                    <th style="width:150px;">Harga Satuan</th>
                                    <th class="text-right" style="width:130px;">Total</th>
                                    <th style="width:44px;"></th>
                                </tr>
                            </thead>
                            <tbody class="til-items"><tr class="til-empty"><td colspan="5" class="text-center text-muted">Belum ada item dipilih.</td></tr></tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-2">
                                <label class="small mb-1">Metode bayar</label>
                                <select class="form-control form-control-sm" id="til-method"></select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small mb-1">Dibayar sekarang (Rp)</label>
                                <input type="number" min="0" step="any" class="form-control form-control-sm" id="til-paid">
                                <small class="text-muted til-piutang-note"></small>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small mb-1">Alasan <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" id="til-reason" rows="2" maxlength="1000" placeholder="Contoh: lab lupa diinput sebelum pembayaran (min. 5 karakter)"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm til-summary mb-0">
                                <tr><td class="text-muted">Total invoice sekarang</td><td class="text-right text-muted" data-sum="total"></td></tr>
                                <tr><td class="text-muted">Kekurangan sebelumnya</td><td class="text-right text-muted" data-sum="kekurangan"></td></tr>
                                <tr><td>Item tambahan</td><td class="text-right" data-sum="added"></td></tr>
                                <tr><td>Pajak tambahan</td><td class="text-right" data-sum="tax"></td></tr>
                                <tr class="font-weight-bold"><td>Ditagih sekarang</td><td class="text-right" data-sum="due"></td></tr>
                                <tr><td data-sum="rest_label">Kembalian</td><td class="text-right" data-sum="rest"></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="til-save" disabled><i class="fas fa-save mr-1"></i> Simpan &amp; Terima Pembayaran</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    var baseUrl = '{{ url('/finance/billing/visitation') }}/';
    var csrf = '{{ csrf_token() }}';
    var $modal = $('#modalTambahItemLunas');
    var info = null;
    var visitationId = null;
    var items = [];   // {type, id, name, qty, harga}
    var selectsReady = false;

    function rupiah(n) { return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID'); }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function num(v) { v = parseFloat(v); return isFinite(v) && v > 0 ? v : 0; }

    function totals() {
        var added = 0;
        items.forEach(function(it) { added += it.harga * it.qty; });
        var tax = added * (Number(info && info.tax_percentage) || 0) / 100;
        return { added: added, tax: tax, due: Math.ceil(added + tax) };
    }

    function render() {
        var $tb = $modal.find('.til-items');
        if (!items.length) {
            $tb.html('<tr class="til-empty"><td colspan="5" class="text-center text-muted">Belum ada item dipilih.</td></tr>');
        } else {
            $tb.html(items.map(function(it, i) {
                var label = { lab: 'Lab', tindakan: 'Tindakan', obat: 'Obat' }[it.type];
                return '<tr data-i="' + i + '">'
                    + '<td><span class="badge badge-light mr-1">' + label + '</span>' + esc(it.name) + '</td>'
                    + '<td><input type="number" min="1" step="1" class="form-control form-control-sm til-qty" value="' + it.qty + '"></td>'
                    + '<td><input type="number" min="0" step="any" class="form-control form-control-sm til-num til-harga" value="' + it.harga + '"></td>'
                    + '<td class="text-right font-weight-bold">' + rupiah(it.harga * it.qty) + '</td>'
                    + '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger til-remove" title="Hapus item"><i class="fas fa-times"></i></button></td>'
                    + '</tr>';
            }).join(''));
        }
        recalc();
    }

    function recalc() {
        var t = totals();
        var paid = num($('#til-paid').val());
        var $s = function(k) { return $modal.find('[data-sum="' + k + '"]'); };
        $s('total').text(rupiah(info ? info.total : 0));
        $s('kekurangan').text(rupiah(info ? info.kekurangan : 0));
        $s('added').text(rupiah(t.added));
        $s('tax').text('+ ' + rupiah(t.tax));
        $s('due').text(rupiah(t.due));
        if (paid >= t.due) {
            $s('rest_label').text('Kembalian');
            $s('rest').text(rupiah(paid - t.due)).attr('class', 'text-right');
        } else {
            $s('rest_label').text(info && info.boleh_piutang ? 'Sisa (menjadi piutang)' : 'Kurang (harus dibayar penuh)');
            $s('rest').text(rupiah(t.due - paid)).attr('class', 'text-right text-danger');
        }
        $('#til-save').prop('disabled', !info || !!info.blocked || !items.length);
    }

    function addItem(type, data) {
        var harga = Number(data.harga) || 0;
        var existing = items.find(function(it) { return it.type === type && String(it.id) === String(data.id); });
        if (existing) {
            existing.qty += 1;
        } else {
            items.push({ type: type, id: data.id, name: data.text, qty: 1, harga: harga });
        }
        // default: the patient pays the added amount now
        $('#til-paid').val(totals().due);
        render();
    }

    function initSelects() {
        if (selectsReady) return;
        selectsReady = true;
        var make = function($el, url, placeholder, map) {
            $el.select2({
                dropdownParent: $modal,
                placeholder: placeholder,
                minimumInputLength: 1,
                ajax: {
                    url: url, dataType: 'json', delay: 250,
                    data: function(params) { return { q: params.term }; },
                    processResults: function(data) {
                        var list = Array.isArray(data) ? data : (data.results || []);
                        return { results: list.map(map) };
                    }
                }
            });
        };
        make($('#til-select-lab'), '/labtest/search', 'Cari lab...', function(r) { return { id: r.id, text: r.nama || r.text, harga: r.harga }; });
        make($('#til-select-tindakan'), '/tindakan/search', 'Cari tindakan...', function(r) { return { id: r.id, text: r.text || r.nama, harga: r.harga }; });
        make($('#til-select-obat'), '/obat/search', 'Cari obat / produk...', function(r) { return { id: r.id, text: r.text || r.nama, harga: r.harga_nonfornas || r.harga || 0 }; });

        $('#til-select-lab').on('select2:select', function(e) { addItem('lab', e.params.data); $(this).val(null).trigger('change'); });
        $('#til-select-tindakan').on('select2:select', function(e) { addItem('tindakan', e.params.data); $(this).val(null).trigger('change'); });
        $('#til-select-obat').on('select2:select', function(e) { addItem('obat', e.params.data); $(this).val(null).trigger('change'); });
    }

    $(document).on('click', '.btn-tambah-item-lunas', function(e) {
        e.preventDefault();
        visitationId = $(this).data('visitation-id');
        info = null;
        items = [];
        $('#til-reason').val('');
        $('#til-paid').val('');
        $modal.find('.til-content').hide();
        $modal.find('.til-loading').show();
        $('#modalTambahItemLunasLabel').text('Tambah Item ke Invoice ' + ($(this).data('invoice-number') || ''));
        $modal.modal('show');
        initSelects();
        $.getJSON(baseUrl + visitationId + '/tambah-item').done(function(res) {
            info = res;
            $('#modalTambahItemLunasLabel').text('Tambah Item ke Invoice ' + (res.invoice_number || '') + (res.pasien ? ' - ' + res.pasien : ''));
            $('#til-method').html($.map(res.payment_methods || {}, function(label, key) {
                return '<option value="' + esc(key) + '">' + esc(label) + '</option>';
            }).join(''));
            $modal.find('.til-blocked').toggle(!!res.blocked).text(res.blocked || '');
            $modal.find('.til-piutang-note').text(res.boleh_piutang
                ? 'Isi kurang dari tagihan bila sebagian belum dibayar: sisanya menjadi piutang.'
                : 'Invoice ini sudah ada pengembalian dana, jadi tambahan harus dibayar penuh.');
            render();
            $modal.find('.til-loading').hide();
            $modal.find('.til-content').show();
        }).fail(function(xhr) {
            $modal.modal('hide');
            Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memuat invoice.', 'error');
        });
    });

    $modal.on('input change', '.til-qty, .til-harga', function() {
        var i = $(this).closest('tr').data('i');
        if (items[i] == null) return;
        if ($(this).hasClass('til-qty')) items[i].qty = Math.max(1, parseInt($(this).val(), 10) || 1);
        else items[i].harga = Math.max(0, parseFloat($(this).val()) || 0);
        var $tr = $(this).closest('tr');
        $tr.find('td').eq(3).text(rupiah(items[i].harga * items[i].qty));
        recalc();
    });
    $modal.on('change', '.til-qty, .til-harga', function() { $('#til-paid').val(totals().due); recalc(); });
    $modal.on('click', '.til-remove', function() {
        items.splice($(this).closest('tr').data('i'), 1);
        $('#til-paid').val(totals().due);
        render();
    });
    $('#til-paid').on('input', recalc);

    $('#til-save').on('click', function() {
        if (!info || !items.length) return;
        var reason = $.trim($('#til-reason').val());
        if (reason.length < 5) {
            Swal.fire('Alasan wajib diisi', 'Tulis alasan (minimal 5 karakter).', 'warning');
            return;
        }
        var t = totals();
        var paid = num($('#til-paid').val());
        if (paid < t.due && !info.boleh_piutang) {
            Swal.fire('Harus dibayar penuh', 'Invoice ini sudah ada pengembalian dana, jadi tambahan ' + rupiah(t.due) + ' harus dibayar penuh.', 'warning');
            return;
        }
        var html = '<div style="text-align:left;font-size:.9rem">'
            + '<ul style="padding-left:1.2rem;margin-bottom:.4rem">' + items.map(function(it) { return '<li>' + esc(it.name) + ' &times; ' + it.qty + ' = ' + rupiah(it.harga * it.qty) + '</li>'; }).join('') + '</ul>'
            + 'Ditagih <b>' + rupiah(t.due) + '</b>, diterima <b>' + rupiah(Math.min(paid, t.due)) + '</b> (' + esc($('#til-method option:selected').text()) + ')'
            + (paid < t.due ? ', sisa <b>' + rupiah(t.due - paid) + '</b> menjadi piutang' : '')
            + (paid > t.due ? '. Kembalian ' + rupiah(paid - t.due) : '') + '.</div>';
        Swal.fire({
            title: 'Simpan item tambahan?',
            html: html,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, simpan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.value) return;
            var $btn = $('#til-save').prop('disabled', true);
            $.ajax({
                url: baseUrl + visitationId + '/tambah-item',
                method: 'POST',
                contentType: 'application/json',
                headers: { 'X-CSRF-TOKEN': csrf },
                data: JSON.stringify({
                    reason: reason,
                    payment_method: $('#til-method').val(),
                    amount_paid: paid,
                    items: items.map(function(it) { return { type: it.type, id: it.id, qty: it.qty, harga: it.harga }; })
                })
            }).done(function(res) {
                $modal.modal('hide');
                Swal.fire('Tersimpan', res.message, 'success');
                try { if (window.billingTable) window.billingTable.ajax.reload(null, false); } catch (err) {}
                if (typeof window.financeBillingFetchTabCounts === 'function') window.financeBillingFetchTabCounts();
            }).fail(function(xhr) {
                var r = xhr.responseJSON || {};
                var msg = r.message || 'Gagal menyimpan.';
                if (r.errors) msg = $.map(r.errors, function(v) { return v; }).join('\n');
                Swal.fire('Gagal', msg, 'error');
            }).always(function() {
                $btn.prop('disabled', false);
                recalc();
            });
        });
    });
});
</script>
@endpush
