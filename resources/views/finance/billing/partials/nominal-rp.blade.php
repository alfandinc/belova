{{-- Rupiah input helper (piutang payment, ongkir, Edit Invoice, Tambah Item); safe to include more than once --}}
<script>
    // Whole rupiah with thousand dots: in a number field "92.000" was read as Rp 92
    window.nominalRp = window.nominalRp || {
        parse: function (v) { return typeof v === 'number' ? v : Number(String(v || '').replace(/,.*$/, '').replace(/\D/g, '')) || 0; },
        format: function (n) { return Number(n) > 0 ? Math.ceil(Number(n) - 0.005).toLocaleString('id-ID') : ''; }
    };
    if (!window.nominalRp.siap) {
        window.nominalRp.siap = true;
        // capture: formatted before the page's own input handler reads it
        document.addEventListener('input', function (e) {
            if (e.target && e.target.id === 'piutang_amount') e.target.value = nominalRp.format(nominalRp.parse(e.target.value));
        }, true);
        // The other rupiah fields are number fields: a typed or pasted thousand dot would make 150.000 into 150
        var kolomRp = '#shipping_fee, .aei-price, .til-harga, #til-paid';
        document.addEventListener('keydown', function (e) {
            if ((e.key === '.' || e.key === ',') && e.target.matches && e.target.matches(kolomRp)) e.preventDefault();
        }, true);
        document.addEventListener('paste', function (e) {
            if (!e.target.matches || !e.target.matches(kolomRp)) return;
            e.preventDefault();
            e.target.value = nominalRp.parse(e.clipboardData.getData('text')) || '';
            e.target.dispatchEvent(new Event('input', { bubbles: true }));
            e.target.dispatchEvent(new Event('change', { bubbles: true }));
        }, true);
    }
</script>
