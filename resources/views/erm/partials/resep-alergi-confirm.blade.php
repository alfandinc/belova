{{--
    resepAjax(options): $.ajax for saving resep. When the server answers that the patient is allergic to an obat (409 alergi_confirm)
    it asks first; "Tetap simpan" sends the same request again with abaikan_alergi=1. options.batal runs when the user cancels.
    options.complete waits for that answer, so the save button stays busy while the question is open.
--}}
<script>
    window.resepAjax = function (options) {
        const perluKonfirmasi = xhr => xhr.status === 409 && !!(xhr.responseJSON && xhr.responseJSON.alergi_confirm);

        return $.ajax(Object.assign({}, options, {
            error: function (xhr) {
                if (!perluKonfirmasi(xhr)) {
                    if (options.error) options.error.apply(this, arguments);
                    return;
                }
                const daftar = (xhr.responseJSON.obat || []).map(nama => '<li>' + $('<div>').text(nama).html() + '</li>').join('');
                Swal.fire({
                    icon: 'warning',
                    title: 'Pasien alergi obat ini',
                    html: '<div style="text-align:left">Pasien tercatat <strong>alergi</strong> terhadap kandungan obat berikut:<ul style="margin:6px 0 0 18px;">' + daftar + '</ul></div>',
                    showCancelButton: true,
                    confirmButtonText: 'Tetap simpan',
                    cancelButtonText: 'Batal',
                    focusCancel: true
                }).then(function (result) {
                    if (result.value) {
                        window.resepAjax(Object.assign({}, options, { data: Object.assign({}, options.data, { abaikan_alergi: 1 }) }));
                        return;
                    }
                    if (options.batal) options.batal();
                    if (options.complete) options.complete(xhr, 'abort');
                });
            },
            complete: function (xhr) {
                if (!perluKonfirmasi(xhr) && options.complete) options.complete.apply(this, arguments);
            }
        }));
    };
</script>
