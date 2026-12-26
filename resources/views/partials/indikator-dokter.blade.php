{{-- The visit is done but the dokter still has to fill the rekam medis / biaya konsultasi: a warning icon before the
     patient's name (Rawat Jalan, E-Resep Farmasi), a red label with text next to the invoice number (Billing). text = Visitation::kurangDariDokterSql(), '' = no icon. --}}
<style>
.belova-kurang-dokter { display: inline-flex; align-items: center; justify-content: center; flex: none; width: 20px; height: 20px; margin-right: 6px; border-radius: 50%; background: #f59e0b; color: #fff; font-size: 11px; cursor: help; }
.belova-peringatan-dokter { display: inline-flex; align-items: center; flex: none; gap: 5px; margin-left: 8px; padding: 0 8px; border-radius: 5px; background: #dc2626; color: #fff; font-size: 11px; font-weight: 700; line-height: 20px; white-space: nowrap; cursor: help; }
</style>
<script>
window.belovaKurangDokter = function (text) {
    if (!text) return '';
    var title = $('<div>').text('Dokter belum mengisi ' + text).html().replace(/"/g, '&quot;');
    return '<span class="belova-kurang-dokter" role="img" title="' + title + '" aria-label="' + title + '"><i class="fas fa-file-medical"></i></span>';
};
window.belovaPeringatanDokter = function (text) {
    if (!text) return '';
    var rm = text.indexOf('rekam medis') !== -1, biaya = text.indexOf('biaya konsultasi') !== -1;
    var label = (rm && biaya ? 'RM & biaya konsul' : (rm ? 'Rekam medis' : 'Biaya konsul')) + ' belum diisi';
    return $('<span class="belova-peringatan-dokter"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>')
        .attr('title', 'Dokter belum mengisi ' + text).append(document.createTextNode(label))[0].outerHTML;
};
</script>
