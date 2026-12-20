@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Shop: '.$site->name)
@section('heading', 'Shop')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.orders', $site) }}">Orders</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.store-setup.edit', $site) }}">Store settings</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.studio', ['site' => $site->id]) }}">Marketing Studio</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Products ({{ $products->count() }})</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th></th><th>Product</th><th>Price</th><th>Stock</th><th>Category</th><th>On?</th><th></th></tr></thead>
                <tbody>
                @forelse ($products as $p)
                    <tr data-product-row="{{ $p->id }}">
                        <td style="width:56px">@if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px">@endif</td>
                        <td>
                            <form method="POST" action="{{ route('app.sites.products.update', [$site, $p]) }}" class="row g-1 align-items-center">
                                @csrf @method('PUT')
                                <input type="hidden" name="price" value="{{ $p->price_minor / 100 }}">
                                <div class="col-md-3"><input class="form-control form-control-sm" name="name" value="{{ $p->name }}" maxlength="190"></div>
                                <div class="col-md-3"><input class="form-control form-control-sm" name="description" value="{{ $p->description }}" maxlength="2000" placeholder="Short description"></div>
                                <div class="col-md-1"><input class="form-control form-control-sm" name="sku" value="{{ $p->sku }}" maxlength="60" placeholder="SKU"></div>
                                <div class="col-md-2"><select class="form-select form-select-sm" name="category_id"><option value="">- none -</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($p->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                                <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="stock" value="{{ $p->stock }}" placeholder="unlimited"></div>
                                <div class="col-md-1 form-check ps-3 ms-1"><input class="form-check-input" type="checkbox" name="active" value="1" @checked($p->active)><input type="hidden" name="is_digital" value="{{ $p->is_digital ? 1 : 0 }}"><label class="form-check-label small">On</label></div>
                                <div class="col-md-1"><button class="btn btn-sm btn-outline-primary" type="submit">Save</button></div>
                            </form>
                        </td>
                        <td class="text-nowrap">{{ $symbol }}{{ number_format($p->price_minor / 100, 2) }}</td>
                        <td>{{ $p->stock === null ? 'unlimited' : $p->stock }}</td>
                        <td>{{ $p->category?->name }}</td>
                        <td>{{ $p->active ? 'yes' : 'hidden' }}</td>
                        <td class="text-nowrap">
                            <form method="POST" action="{{ route('app.sites.products.destroy', [$site, $p]) }}" onsubmit="return confirm('Delete {{ $p->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                        </td>
                    </tr>
                    <tr><td colspan="7" class="border-top-0" style="padding-top:0">
                        <button class="btn btn-sm btn-link text-decoration-none px-0" type="button" data-var-toggle="{{ $p->id }}">Pictures, options and variants ({{ $p->variants->count() }})</button>
                        <div class="p-2 mb-2 d-none" data-var-panel="{{ $p->id }}" style="background:var(--bs-tertiary-bg);border-radius:8px">
                            <form method="POST" action="{{ route('app.sites.products.update', [$site, $p]) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $p->name }}">
                                <input type="hidden" name="price" value="{{ $p->price_minor / 100 }}">
                                <input type="hidden" name="active" value="{{ $p->active ? 1 : 0 }}">
                                <input type="hidden" name="is_digital" value="{{ $p->is_digital ? 1 : 0 }}">
                                @if ($p->description !== null)<input type="hidden" name="description" value="{{ $p->description }}">@endif
                                @if ($p->category_id)<input type="hidden" name="category_id" value="{{ $p->category_id }}">@endif
                                @if ($p->stock !== null)<input type="hidden" name="stock" value="{{ $p->stock }}">@endif
                                @if ($p->sku)<input type="hidden" name="sku" value="{{ $p->sku }}">@endif
                                <input type="hidden" name="gallery_sent" value="1">
                                <div class="mb-3 pb-3 border-bottom">
                                    <x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" :value="array_merge((array) ($p->images ?? []), (array) ($p->videos ?? []))" button="Choose or upload" hint="The first picture is the main one. You can add up to 8 pictures and 4 videos." />
                                    @if ($p->is_digital)
                                        <x-asset-field name="download_media_key" label="File buyers download after paying" kinds="file" :value="$p->download_media_key" button="Choose or upload the file" hint="PDF, ZIP, ebook, audio, video and more." />
                                    @endif
                                </div>
                                <p class="small text-body-secondary mb-2">Each option is its own buyable version with its own price difference and stock (the price difference can be negative for a discount). Buyers pick one at checkout.</p>
                                <div class="var-rows row g-2 align-items-center">
                                    @forelse ($p->variants as $i => $v)
                                        <div class="col-12 row g-1 align-items-center variant-row">
                                            <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v->id }}">
                                            <div class="col-md-4"><input class="form-control form-control-sm" name="variants[{{ $i }}][name]" value="{{ $v->name }}" maxlength="190" placeholder="Large / Blue" required></div>
                                            <div class="col-md-2"><input class="form-control form-control-sm" name="variants[{{ $i }}][sku]" value="{{ $v->sku }}" maxlength="60" placeholder="SKU"></div>
                                            <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="variants[{{ $i }}][delta]" value="{{ $v->price_delta_minor / 100 }}" placeholder="+/- price"></div>
                                            <div class="col-md-2"><input class="form-control form-control-sm" type="number" min="0" name="variants[{{ $i }}][stock]" value="{{ $v->stock }}" placeholder="unlimited"></div>
                                            <div class="col-md-2 form-check ps-3 ms-1">
                                                <input type="hidden" name="variants[{{ $i }}][active]" value="0">
                                                <input class="form-check-input" type="checkbox" name="variants[{{ $i }}][active]" value="1" @checked($v->active)><label class="form-check-label small">On</label>
                                            </div>
                                            <div class="col-12"><button class="btn btn-sm btn-outline-danger" type="button" data-var-remove>Remove this option</button></div>
                                        </div>
                                    @empty
                                        <div class="col-12 text-body-secondary small">No options yet.</div>
                                    @endforelse
                                    <div class="col-12 row g-1 align-items-center variant-row d-none" data-var-template>
                                        <input type="hidden" name="variants[__i__][id]">
                                        <div class="col-md-4"><input class="form-control form-control-sm" name="variants[__i__][name]" maxlength="190" placeholder="Large / Blue" required></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" name="variants[__i__][sku]" maxlength="60" placeholder="SKU"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="variants[__i__][delta]" placeholder="+/- price"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" type="number" min="0" name="variants[__i__][stock]" placeholder="unlimited"></div>
                                        <div class="col-md-2 form-check ps-3 ms-1">
                                            <input type="hidden" name="variants[__i__][active]" value="0">
                                            <input class="form-check-input" type="checkbox" name="variants[__i__][active]" value="1" checked><label class="form-check-label small">On</label>
                                        </div>
                                        <div class="col-12"><button class="btn btn-sm btn-outline-danger" type="button" data-var-remove>Remove this option</button></div>
                                    </div>
                                </div>
                                <div class="mt-2"><button class="btn btn-sm btn-outline-secondary" type="button" data-var-add>Add an option</button> <button class="btn btn-sm btn-primary" type="submit">Save options</button></div>
                            </form>
                        </div>
                    </td></tr>
                @empty
                    <tr><td colspan="7" class="text-body-secondary">No products yet. Add one below or use the AI importer.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Add a product</h2>
        <form method="POST" action="{{ route('app.sites.products.store', $site) }}" class="row g-3" enctype="multipart/form-data">
            @csrf
            <div class="col-12 col-md-4"><x-field name="name" label="Name" required /></div>
            <div class="col-12 col-md-4"><x-field name="price" label="Price ({{ $currency }})" type="number" step="0.01" required /></div>
            <div class="col-12 col-md-4">
                <div class="mb-3"><label class="form-label" for="f-cat">Category</label>
                    <select id="f-cat" class="form-select" name="category_id"><option value="">- none -</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            </div>
            <div class="col-12 col-md-3"><x-field name="compare_at" label="Was-price (optional)" type="number" step="0.01" /></div>
            <div class="col-12 col-md-3"><x-field name="stock" label="Stock (empty = unlimited)" type="number" /></div>
            <div class="col-12">
                <input type="hidden" name="gallery_sent" value="1">
                <x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" button="Choose or upload" hint="Pick from your assets or upload new ones. The first picture is the main one (up to 8 pictures and 4 videos)." />
            </div>
            <div class="col-12"><label class="form-label d-block">Description</label><textarea class="form-control" name="description" rows="2" maxlength="4000"></textarea></div>
            <div class="col-12 col-md-4">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_digital" value="1" id="f-dig"><label class="form-check-label" for="f-dig">Digital product (protected download)</label></div>
            </div>
            <div class="col-12 col-md-4">
                <x-asset-field name="download_media_key" label="Download file (digital products)" kinds="file" button="Choose or upload the file" hint="Upload the file buyers get after paying." />
            </div>
            <div class="col-12 col-md-4 d-flex align-items-end gap-3">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="active" value="1" id="f-on" checked><label class="form-check-label" for="f-on">Visible in shop</label></div>
                <button class="btn btn-primary" type="submit">Add product</button>
            </div>
        </form>
    </div>
