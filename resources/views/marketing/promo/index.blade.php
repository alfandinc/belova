@extends('layouts.marketing.app')

@section('navbar')
    @include('layouts.marketing.navbar')
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Promos</h4>
                    <div class="d-flex mb-3 justify-content-end align-items-center">
                        <div class="mr-2">
                            <button id="btn-add" class="btn btn-success">Add Promo</button>
                        </div>
                        <div style="min-width:260px; max-width:40%;">
                            <input type="text" id="filter-periode" class="form-control" />
                        </div>
                    </div>
                    <table id="promo-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>Items</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
        <div class="modal fade" id="promoModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Promo</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <form id="promo-form">
          <div class="modal-body">
                <input type="hidden" name="id" id="promo-id">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" id="promo-name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" id="promo-description" class="form-control"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Start Date</label>
                                <input type="date" name="start_date" id="promo-start" class="form-control">
                            </div>
                            <div class="form-group col-md-6">
                                <label>End Date</label>
                                <input type="date" name="end_date" id="promo-end" class="form-control">
                            </div>
                        </div>
                        <!-- status is computed from start/end dates; no manual status field -->
                    </div>
                    <div class="col-md-7 border-left pl-4">
                        <h6 class="mb-3">Promo Items</h6>
                        <div class="form-row align-items-end mb-2">
                            <div class="form-group col-md-3">
                                <label class="small">Type</label>
                                <select id="item-type" class="form-control form-control-sm">
                                    <option value="tindakan">Tindakan</option>
                                    <option value="obat">Obat</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small">Item</label>
                                <select id="item-select" class="form-control form-control-sm"></select>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small">Discount Type</label>
                                <select id="item-discount-type" class="form-control form-control-sm">
                                    <option value="percent">%</option>
                                    <option value="nominal">Nominal</option>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small">Discount</label>
                                <input type="number" id="item-discount" class="form-control form-control-sm" min="0" step="0.01">
                            </div>
                            <div class="form-group col-md-1">
                                <button type="button" id="add-item" class="btn btn-primary btn-sm">Add</button>
                            </div>
                        </div>
                        <input type="hidden" name="items" id="items-json">
                        <div class="table-responsive" style="max-height:360px; overflow:auto;">
                            <table class="table table-sm table-striped mb-0" id="items-table">
                                <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th style="width:130px">Harga</th>
                                                <th style="width:120px">Discount</th>
                                                <th style="width:150px">Harga Setelah Diskon</th>
                                                <th style="width:60px"></th>
                                            </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save</button>
          </div>
          </form>
        </div>
      </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    $(function(){
            var table = $('#promo-table').DataTable({
            processing: true,
            serverSide: true,
                ajax: {
                    url: '{!! route('marketing.promo.data') !!}',
                    data: function(d){
                        d.start_date = $('#filter-periode').data('start') || null;
                        d.end_date = $('#filter-periode').data('end') || null;
                    }
                },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'name', name: 'name'},
                {data: 'items', name: 'items', orderable: false, searchable: false},
                {data: 'date_range', name: 'date_range', orderable: false, searchable: false},
                {data: 'status', name: 'status'},
                {data: 'actions', name: 'actions', orderable: false, searchable: false},
            ]
        });

        // initialize daterangepicker with default this month
        var start = moment().startOf('month');
        var end = moment().endOf('month');
        function setPickerRange(s,e){
            $('#filter-periode').val(s.format('DD/MM/YYYY') + ' - ' + e.format('DD/MM/YYYY'));
            $('#filter-periode').data('start', s.format('YYYY-MM-DD'));
            $('#filter-periode').data('end', e.format('YYYY-MM-DD'));
        }

        $('#filter-periode').daterangepicker({
            startDate: start,
            endDate: end,
            locale: { format: 'DD/MM/YYYY' },
            opens: 'left'
        }, function(s,e){
            setPickerRange(s,e);
            table.ajax.reload();
        });

        // set initial values and reload table
        setPickerRange(start,end);
        table.ajax.reload();

        // open add modal
        $('#btn-add').on('click', function(){
            $('#promo-form')[0].reset();
            $('#promo-id').val('');
            $('#items-table tbody').empty();
            $('#items-json').val('');
            // reset select2
            $('#item-select').val(null).trigger('change');
            $('#item-discount-type').val('percent');
            $('#item-discount').val('');
            $('#promoModal').modal('show');
        });

        // ?new=1&tanggal=YYYY-MM-DD (from Rencana Tahunan): open the add form with the start date filled
        (function () {
            var q = new URLSearchParams(window.location.search);
            if (q.get('new') !== '1') return;
            $('#btn-add').trigger('click');
            var tgl = q.get('tanggal') || '';
            if (/^\d{4}-\d{2}-\d{2}$/.test(tgl)) $('#promo-start').val(tgl);
        })();

        // submit form (create or update)
        $('#promo-form').on('submit', function(e){
            e.preventDefault();
            var id = $('#promo-id').val();
            var url = id ? '/marketing/promo/' + id : '/marketing/promo';
            var method = id ? 'PUT' : 'POST';
            $.ajax({
                url: url,
                method: method,
                data: $(this).serialize(),
                success: function(res){
                    $('#promoModal').modal('hide');
                    table.ajax.reload();
                },
                error: function(xhr){
                    var message = 'Error saving data';
                    if (xhr && xhr.responseJSON) {
                        if (xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        } else if (xhr.responseJSON.errors) {
                            var firstKey = Object.keys(xhr.responseJSON.errors)[0];
                            if (firstKey && xhr.responseJSON.errors[firstKey] && xhr.responseJSON.errors[firstKey][0]) {
                                message = xhr.responseJSON.errors[firstKey][0];
                            }
                        }
                    }
                    alert(message);
                }
            });
        });

        // edit
        $('#promo-table').on('click', '.btn-edit', function(){
            var id = $(this).data('id');
            $.ajax({
                url: '/marketing/promo/'+id,
                method: 'GET',
                success: function(res){
                    $('#promo-id').val(res.id);
                    $('#promo-name').val(res.name);
                    $('#promo-description').val(res.description);
                    $('#promo-start').val(res.start_date);
                    $('#promo-end').val(res.end_date);
                    // status is computed from dates; no status input to set
                    // populate items
                    $('#items-table tbody').empty();
                    if (res.items && res.items.length) {
                        res.items.forEach(function(it){
                            var typeLabel = (it.item_type === 'tindakan') ? '<i class="fas fa-stethoscope text-primary" title="Tindakan"></i>' : '<i class="fas fa-pills text-success" title="Obat"></i>';
                            var nameLabel = it.name || it.item_name || it.item_id;
                            var row = '<tr data-type="'+it.item_type+'" data-itemid="'+it.item_id+'" data-baseprice="'+(it.base_price || 0)+'" data-discounttype="'+(it.discount_type || 'percent')+'" data-discountvalue="'+(it.discount_value || 0)+'" data-finalprice="'+(it.discounted_price || 0)+'">'
                                +'<td class="item-name align-middle">'+typeLabel+' <span class="ml-2">'+nameLabel+'</span></td>'
                                +'<td class="text-right item-base-price">'+formatRupiah(it.base_price || 0)+'</td>'
                                +'<td class="text-center item-discount">'+formatDiscountLabel(it.discount_type || 'percent', it.discount_value || 0)+'</td>'
                                +'<td class="text-right item-final-price">'+formatRupiah(it.discounted_price || 0)+'</td>'
                                +'<td><button type="button" class="btn btn-sm btn-danger remove-item" title="Remove"><i class="fas fa-times"></i></button></td>'
                                +'</tr>';
                            $('#items-table tbody').append(row);
                        });
                    }
                    updateItemsJson();
                    $('#promoModal').modal('show');
                },
                error: function(){
                    alert('Unable to fetch data for edit');
                }
            });
        });

        // delete
        $('#promo-table').on('click', '.btn-delete', function(){
            if(!confirm('Delete this promo?')) return;
            var id = $(this).data('id');
            $.ajax({url: '/marketing/promo/'+id, method: 'DELETE', success: function(){
                table.ajax.reload();
            }, error: function(){ alert('Delete failed'); }});
        });

        // initialize select2 for item-select depending on type
        function initItemSelect(type){
            // Only destroy if Select2 is already initialized to avoid console errors
            if ($('#item-select').data('select2')) {
                $('#item-select').select2('destroy');
            }
            $('#item-select').select2({
                placeholder: 'Search item...',
                dropdownParent: $('#promoModal'),
                width: '100%',
                minimumInputLength: 2,
                ajax: {
                    url: type === 'tindakan' ? '/tindakan/search' : '/obat/search',
                    dataType: 'json',
                    delay: 250,
                    data: function(params){ return { q: params.term }; },
                    processResults: function(data){
                        // endpoints already return { results: [...] }
                        return data && data.results ? data : { results: [] };
                    }
                }
            });
        }

        // small CSS fixes to ensure dropdown wraps and appears above modal
        $('head').append('<style>.select2-container .select2-results__option{white-space:normal;word-wrap:break-word;} .select2-container .select2-dropdown{z-index:3100;}</style>');

        initItemSelect('tindakan');
        $('#item-type').on('change', function(){
            initItemSelect($(this).val());
        });

        // add item to table
        $('#add-item').on('click', function(){
            var type = $('#item-type').val();
            var sel = $('#item-select').select2('data')[0];
            if (!sel) { alert('Please select an item'); return; }
            var itemId = sel.id;
            var itemName = sel.text || sel.name || itemId;
            var basePrice = resolveSelectedItemBasePrice(type, sel);
            var discountType = $('#item-discount-type').val() || 'percent';
            var disc = parseFloat($('#item-discount').val()) || 0;
            if (discountType === 'percent' && disc > 100) { alert('Discount % tidak boleh lebih dari 100'); return; }
            var currentPromoId = $('#promo-id').val() || '';

            $.ajax({
                url: '{{ route('marketing.promo.check-item-conflict') }}',
                method: 'GET',
                data: {
                    item_type: type,
                    item_id: itemId,
                    promo_id: currentPromoId
                },
                success: function(){
                    var finalPrice = computeDiscountedPrice(basePrice, discountType, disc);
                    var typeLabel = (type === 'tindakan') ? '<i class="fas fa-stethoscope text-primary" title="Tindakan"></i>' : '<i class="fas fa-pills text-success" title="Obat"></i>';
                    var row = '<tr data-type="'+type+'" data-itemid="'+itemId+'" data-baseprice="'+basePrice+'" data-discounttype="'+discountType+'" data-discountvalue="'+disc+'" data-finalprice="'+finalPrice+'">'
                        +'<td class="item-name align-middle">'+typeLabel+' <span class="ml-2">'+itemName+'</span></td>'
                        +'<td class="text-right item-base-price">'+formatRupiah(basePrice)+'</td>'
                        +'<td class="text-center item-discount">'+formatDiscountLabel(discountType, disc)+'</td>'
                        +'<td class="text-right item-final-price">'+formatRupiah(finalPrice)+'</td>'
                        +'<td><button type="button" class="btn btn-sm btn-danger remove-item" title="Remove"><i class="fas fa-times"></i></button></td>'
                        +'</tr>';
                    $('#items-table tbody').append(row);
                    updateItemsJson();
                },
                error: function(xhr){
                    var message = 'Item ini tidak bisa ditambahkan.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    alert(message);
                }
            });
        });

        // remove item
        $('#items-table').on('click', '.remove-item', function(){
            $(this).closest('tr').remove();
            updateItemsJson();
        });

        function updateItemsJson(){
            var items = [];
            $('#items-table tbody tr').each(function(){
                items.push({
                    item_type: $(this).data('type'),
                    item_id: $(this).data('itemid'),
                    discount_type: $(this).data('discounttype'),
                    discount_value: parseFloat($(this).data('discountvalue')) || 0,
                });
            });
            $('#items-json').val(JSON.stringify(items));
        }

        function formatRupiah(value){
            return 'Rp ' + (parseFloat(value || 0) || 0).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2});
        }

        function resolveSelectedItemBasePrice(type, selectedItem){
            if (!selectedItem) {
                return 0;
            }

            if (type === 'obat') {
                return parseFloat(selectedItem.harga_nonfornas || selectedItem.harga_net || selectedItem.harga || 0) || 0;
            }

            return parseFloat(selectedItem.harga || selectedItem.harga_jual || 0) || 0;
        }

        function formatDiscountLabel(type, value){
            var num = parseFloat(value || 0) || 0;
            if ((type || 'percent') === 'nominal') {
                return formatRupiah(num);
            }
            return num + '%';
        }

        function computeDiscountedPrice(basePrice, discountType, discountValue){
            var base = parseFloat(basePrice || 0) || 0;
            var discount = parseFloat(discountValue || 0) || 0;
            if ((discountType || 'percent') === 'percent') {
                return Math.max(0, base - (base * (discount / 100)));
            }
            return Math.max(0, base - discount);
        }

        // native date inputs used; no JS datepicker initialization needed
        
        // status is computed server-side from start/end dates; no toggle action
    });
</script>
@endsection
