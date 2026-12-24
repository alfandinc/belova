$(function () {
    var T = window.RencanaTabs, W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage);   // others only look
    var gambarTersimpan = null;   // saved e-voucher picture of the promo being edited
    var ITEM_ICON = {tindakan: 'fa-stethoscope text-primary', obat: 'fa-pills text-success'};
    var list = T.table('promo', {
        noun: 'promo', title: 'Promo', url: @json(route('marketing.promo.data')),
        status: [['active', 'Aktif', 'green'], ['upcoming', 'Akan datang', 'blue'], ['ended', 'Berakhir', 'gray'], ['inactive', 'Tidak aktif', 'gray']],
        row: function (r) {
            return {unit: r.unit, nama: r.name, sub: r.description, href: '/marketing/promo?edit=' + r.id, start: r.start, end: r.end, ket: r.status === 'ended' ? '' : T.sisa(r.start, r.end), status: r.status};
        },
        open: function (r) { openEdit(r.id); },
        columns: [
            T.col('Campaign', function (r) { return r.campaign ? T.campaigns([r.campaign]) : ''; }, function (r) { return r.campaign ? r.campaign.nama : ''; }, {className: 'pk-cg-cell'}),
            T.col('Diskon', function (r) {
                return r.items.map(function (i) {
                    return '<div class="pk-diskon"><i class="fas ' + (ITEM_ICON[i.jenis] || 'fa-tag') + '" aria-hidden="true"></i><span>' + esc(i.nama) + ' <b class="text-nowrap">' + esc(formatDiscountLabel(i.tipe, i.nilai)) + '</b></span></div>';
                }).join('');
            }, function (r) { return r.items.map(function (i) { return i.nama; }).join(' '); }, {orderable: false}),
            T.col('Kode', function (r) { return r.kode ? r.kode.terpakai + ' dari ' + r.kode.jumlah + ' terpakai' : ''; }, function (r) { return r.kode ? r.kode.jumlah : -1; }, {className: 'text-nowrap', searchable: false})
        ],
        actions: function (r) { return (r.kode ? [['Kode', 'btn-primary', '.btn-kode']] : []).concat(CAN_MANAGE ? [['Edit', 'btn-info', '.btn-edit'], ['Hapus', 'btn-danger', '.btn-delete']] : [['Lihat', 'btn-info', '.btn-edit']]); }
    });

    // open add modal
    $('#btn-add-promo').on('click', function(){
        $('#promo-form')[0].reset();
        $('#promo-error').text('');
        $('#blok-kode .blok-kode-baru').show();
        $('#promo-jenis').trigger('change');
        gambarTersimpan = null;
        tampilGambar(null);
        aturCaraPakai();
        $('#promo-id').val('');
        $('#items-table tbody').empty();
        $('#items-json').val('');
        // reset select2
        $('#item-select').val(null).trigger('change');
        $('#item-discount-type').val('percent');
        $('#item-discount').val('');
        $('#promo-judul').text('Tambah Promo');
        $('#promoModal').modal('show');
    });

    // ?new=1&tanggal=YYYY-MM-DD (from the timeline): open the add form with the start date filled
    (function () {
        var q = new URLSearchParams(window.location.search);
        if (!CAN_MANAGE || !T.isActive('promo') || q.get('new') !== '1') return;
        $('#btn-add-promo').trigger('click');
        var tgl = q.get('tanggal') || '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(tgl)) $('#promo-start').val(tgl);
    })();

    // submit form (create or update)
    $('#promo-form').on('submit', function(e){
        e.preventDefault();
        var id = $('#promo-id').val();
        var url = id ? '/marketing/promo/' + id : '/marketing/promo';
        var method = id ? 'PUT' : 'POST';
        // POST + _method: PHP reads uploaded files on POST only
        var form = new FormData(this);
        form.append('_method', method);
        var $btn = $(this).find('[type=submit]').prop('disabled', true);
        $('#promo-error').text('');
        $.ajax({
            url: url,
            method: 'POST',
            data: form,
            processData: false,
            contentType: false,
            complete: function(){ $btn.prop('disabled', false); },
            success: function(res){
                var d = res.data;
                list.saved(d.start_date || d.end_date, d.end_date || d.start_date);
                if (res.kode_dibuat) {
                    $('#promoModal').one('hidden.bs.modal', function(){ openKode(res.data.id); });
                }
                $('#promoModal').modal('hide');
                W.toast('Promo disimpan');
            },
            error: function(xhr){
                var message = 'Promo gagal disimpan. Coba lagi.';
                if (xhr && xhr.responseJSON) {
                    if (xhr.responseJSON.message && !xhr.responseJSON.errors) {
                        message = xhr.responseJSON.message;
                    } else if (xhr.responseJSON.errors) {
                        var firstKey = Object.keys(xhr.responseJSON.errors)[0];
                        if (firstKey && xhr.responseJSON.errors[firstKey] && xhr.responseJSON.errors[firstKey][0]) {
                            message = xhr.responseJSON.errors[firstKey][0];
                        }
                    }
                }
                $('#promo-error').text(message);
            }
        });
    });

    // --- cara pakai kode ---
    function aturCaraPakai(){
        var kode = $('#cara-kode').is(':checked');
        $('#blok-kode').toggle(kode && (CAN_MANAGE || !!gambarTersimpan));   // who only looks sees the picture, if any
        $('#promo-end').prop('required', kode);
    }
    $('input[name=cara_pakai]').on('change', aturCaraPakai);
    // sekali pakai or bersama: only the fields of that jenis are shown and sent
    $('.js-jenis-kode').on('change', function(){
        var jenis = this.value;
        $(this).closest('.js-kode-fields').find('[data-jenis]').each(function(){
            var on = $(this).data('jenis') === jenis;
            $(this).toggle(on).find(':input').prop('disabled', !on);
        });
    }).trigger('change');
    function tampilGambar(url, baru){
        $('#promo-gambar-kini').toggle(!!url).find('img').attr('src', url || '');
        $('#promo-gambar-hapus-wrap').toggle(!!url && !baru);
    }
    $('#promo-gambar').on('change', function(){
        var f = this.files[0];
        tampilGambar(f ? URL.createObjectURL(f) : gambarTersimpan, !!f);
    });
    var STATUS_KODE = {tersedia: ['Tersedia', 'green'], billing: ['Di billing', 'amber'], terpakai: ['Terpakai', 'gray']};
    var kodePromoId = null;
    var kodeTable = $('#kode-table').DataTable({
        data: [], order: [], pageLength: 10, lengthChange: false, autoWidth: false,
        language: {emptyTable: 'Belum ada kode atau pemakaian.', search: 'Cari', zeroRecords: 'Kode tidak ditemukan', info: '_START_-_END_ dari _TOTAL_', infoEmpty: '', infoFiltered: '', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}},
        columns: [
            {data: 'kode', render: function(d, t){ return t === 'display' ? '<strong>' + esc(d) + '</strong>' : d; }},
            {data: 'status', render: function(d, t){ return t === 'display' ? T.badge(STATUS_KODE[d][0], STATUS_KODE[d][1]) : STATUS_KODE[d][0]; }},
            {data: 'pasien', render: function(d){ return esc(d || '-'); }},
            {data: 'tanggal', orderable: false, render: function(d){ return esc(d || '-'); }},
            {data: 'oleh', render: function(d){ return esc(d || '-'); }},
            {data: 'invoice', render: function(d){ return esc(d || '-'); }},
        ].concat(CAN_MANAGE ? [
            {data: null, orderable: false, searchable: false, className: 'text-nowrap', render: function(r){
                if (r.status !== 'tersedia') return '-';
                return '<a class="btn btn-sm btn-outline-primary" href="/marketing/promo-kode/' + r.id + '/gambar">Unduh gambar</a> '
                    + '<button type="button" class="btn btn-sm btn-danger btn-kode-hapus" data-id="' + r.id + '" data-kode="' + esc(r.kode) + '">Hapus</button>';
            }}
        ] : [])
    });
    function loadKode(){
        return $.getJSON('/marketing/promo/' + kodePromoId + '/kode').done(function(res){
            var angka = function(v){ return Number(v || 0).toLocaleString('id-ID'); };
            $('#kode-judul').text('Kode promo: ' + res.promo.nama);
            $('#kode-ringkas').text(res.promo.keterangan + '.'
                + (res.promo.berakhir ? ' Masa berlaku sudah habis, kode tidak bisa dipakai lagi.' : ''));
            $('#kode-form :input').prop('disabled', res.promo.berakhir);
            if (!res.promo.berakhir) $('#kode-jenis').trigger('change');
            var ada = res.bersama.length > 0 || !!res.satuan;
            $('#kode-hasil, #kode-rincian').prop('hidden', !ada);
            // the shared codes one by one, every single-use code together
            function sel(nama, k, jumlah){
                return '<td class="align-middle text-nowrap"><strong>' + esc(nama) + '</strong></td><td class="align-middle text-nowrap">' + angka(k.terpakai) + ' dari ' + angka(jumlah) + '</td><td class="align-middle">' + angka(k.billing) + '</td>'
                    + '<td class="align-middle">' + (k.sisa ? angka(k.sisa) : T.badge('Habis', 'gray')) + '</td><td class="align-middle">' + angka(k.pasien_baru) + '</td>'
                    + '<td class="align-middle text-right text-nowrap">' + formatRupiah(k.potongan) + '</td><td class="align-middle text-right text-nowrap">' + formatRupiah(k.omset) + '</td>';
            }
            $('#kode-hasil tbody').html(res.bersama.map(function(k){
                return '<tr data-id="' + k.id + '" data-kode="' + esc(k.kode) + '" data-kuota="' + k.kuota + '">' + sel(k.kode, k, k.kuota)
                    + (!CAN_MANAGE ? '' : '<td class="text-nowrap pl-4"><a class="btn btn-sm btn-outline-primary" href="/marketing/promo-kode/' + k.id + '/gambar">Unduh gambar</a> <button type="button" class="btn btn-sm btn-info btn-kode-kuota">Ubah kuota</button> '
                    + '<button type="button" class="btn btn-sm btn-danger btn-kode-hapus" data-id="' + k.id + '" data-kode="' + esc(k.kode) + '">Hapus</button></td>') + '</tr>';
            }).join('') + (res.satuan ? '<tr>' + sel('Kode sekali pakai', res.satuan, res.satuan.jumlah) + (CAN_MANAGE ? '<td class="align-middle pl-4">-</td>' : '') + '</tr>' : ''));
            var cetak = (res.satuan ? res.satuan.sisa : 0) + res.bersama.filter(function(k){ return k.sisa; }).length;
            $('#kode-cetak').toggle(cetak > 0 && !res.promo.berakhir).attr('href', '/marketing/promo/' + kodePromoId + '/kode/cetak').text('Cetak semua (' + cetak + ')');
            kodeTable.clear().rows.add(res.kode).draw(false);
        });
    }
    function openKode(id){
        kodePromoId = id;
        $('#kode-form').trigger('reset');
        $('#kode-error').text('');
        loadKode().done(function(){ $('#kodeModal').modal('show'); }).fail(function(){ Swal.fire('Kode tidak bisa dibuka', 'Coba lagi.', 'error'); });
    }
    $('#promo-table').on('click', '.btn-kode', function(){ openKode(list.row(this).id); });
    $('#kode-form').on('submit', function(e){
        e.preventDefault();
        var $btn = $(this).find('[type=submit]').prop('disabled', true);
        $('#kode-error').text('');
        $.post('/marketing/promo/' + kodePromoId + '/kode', $(this).serialize()).done(function(){
            $('#kode-jumlah, #kode-bersama-isi, #kode-kuota').val('');
            loadKode();
            list.saved();
        }).fail(function(xhr){
            var r = xhr.responseJSON || {};
            $('#kode-error').text(r.errors ? Object.values(r.errors)[0][0] : (r.message || 'Kode gagal dibuat.'));
        }).always(function(){ $btn.prop('disabled', false); });
    });
    $('#kode-hasil').on('click', '.btn-kode-kuota', function(){
        var d = $(this).closest('tr').data();
        Swal.fire({
            title: 'Kuota kode ' + d.kode, input: 'number', inputValue: d.kuota, inputAttributes: {'aria-label': 'Kuota pasien'},
            showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal', reverseButtons: true, showLoaderOnConfirm: true,
            preConfirm: function(v){
                return $.ajax({url: '/marketing/promo-kode/' + d.id, method: 'PUT', data: {kuota: v}}).then(function(){ return true; }, function(xhr){
                    Swal.showValidationMessage(W.errorMessage(xhr, 'Kuota gagal disimpan.'));
                    return $.Deferred().resolve(false);
                });
            }
        }).then(function(r){
            if (r.value !== true) return;
            loadKode();
            list.saved();
            W.toast('Kuota disimpan');
        });
    });
    $('#kodeModal').on('click', '.btn-kode-hapus', function(){
        var id = $(this).data('id'), kode = $(this).data('kode');
        Swal.fire({
            title: 'Hapus kode ' + kode + '?', text: 'Voucher yang sudah dibagikan dengan kode ini tidak bisa dipakai lagi.',
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', cancelButtonColor: '#6c757d', reverseButtons: true
        }).then(function(r){
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({url: '/marketing/promo-kode/' + id, method: 'DELETE'}).done(function(){
                loadKode();
                list.saved();
            }).fail(function(xhr){ Swal.fire('Tidak bisa dihapus', (xhr.responseJSON && xhr.responseJSON.message) || 'Kode gagal dihapus.', 'error'); });
        });
    });

    // edit
    $('#promo-table').on('click', '.btn-edit', function(){ openEdit(list.row(this).id); });
    function openEdit(id){
        $.ajax({
            url: '/marketing/promo/'+id,
            method: 'GET',
            success: function(res){
                $('#promo-form')[0].reset();
                $('#promo-error').text('');
                $('#promo-id').val(res.id);
                $('#cara-kode').prop('checked', res.cara_pakai === 'kode');
                $('#cara-otomatis').prop('checked', res.cara_pakai !== 'kode');
                // more codes are made from the Kode button
                $('#blok-kode .blok-kode-baru').hide();
                gambarTersimpan = res.voucher_image_url;
                tampilGambar(gambarTersimpan);
                aturCaraPakai();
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
                            +'<td>' + (CAN_MANAGE ? '<button type="button" class="btn btn-sm btn-danger remove-item" title="Hapus item" aria-label="Hapus item"><i class="fas fa-times"></i></button>' : '') + '</td>'
                            +'</tr>';
                        $('#items-table tbody').append(row);
                    });
                }
                updateItemsJson();
                $('#promo-judul').text(CAN_MANAGE ? 'Edit Promo' : 'Detail Promo');
                if (!CAN_MANAGE) $('#promo-form').find('input, select, textarea').prop('disabled', true);
                $('#promoModal').modal('show');
            },
            error: function(){
                Swal.fire('Promo tidak bisa dibuka', 'Coba lagi.', 'error');
            }
        });
    }
    // ?edit=ID (from a campaign or the timeline)
    (function () {
        var id = parseInt(new URLSearchParams(window.location.search).get('edit'), 10);
        if (id && T.isActive('promo')) openEdit(id);
    })();

    // delete
    $('#promo-table').on('click', '.btn-delete', function(){
        var r = list.row(this), id = r.id, nama = r.name, campaign = r.campaign && r.campaign.nama;
        Swal.fire({
            title: 'Hapus promo?',
            text: '"' + nama + '" akan dihapus.' + (campaign ? ' Promo ini ada di campaign "' + campaign + '" dan akan dikeluarkan dari sana, termasuk rencana biayanya.' : ''),
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', cancelButtonColor: '#6c757d', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({url: '/marketing/promo/'+id, method: 'DELETE', success: function(){
                list.saved();
                W.toast('Promo dihapus');
            }, error: function(xhr){ Swal.fire('Tidak bisa dihapus', (xhr.responseJSON && xhr.responseJSON.message) || 'Promo gagal dihapus.', 'error'); }});
        });
    });

    // initialize select2 for item-select depending on type
    function initItemSelect(type){
        // Only destroy if Select2 is already initialized to avoid console errors
        if ($('#item-select').data('select2')) {
            $('#item-select').select2('destroy');
        }
        $('#item-select').select2({
            placeholder: 'Cari item...',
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
        if (!sel) { alert('Pilih itemnya dulu'); return; }
        var itemId = sel.id;
        var itemName = sel.text || sel.name || itemId;
        var basePrice = resolveSelectedItemBasePrice(type, sel);
        var discountType = $('#item-discount-type').val() || 'percent';
        var disc = parseFloat($('#item-discount').val()) || 0;
        if (disc <= 0) { alert('Isi diskonnya dulu'); $('#item-discount').focus(); return; }
        if (discountType === 'percent' && disc > 100) { alert('Diskon persen tidak boleh lebih dari 100'); return; }
        var currentPromoId = $('#promo-id').val() || '';

        $.ajax({
            url: '{{ route('marketing.promo.check-item-conflict') }}',
            method: 'GET',
            data: {
                item_type: type,
                item_id: itemId,
                promo_id: currentPromoId,
                cara_pakai: $('input[name=cara_pakai]:checked').val() || 'otomatis'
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
                $('#promo-error').text('');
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