</div>

@if ($importerOn && $aiReady)
<div class="card mb-3 border-0" style="border-left:4px solid var(--pz-coral,#ff6b5b)!important">
    <div class="card-body">
        <h2 class="h5"><x-icon name="sparkles" /> AI catalog importer</h2>
        <p class="text-body-secondary small">Paste an Instagram/TikTok caption or price list, or upload up to 8 product photos. The AI writes names, prices and one-line descriptions; you review everything before it lands in the shop ({{ $credits = \App\Services\Ai\CreditLedger::state(auth('web')->user())['remaining'] }} AI credits left this month; 1 per import).</p>
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <textarea class="form-control" id="imp-text" rows="6" placeholder="Example:&#10;Ankara gown - #22,000&#10;Two-piece set - #18,500&#10;Kaftan - #14,000"></textarea>
                <input type="file" id="imp-photos" class="form-control mt-2" accept="image/jpeg,image/png,image/webp" multiple>
                <button class="btn btn-primary mt-2" type="button" id="imp-btn"><x-icon name="sparkles" /> Read with AI</button>
                <div class="small text-danger mt-2 d-none" id="imp-error"></div>
            </div>
            <div class="col-12 col-lg-6">
                <div id="imp-preview" class="small text-body-secondary">The AI's reading appears here for you to edit.</div>
                <button class="btn btn-success mt-2 d-none" type="button" id="imp-confirm">Import selected</button>
            </div>
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-body">
        <h2 class="h5">Categories</h2>
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($categories as $c)<span class="badge bg-light text-dark">{{ $c->name }}</span>@endforeach
            @if ($categories->isEmpty())<span class="text-body-secondary small">No categories yet (optional).</span>@endif
        </div>
        <form method="POST" action="{{ route('app.sites.categories.store', $site) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-8 col-md-4"><input class="form-control" name="name" maxlength="120" placeholder="New category name" required></div>
            <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Add</button></div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // Variants editor: toggle panels, add rows from the template, remove rows.
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-var-toggle]');
        if (t) {
            var panel = document.querySelector('[data-var-panel="' + t.getAttribute('data-var-toggle') + '"]');
            if (panel) panel.classList.toggle('d-none');
            return;
        }
        var add = e.target.closest('[data-var-add]');
        if (add) {
            var wrap = add.closest('[data-var-panel]');
            var tpl = wrap.querySelector('[data-var-template]');
            var next = wrap.querySelectorAll('.variant-row:not([data-var-template])').length;
            var row = tpl.cloneNode(true);
            row.removeAttribute('data-var-template');
            row.innerHTML = row.innerHTML.replace(/__i__/g, String(next));
            wrap.querySelector('.var-rows').appendChild(row);
            return;
        }
        var rm = e.target.closest('[data-var-remove]');
        if (rm) { rm.closest('.variant-row').remove(); }
    });
})();
</script>
<script>
(function () {
    var btn = document.getElementById('imp-btn');
    if (! btn) return;
    var err = document.getElementById('imp-error'), preview = document.getElementById('imp-preview'), confirmBtn = document.getElementById('imp-confirm');
    var rows = [];

    btn.addEventListener('click', function () {
        err.classList.add('d-none');
        btn.disabled = true; btn.textContent = 'Reading...';
        var photos = [];
        var files = document.getElementById('imp-photos').files;
        var pending = 0, done = 0;
        var finish = function () {
            fetch('{{ route('app.sites.import.preview', $site) }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
                body: JSON.stringify({text: document.getElementById('imp-text').value, images: photos})
            }).then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); }).then(function (r) {
                if (! r.ok) throw new Error(r.j.message || 'Import failed.');
                rows = r.j.items || [];
                render();
            }).catch(function (ex) {
                err.textContent = ex.message; err.classList.remove('d-none');
            }).then(function () { btn.disabled = false; btn.innerHTML = 'Read with AI'; });
        };
        if (files.length) {
            pending = files.length;
            Array.prototype.forEach.call(files, function (f) {
                if (f.size > 1.5 * 1024 * 1024) { pending--; done++; if (pending === done) finish(); return; }
                var fr = new FileReader();
                fr.onload = function () { photos.push(fr.result); done++; if (pending === done) finish(); };
                fr.readAsDataURL(f);
            });
            if (! photos.length && pending === 0) finish();
        } else { finish(); }
    });

    function render() {
        if (! rows.length) { preview.textContent = 'Nothing found.'; confirmBtn.classList.add('d-none'); return; }
        preview.innerHTML = '';
        rows.forEach(function (row, i) {
            var div = document.createElement('div');
            div.className = 'border rounded p-2 mb-2';
            div.innerHTML = '<input class="form-control form-control-sm mb-1" data-k="name" value="' + (row.name || '').replace(/"/g, '&quot;') + '">'
                + '<div class="row g-1"><div class="col-4"><input class="form-control form-control-sm" data-k="price" value="' + (row.price || '') + '" placeholder="price"></div>'
                + '<div class="col-8"><input class="form-control form-control-sm" data-k="description" value="' + (row.description || '').replace(/"/g, '&quot;') + '" placeholder="description"></div></div>';
            preview.appendChild(div);
        });
        confirmBtn.classList.remove('d-none');
    }

    confirmBtn.addEventListener('click', function () {
        var payload = [];
        preview.querySelectorAll('.border').forEach(function (div) {
            payload.push({name: div.querySelector('[data-k="name"]').value, price: div.querySelector('[data-k="price"]').value, description: div.querySelector('[data-k="description"]').value});
        });
        confirmBtn.disabled = true;
        fetch('{{ route('app.sites.import.confirm', $site) }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
            body: JSON.stringify({items: payload})
        }).then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); }).then(function (r) {
            if (! r.ok) throw new Error(r.j.message || 'Import failed.');
            window.location.reload();
        }).catch(function (ex) {
            err.textContent = ex.message; err.classList.remove('d-none'); confirmBtn.disabled = false;
        });
    });
})();
</script>
@endpush
@endsection
