<script>
/* Shared by the accounting pages: money, dates, requests. */
window.AK = (function () {
    var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var STATUS = { draf: 'secondary', menunggu: 'warning', disetujui: 'success', ditolak: 'danger' };

    function esc(s) { return $('<div>').text(s === null || s === undefined ? '' : String(s)).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function tanggal(iso) { if (!iso) return ''; var p = iso.slice(0, 10).split('-'); return p[2] + ' ' + BULAN[+p[1] - 1] + ' ' + p[0]; }

    /* Money in whole cents. "1.500.000", "1.500.000,50", "1500000.50" and "1,500,000.50" are understood; null = not a number */
    function sen(teks) {
        var t = String(teks === null || teks === undefined ? '' : teks).replace(/^\s*Rp\.?/i, '').replace(/\s/g, '');
        if (t === '') return 0;
        var m;
        if ((m = t.match(/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,2}))?$/))) return gabung(m[1].replace(/\./g, ''), m[2]);
        if ((m = t.match(/^(\d{1,3}(?:,\d{3})+|\d+)\.(\d{1,2})$/))) return gabung(m[1].replace(/,/g, ''), m[2]);
        if ((m = t.match(/^\d{1,3}(?:,\d{3}){2,}$/))) return gabung(t.replace(/,/g, ''));
        return null;
    }
    function gabung(rupiah, s) { return rupiah.length > 12 ? null : parseInt(rupiah, 10) * 100 + parseInt(((s || '') + '00').slice(0, 2), 10); }
    function uang(s) { // cents -> 1.500.000,50
        var a = Math.abs(s), r = Math.floor(a / 100).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'), k = a % 100;
        return (s < 0 ? '-' : '') + r + (k ? ',' + ('0' + k).slice(-2) : '');
    }
    function kirimUang(s) { return Math.floor(s / 100) + '.' + ('0' + (s % 100)).slice(-2); }
    function dariServer(v) { return v === null || v === undefined || v === '' ? 0 : Math.round(parseFloat(v) * 100); }

    $(document).on('blur', '.ak-uang', function () {
        var s = sen(this.value);
        $(this).toggleClass('is-invalid', s === null);
        if (s !== null) this.value = s ? uang(s) : '';
    });

    function pesanGagal(xhr) {
        var r = xhr.responseJSON || {};
        if (xhr.status === 403) return 'Anda tidak punya akses untuk ini.';
        if (xhr.status === 419) return 'Sesi habis. Muat ulang halaman lalu coba lagi.';
        if (xhr.status === 404) return 'Data tidak ditemukan. Mungkin sudah dihapus; muat ulang halaman.';
        if (r.errors) return $.map(r.errors, function (v) { return v; }).join('\n');
        return xhr.status === 0 ? 'Tidak tersambung ke server.' : 'Terjadi kesalahan di server.';
    }
    /* JSON request; FormData goes as it is (file upload). Errors go into $kotak when given (a form), otherwise into a dialog. */
    function kirim(method, url, data, $kotak) {
        if ($kotak) $kotak.addClass('d-none');
        var berkas = data instanceof FormData;
        return $.ajax({
            url: url, method: method, contentType: berkas ? false : 'application/json', processData: false, dataType: 'json', data: data === undefined || berkas ? data : JSON.stringify(data),
            headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') }
        }).fail(function (xhr) {
            var p = pesanGagal(xhr);
            if ($kotak) { $kotak.text(p).removeClass('d-none'); if ($kotak[0].scrollIntoView) $kotak[0].scrollIntoView({ block: 'nearest' }); }
            else Swal.fire({ icon: 'error', title: 'Tidak bisa', html: '<div class="ak-pesan">' + esc(p) + '</div>' });
        });
    }
    function beres(pesan) { Swal.fire({ icon: 'success', title: pesan, timer: 1800, showConfirmButton: false }); }
    function tanya(judul, teks, tombol, opsi) {
        return Swal.fire($.extend({ title: judul, html: '<div class="ak-pesan">' + esc(teks || '') + '</div>', icon: 'question', showCancelButton: true, confirmButtonText: tombol, cancelButtonText: 'Batal' }, opsi || {}));
    }
    function tanyaAlasan(judul, teks, tombol) {
        return tanya(judul, teks, tombol, { icon: undefined, input: 'textarea', inputPlaceholder: 'Alasan (wajib)', inputValidator: function (v) { return !v || !v.trim() ? 'Alasan wajib diisi.' : null; } });
    }
    function status(kode, label) { return '<span class="badge badge-soft-' + STATUS[kode] + '">' + esc(label) + '</span>'; }
    /* Keep the button off while its request runs: one click, one journal. */
    function kunci($btn, janji) { $btn.prop('disabled', true); return janji.always(function () { $btn.prop('disabled', false); }); }

    return { esc: esc, tanggal: tanggal, sen: sen, uang: uang, kirimUang: kirimUang, dariServer: dariServer, kirim: kirim, beres: beres, tanya: tanya, tanyaAlasan: tanyaAlasan, status: status, kunci: kunci };
})();
</script>
