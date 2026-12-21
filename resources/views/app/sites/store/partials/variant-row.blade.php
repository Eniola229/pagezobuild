<div class="col-12 row g-1 align-items-center variant-row">
    <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v?->id }}">
    <div class="col-md-4"><input class="form-control form-control-sm" name="variants[{{ $i }}][name]" value="{{ $v?->name }}" maxlength="190" placeholder="Large / Blue" required></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="variants[{{ $i }}][sku]" value="{{ $v?->sku }}" maxlength="60" placeholder="SKU"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="variants[{{ $i }}][delta]" value="{{ $v ? $v->price_delta_minor / 100 : '' }}" placeholder="+/- price"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" type="number" min="0" name="variants[{{ $i }}][stock]" value="{{ $v?->stock }}" placeholder="unlimited"></div>
    <div class="col-md-1 form-check">
        <input type="hidden" name="variants[{{ $i }}][active]" value="0">
        <input class="form-check-input" type="checkbox" name="variants[{{ $i }}][active]" value="1" @checked($v ? $v->active : true)><label class="form-check-label small">On</label>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-outline-danger" type="button" data-var-remove>Remove</button></div>
</div>