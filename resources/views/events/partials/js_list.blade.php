$(function () {
    const T = window.RencanaTabs, W = window.MkWf, esc = W.esc;
    const baseUrl = @json(url('events'));
    const storageUrl = @json(asset('storage'));

    $('#promo_ids').select2({
        width: '100%',
        placeholder: 'Pilih promo terkait',
        closeOnSelect: false,
        dropdownParent: $('#eventModal')
    });

    // promos to choose from; keeps what is selected (also a promo that has ended, else saving would drop it)
    function promoOptions(promos) {
        const $s = $('#promo_ids');
        promos.forEach(function (p) {
            if (!$s.find('option').filter(function () { return this.value === String(p.id); }).length) $s.append(new Option(p.name, p.id));
        });
    }

    function toDatetimeLocal(value) {
        return value ? moment(value).format('YYYY-MM-DDTHH:mm') : '';
    }

    function resetForm() {
        $('#event-form')[0].reset();
        $('#event-id').val('');
        $('#promo_ids').val([]).trigger('change');
        $('#eventModal .custom-file-label').text('Pilih file');
    }

    const link = function (file, label) { return file ? `<div><a href="${storageUrl}/${esc(file)}" target="_blank" rel="noopener">${label}</a></div>` : ''; };
    const list = T.table('event', {
        noun: 'event', title: 'Event', url: baseUrl + '/data',
        status: [['aktif', 'Aktif', 'green'], ['selesai', 'Selesai', 'indigo']],
        row: function (r) {
            const a = moment(r.tanggal_mulai), b = r.tanggal_selesai && moment(r.tanggal_selesai);
            return {
                unit: r.unit, nama: r.nama_event, sub: r.kode_event, tip: r.deskripsi_event, href: `${baseUrl}/${r.id}`,
                start: a.format('YYYY-MM-DD'), end: (b || a).format('YYYY-MM-DD'), ket: a.format('HH.mm') + (b ? ' – ' + b.format('HH.mm') : ''),
                status: String(r.status || '').toLowerCase() === 'selesai' ? 'selesai' : 'aktif'
            };
        },
        columns: [
            T.col('Campaign', function (r) { return r.campaign ? T.campaigns([r.campaign]) : ''; }, function (r) { return r.campaign ? r.campaign.nama : ''; }, { className: 'pk-cg-cell' }),
            T.col('Promo', function (r) { return (r.promos || []).map(function (p) { return `<div>${esc(p.name || '-')}</div>`; }).join(''); }, function (r) { return (r.promos || []).map(function (p) { return p.name; }).join(' '); }, { orderable: false }),
            T.col('Lokasi', function (r) { return esc(r.lokasi || ''); }, function (r) { return r.lokasi || ''; }),
            T.col('Pasien', function (r) { return String(Number(r.patients_count || 0)); }, function (r) { return Number(r.patients_count || 0); }, { className: 'num', searchable: false }),
            T.col('Dokumen', function (r) { return link(r.dokumen_proposal, 'Proposal') + link(r.dokumen_laporan, 'Laporan'); })
        ],
        actions: function (r) { return [['Detail', 'btn-primary', `${baseUrl}/${r.id}`], ['Edit', 'btn-info', '.btn-edit'], ['Hapus', 'btn-danger', '.btn-delete']]; },
        loaded: function (r) { promoOptions(r.promos || []); }
    });

    $('#btn-add-event').on('click', function () {
        resetForm();
        const unit = T.unit(), klinik = unit && (T.brand(unit).title || '');
        if (klinik) $('#klinik_id option').filter(function () { return $(this).text() === klinik; }).prop('selected', true);
        $('#eventModalTitle').text('Tambah Event');
        $('#eventModal').modal('show');
    });

    // ?new=1&tanggal=YYYY-MM-DD (from the timeline): open the add form with the start date filled
    (function () {
        const q = new URLSearchParams(window.location.search);
        if (!T.isActive('event') || q.get('new') !== '1') return;
        $('#btn-add-event').trigger('click');
        const tgl = q.get('tanggal') || '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(tgl)) $('#tanggal_mulai').val(tgl + 'T08:00');
    })();

    $(document).on('change', '.event-file-input', function () {
        const fileName = ($(this).val() || '').split('\\').pop();
        $(this).next('.custom-file-label').text(fileName || 'Pilih file');
    });

    $('#events-table').on('click', '.btn-edit', function () {
        const id = list.row(this).id;
        resetForm();
        $.get(`${baseUrl}/${id}/edit-data`).done(function (response) {
            const item = response.item;
            $('#event-id').val(item.id);
            $('#kode_event').val(item.kode_event);
            $('#nama_event').val(item.nama_event);
            $('#deskripsi_event').val(item.deskripsi_event);
            $('#tanggal_mulai').val(toDatetimeLocal(item.tanggal_mulai));
            $('#tanggal_selesai').val(toDatetimeLocal(item.tanggal_selesai));
            $('#klinik_id').val(item.klinik_id);
            $('#lokasi').val(item.lokasi);
            $('#target_market').val(item.target_market);
            $('#status').val(item.status);
            promoOptions(item.promos || []);
            $('#promo_ids').val((item.promos || []).map(function (promo) { return String(promo.id); })).trigger('change');
            $('#eventModalTitle').text('Edit Event');
            $('#eventModal').modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Event tidak bisa dibuka.'), 'error'); });
    });

    $('#event-form').on('submit', function (e) {
        e.preventDefault();
        const id = $('#event-id').val();
        const formData = new FormData(this);
            if (id) formData.append('_method', 'PUT');

        $.ajax({
            url: id ? `${baseUrl}/${id}` : baseUrl,
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (res) {
                $('#eventModal').modal('hide');
                const klinik = $('#klinik_id option:selected').text();
                list.saved(res.item.tanggal_mulai, res.item.tanggal_selesai || res.item.tanggal_mulai, T.unitOfKlinik(klinik));
                W.toast('Event disimpan');
            },
            error: function (xhr) {
                const errors = xhr.responseJSON && xhr.responseJSON.errors;
                const text = errors ? Object.values(errors).flat().join('\n') : ((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan event');
                Swal.fire({ icon: 'error', title: 'Error', text: text });
            }
        });
    });

    $('#events-table').on('click', '.btn-delete', function () {
        const event = list.row(this), id = event.id;
        Swal.fire({
            title: 'Hapus event?',
            text: (event.campaign ? `Event ini ada di campaign "${event.campaign.nama}" dan akan dikeluarkan dari sana, termasuk rencana biayanya. ` : '') + 'Data yang dihapus tidak bisa dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!(result.isConfirmed || result.value)) return;
            $.ajax({
                url: `${baseUrl}/${id}`,
                method: 'POST',
                data: { _method: 'DELETE' },
                success: function () {
                    list.saved();
                    W.toast('Event dihapus');
                },
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus event' });
                }
            });
        });
    });
});
