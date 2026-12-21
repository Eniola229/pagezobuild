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
        <h2 class="h5 mb-3">Products ({{ $products->count() }})</h2>

        @forelse ($products as $p)
            <div class="border rounded-4 mb-3" data-product-row="{{ $p->id }}">
                <div class="d-flex flex-wrap align-items-center gap-3 p-3">
                    @if ($p->imageUrl())
                        <img src="{{ $p->imageUrl() }}" alt="" class="rounded-3 border" style="width:72px;height:72px;object-fit:cover">
                    @else
                        <div class="rounded-3 border bg-body-tertiary" style="width:72px;height:72px"></div>
                    @endif

                    <div class="flex-grow-1" style="min-width:180px;flex-basis:0">
                        <div class="fw-semibold text-break">{{ $p->name }}</div>
                        <div class="small text-body-secondary">
                            {{ $p->category?->name ?? 'No category' }} &middot;
                            {{ $p->stock === null ? 'Unlimited stock' : $p->stock.' in stock' }} &middot;
                            {{ $p->variants->count() }} {{ \Illuminate\Support\Str::plural('option', $p->variants->count()) }}
                        </div>
                    </div>

                    <div class="fw-semibold text-nowrap">{{ $symbol }}{{ number_format($p->price_minor / 100, 2) }}</div>
                    <span class="badge rounded-pill {{ $p->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $p->active ? 'Visible' : 'Hidden' }}</span>

                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-var-toggle="{{ $p->id }}">Edit</button>
                        <form method="POST" action="{{ route('app.sites.products.destroy', [$site, $p]) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete '.$p->name.'?') }})">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </div>
                </div>

                <div class="d-none border-top p-3" data-var-panel="{{ $p->id }}">
                    <form method="POST" action="{{ route('app.sites.products.update', [$site, $p]) }}" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        <input type="hidden" name="gallery_sent" value="1">
                        <input type="hidden" name="variants_sent" value="1">

                        <h3 class="h6">Details</h3>
                        <div class="row g-3 mb-4">
                            <div class="col-md-8"><label class="form-label small">Name</label><input class="form-control" name="name" value="{{ $p->name }}" maxlength="190" required></div>
                            <div class="col-md-4"><label class="form-label small">SKU</label><input class="form-control" name="sku" value="{{ $p->sku }}" maxlength="60"></div>
                            <div class="col-md-3"><label class="form-label small">Price ({{ $currency }})</label><input class="form-control" type="number" step="0.01" min="0" name="price" value="{{ $p->price_minor / 100 }}" required></div>
                            <div class="col-md-3"><label class="form-label small">Was-price</label><input class="form-control" type="number" step="0.01" min="0" name="compare_at" value="{{ $p->compare_at_minor === null ? '' : $p->compare_at_minor / 100 }}"></div>
                            <div class="col-md-3"><label class="form-label small">Stock</label><input class="form-control" type="number" min="0" name="stock" value="{{ $p->stock }}" placeholder="Unlimited"></div>
                            <div class="col-md-3"><label class="form-label small">Category</label><select class="form-select" name="category_id"><option value="">- none -</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($p->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                            <div class="col-12"><label class="form-label small">Description</label><textarea class="form-control" name="description" rows="3" maxlength="4000">{{ $p->description }}</textarea></div>
                            <div class="col-12 d-flex flex-wrap gap-4">
                                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="active" value="1" id="on-{{ $p->id }}" @checked($p->active)><label class="form-check-label" for="on-{{ $p->id }}">Visible in shop</label></div>
                                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_digital" value="1" id="dig-{{ $p->id }}" @checked($p->is_digital)><label class="form-check-label" for="dig-{{ $p->id }}">Digital product</label></div>
                            </div>
                        </div>

                        <div class="border-top pt-3 mb-4">
                            <x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" :value="array_merge((array) ($p->images ?? []), (array) ($p->videos ?? []))" button="Choose or upload" hint="The first picture is the main one. Up to 8 pictures and 4 videos." />
                            @if ($p->is_digital)
                                <x-asset-field name="download_media_key" label="File buyers download after paying" kinds="file" :value="$p->download_media_key" button="Choose or upload the file" hint="PDF, ZIP, ebook, audio, video and more." />
                            @endif
                        </div>

                        <div class="border-top pt-3 mb-3" data-var-box>
                            <h3 class="h6 mb-1">Options</h3>
                            <p class="small text-body-secondary">Name, SKU, price difference and stock for each version.</p>
                            <div class="var-rows row g-2">
                                @foreach ($p->variants as $i => $v)
                                    @include('app.sites.store.partials.variant-row', ['i' => $i, 'v' => $v])
                                @endforeach
                            </div>
                            <template data-var-template>
                                @include('app.sites.store.partials.variant-row', ['i' => '__i__', 'v' => null])
                            </template>
                            <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-var-add>Add an option</button>
                        </div>

                        <div class="border-top pt-3 d-flex gap-2 justify-content-end">
                            <button class="btn btn-outline-secondary" type="button" data-var-toggle="{{ $p->id }}">Close</button>
                            <button class="btn btn-primary" type="submit">Save product</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-body-secondary mb-0">No products yet. Add one below or use the AI importer.</p>
        @endforelse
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
            <div class="col-12" data-var-box>
                <label class="form-label d-block">Options (sizes, colours, etc.)</label>
                <p class="small text-body-secondary mb-2">Optional. Each option has its own price difference and stock.</p>
                <div class="var-rows row g-2"></div>
                <template data-var-template>
                    @include('app.sites.store.partials.variant-row', ['i' => '__i__', 'v' => null])
                </template>
                <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-var-add>Add an option</button>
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
    var counter = 0;
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-var-toggle]');
        if (t) {
            var panel = document.querySelector('[data-var-panel="' + t.getAttribute('data-var-toggle') + '"]');
            if (panel) panel.classList.toggle('d-none');
            return;
        }
        var add = e.target.closest('[data-var-add]');
        if (add) {
            var box = add.closest('[data-var-box]');
            var row = box.querySelector('[data-var-template]').content.firstElementChild.cloneNode(true);
            var key = 'n' + Date.now() + '_' + (counter++);
            row.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace('__i__', key); });
            box.querySelector('.var-rows').appendChild(row);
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
                if (f.size > 1.5 * 1024 * 1024) { pending--; return; }
                var fr = new FileReader();
                fr.onload = function () { photos.push(fr.result); done++; if (pending === done) finish(); };
                fr.readAsDataURL(f);
            });
            if (pending === 0) finish();
        } else { finish(); }
    });

    function render() {
        if (! rows.length) { preview.textContent = 'Nothing found.'; confirmBtn.classList.add('d-none'); return; }
        preview.innerHTML = '';
        rows.forEach(function (row) {
            var div = document.createElement('div');
            div.className = 'border rounded p-2 mb-2';
            div.innerHTML = '<input class="form-control form-control-sm mb-1" data-k="name">'
                + '<div class="row g-1"><div class="col-4"><input class="form-control form-control-sm" data-k="price" placeholder="price"></div>'
                + '<div class="col-8"><input class="form-control form-control-sm" data-k="description" placeholder="description"></div></div>';
            ['name', 'price', 'description'].forEach(function (k) { div.querySelector('[data-k="' + k + '"]').value = row[k] || ''; });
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
        }).then(function (r) {
            // The controller answers with a redirect, not JSON.
            if (! r.ok) throw new Error('Import failed.');
            window.location.reload();
        }).catch(function (ex) {
            err.textContent = ex.message; err.classList.remove('d-none'); confirmBtn.disabled = false;
        });
    });
})();
</script>
@endpush
@endsection