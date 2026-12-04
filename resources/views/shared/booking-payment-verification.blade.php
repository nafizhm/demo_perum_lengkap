<div class="form-group row">
    <label for="id_metode_bayar" class="col-sm-4 col-form-label">Metode Bayar</label>
    <div class="col-sm-8">
        <select class="form-control select-metode-bayar" name="id_metode_bayar" id="id_metode_bayar">
            <option value=""></option>
            @foreach ($metodeBayarList as $item)
                <option value="{{ $item->id }}" @selected(old('id_metode_bayar', $data->id_metode_bayar) == $item->id)>{{ $item->jenis_bayar }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="form-group row" id="payment-bank-row">
    <label for="id_bank" class="col-sm-4 col-form-label">Rekening Pembayaran</label>
    <div class="col-sm-8">
        <select class="form-control select-bank" name="id_bank" id="id_bank">
            <option value=""></option>
        </select>
        <small id="payment-account-number" class="text-muted d-block mt-1"></small>
    </div>
</div>
<div class="form-group row" id="payment-cash-row" hidden>
    <label class="col-sm-4 col-form-label">Rekening Pembayaran</label>
    <div class="col-sm-8"><input type="text" class="form-control" value="Petty Cash" readonly aria-label="Rekening cash otomatis Petty Cash"><small class="text-muted">Pembayaran cash otomatis masuk ke Petty Cash.</small></div>
</div>
