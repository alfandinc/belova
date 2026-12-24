{{-- Fields of new codes, in the promo form ($p = promo) and the code window ($p = kode). Only the fields of the chosen jenis are sent. --}}
<div class="form-row js-kode-fields">
    <div class="form-group col-12 {{ $wide ?? false ? 'col-md-4' : '' }}">
        <label for="{{ $p }}-jenis">Jenis kode</label>
        <select name="jenis_kode" id="{{ $p }}-jenis" class="form-control js-jenis-kode">
            <option value="satuan">Sekali pakai, tiap pasien kodenya sendiri</option>
            <option value="bersama">Bersama, satu kode untuk banyak pasien</option>
        </select>
    </div>
    <div class="form-group col-7 {{ $wide ?? false ? 'col-md-3' : '' }}" data-jenis="satuan">
        <label for="{{ $p }}-jumlah">Jumlah kode dibuat</label>
        <input type="number" name="jumlah_kode" id="{{ $p }}-jumlah" class="form-control" min="1" max="500" placeholder="Maks. 500">
    </div>
    <div class="form-group col-5 {{ $wide ?? false ? 'col-md-2' : '' }}" data-jenis="satuan">
        <label for="{{ $p }}-awalan">Awalan kode</label>
        <input type="text" name="awalan_kode" id="{{ $p }}-awalan" class="form-control text-uppercase" maxlength="10" placeholder="Opsional">
    </div>
    <div class="form-group col-7 {{ $wide ?? false ? 'col-md-3' : '' }}" data-jenis="bersama">
        <label for="{{ $p }}-bersama-isi">Kode</label>
        <input type="text" name="kode_bersama" id="{{ $p }}-bersama-isi" class="form-control text-uppercase" maxlength="20" placeholder="mis. GLOW50">
    </div>
    <div class="form-group col-5 {{ $wide ?? false ? 'col-md-2' : '' }}" data-jenis="bersama">
        <label for="{{ $p }}-kuota">Kuota pasien</label>
        <input type="number" name="kuota" id="{{ $p }}-kuota" class="form-control" min="1" max="100000" placeholder="mis. 100">
    </div>
    @if($tombol ?? false)
    <div class="form-group col-12 col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary">Buat kode</button></div>
    @endif
    <div class="col-12" data-jenis="bersama"><small class="text-muted d-block mb-2">Tiap pasien hanya bisa memakai kode bersama 1 kali di promo ini.</small></div>
</div>
