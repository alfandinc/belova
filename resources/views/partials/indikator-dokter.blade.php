{{-- Warning icon before the patient's name (Rawat Jalan, Billing, E-Resep Farmasi): the visit is done but the dokter
     still has to fill the rekam medis / biaya konsultasi. text = Visitation::kurangDariDokterSql(), '' = no icon. --}}
<style>
.belova-kurang-dokter { display: inline-flex; align-items: center; justify-content: center; flex: none; width: 20px; height: 20px; margin-right: 6px; border-radius: 50%; background: #f59e0b; color: #fff; font-size: 11px; cursor: help; }
</style>
<script>
window.belovaKurangDokter = function (text) {
    if (!text) return '';
    var title = $('<div>').text('Dokter belum mengisi ' + text).html().replace(/"/g, '&quot;');
    return '<span class="belova-kurang-dokter" role="img" title="' + title + '" aria-label="' + title + '"><i class="fas fa-file-medical"></i></span>';
};
</script>
