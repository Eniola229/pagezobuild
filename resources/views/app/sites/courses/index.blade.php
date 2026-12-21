@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Courses / Digital products: '.$site->name)
@section('heading', 'Courses / Digital products')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
    <a class="btn btn-outline-primary btn-sm" href="{{ route('app.sites.store-setup.edit', $site) }}">Payment settings</a>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h5 mb-0">Courses and digital products ({{ $courses->count() }})</h2>
    <button class="btn btn-primary" type="button" data-panel="new-course">+ New course or product</button>
</div>

<div class="card mb-3 {{ $courses->isEmpty() || $errors->any() || old('title') ? '' : 'd-none' }}" id="new-course">
    <div class="card-body">
        <h2 class="h5 mb-3">New course or digital product</h2>
        <form method="POST" action="{{ route('app.sites.courses.store', $site) }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3 mb-4">
                <div class="col-12"><label class="form-label" for="c-title">Title</label><input id="c-title" class="form-control" name="title" value="{{ old('title') }}" maxlength="190" required></div>
                <div class="col-12 col-md-4"><label class="form-label" for="c-price">Price now</label><input id="c-price" class="form-control" type="number" step="0.01" min="0" name="price" value="{{ old('price') }}" placeholder="0 = free" required></div>
                <div class="col-12 col-md-4"><label class="form-label" for="c-before">Before price (optional)</label><input id="c-before" class="form-control" type="number" step="0.01" min="0" name="compare_at" value="{{ old('compare_at') }}" placeholder="Shown crossed out"></div>
                <div class="col-12 col-md-4"><label class="form-label" for="c-drip">Days between lessons</label><input id="c-drip" class="form-control" type="number" name="drip_days" value="{{ old('drip_days', 0) }}" min="0"></div>
                <div class="col-12"><label class="form-label" for="c-desc">Description</label><textarea id="c-desc" class="form-control" name="description" rows="3" maxlength="4000" placeholder="What will buyers get?">{{ old('description') }}</textarea></div>
            </div>

            <div class="border-top pt-3 mb-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="f-delivery">How do buyers get the content?</label>
                        <select class="form-select" id="f-delivery" name="allow_download">
                            <option value="0">View on the site only (no download)</option>
                            <option value="1" @selected(old('allow_download'))>Buyers can download the files</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <input type="hidden" name="gallery_sent" value="1">
                        <div><x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" button="Choose or upload" hint="The first picture is the cover." /></div>
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 mb-4" data-lessons>
                <h3 class="h6 mb-1">Lessons and files</h3>
                <p class="small text-body-secondary">Add them now or later. For a digital product, add a "Download file" item and allow downloads.</p>
                <div data-lesson-list></div>
                <template data-lesson-template>@include('app.sites.courses.partials.lesson-row', ['i' => '__i__'])</template>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-lesson-add>Add a lesson or file</button>
            </div>

            <div class="border-top pt-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap gap-4">
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="certificate_enabled" value="1" id="f-cert" @checked(old('certificate_enabled'))><label class="form-check-label" for="f-cert">Certificate on completion</label></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="published" value="1" id="f-pub" checked><label class="form-check-label" for="f-pub">Live on site</label></div>
                </div>
                <button class="btn btn-primary px-4" type="submit">Create</button>
            </div>
        </form>
    </div>
</div>

@foreach ($courses as $course)
    @php($currency = \App\Support\SiteMoney::siteCurrency($site))
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
                @if ($course->coverUrl())
                    <img src="{{ $course->coverUrl() }}" alt="" class="rounded-3 border" style="width:72px;height:72px;object-fit:cover">
                @endif
                <div class="flex-grow-1" style="min-width:180px;flex-basis:0">
                    <div class="fw-semibold text-break">{{ $course->title }}</div>
                    <div class="small text-body-secondary">{{ $course->lessons_count }} lessons &middot; {{ $course->enrollments_count }} students</div>
                </div>
                <div class="text-nowrap">
                    @if ($course->compare_at_minor)<s class="text-body-secondary small">{{ \App\Support\SiteMoney::format($course->compare_at_minor, $currency) }}</s>@endif
                    <span class="fw-semibold">{{ $course->isFree() ? 'Free' : \App\Support\SiteMoney::format($course->price_minor, $currency) }}</span>
                </div>
                <span class="badge rounded-pill {{ $course->published ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $course->published ? 'Live' : 'Draft' }}</span>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-panel="edit-{{ $course->id }}">Edit details</button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-panel="lessons-{{ $course->id }}">Lessons and files</button>
                    <form method="POST" action="{{ route('app.sites.courses.destroy', [$site, $course]) }}" onsubmit="return confirm('Delete this course? Students will lose access.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                </div>
            </div>
            <div class="d-none border-top mt-3 pt-3" id="edit-{{ $course->id }}">
                    <form method="POST" action="{{ route('app.sites.courses.update', [$site, $course]) }}" class="row g-2 align-items-end mt-1" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="gallery_sent" value="1">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ $course->title }}" maxlength="190" required></div>
                            <div class="col-12 col-md-4"><label class="form-label">Price now</label><input class="form-control" type="number" step="0.01" min="0" name="price" value="{{ $course->price_minor / 100 }}" required></div>
                            <div class="col-12 col-md-4"><label class="form-label">Before price (optional)</label><input class="form-control" type="number" step="0.01" min="0" name="compare_at" value="{{ $course->compare_at_minor ? $course->compare_at_minor / 100 : '' }}"></div>
                            <div class="col-12 col-md-4"><label class="form-label">Days between lessons</label><input class="form-control" type="number" min="0" name="drip_days" value="{{ $course->drip_days }}"></div>
                            <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3" maxlength="4000">{{ $course->description }}</textarea></div>
                            <div class="col-12 col-md-6"><label class="form-label">How do buyers get the content?</label><select class="form-select" name="allow_download"><option value="0" @selected(! $course->allow_download)>View on the site only</option><option value="1" @selected($course->allow_download)>Buyers can download the files</option></select></div>
                            <div class="col-12 col-md-6"><div><x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" :value="array_merge(array_values(array_unique(array_filter(array_merge([$course->cover_key], (array) $course->images)))), (array) ($course->videos ?? []))" button="Choose or upload" hint="The first picture is the cover." /></div></div>
                            <div class="col-12 d-flex flex-wrap justify-content-between gap-3 border-top pt-3">
                                <div class="d-flex flex-wrap gap-4">
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="certificate_enabled" value="1" id="cert-{{ $course->id }}" @checked($course->certificate_enabled)><label class="form-check-label" for="cert-{{ $course->id }}">Certificate on completion</label></div>
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="published" value="1" id="pub-{{ $course->id }}" @checked($course->published)><label class="form-check-label" for="pub-{{ $course->id }}">Live on site</label></div>
                                </div>
                                <button class="btn btn-primary" type="submit">Save changes</button>
                            </div>
                        </div>
                    </form>
            </div>
            <div class="d-none border-top mt-3 pt-3" id="lessons-{{ $course->id }}">
                <ol class="small mb-2">
                            @forelse ($course->lessons as $lesson)
                                <li>{{ $lesson->title }} <span class="text-body-secondary">({{ $lesson->type }}{{ $lesson->free_preview ? ', free preview' : '' }})</span>
                                    <form method="POST" action="{{ route('app.sites.courses.lessons.destroy', [$site, $course, $lesson]) }}" class="d-inline" onsubmit="return confirm('Remove lesson?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit">remove</button></form>
                                </li>
                            @empty
                                <li class="text-body-secondary">No lessons yet.</li>
                            @endforelse
                        </ol>
                        <form method="POST" action="{{ route('app.sites.courses.lessons.store', [$site, $course]) }}" class="border-top pt-3">
                            @csrf
                            <h3 class="h6 mb-3">Add a lesson</h3>
                            <div class="row g-3">
                                <div class="col-12 col-md-8"><label class="form-label small mb-1">Lesson title</label><input class="form-control" name="title" maxlength="190" required></div>
                                <div class="col-12 col-md-4"><label class="form-label small mb-1">Type</label><select class="form-select" name="type"><option value="video">Video</option><option value="text">Text</option><option value="download">Download file</option></select></div>
                                <div class="col-12"><label class="form-label small mb-1">Lesson text or notes</label><textarea class="form-control" name="body" rows="3" maxlength="20000"></textarea></div>
                                <div class="col-12 col-md-6"><x-asset-field name="media_key" label="Upload the course file" kinds="video,file" button="Choose or upload a video or file" /></div>
                                <div class="col-12 col-md-6"><label class="form-label small mb-1">Or paste a video link (YouTube, Vimeo)</label><input class="form-control" name="video_url" maxlength="500"></div>
                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="free_preview" value="1" id="fp-{{ $course->id }}"><label class="form-check-label" for="fp-{{ $course->id }}">Free preview (anyone can see this lesson)</label></div>
                                    <button class="btn btn-primary" type="submit">Add lesson</button>
                                </div>
                            </div>
                        </form>
            </div>
        </div>
    </div>
@endforeach

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Discount codes</h2>
        <p class="small text-body-secondary">Buyers type the code when they buy. A code works on all your courses.</p>
        @foreach ($discounts as $d)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom py-2">
                <div><strong>{{ $d->code }}</strong> <span class="small text-body-secondary">{{ $d->kind === 'percent' ? $d->value.'% off' : \App\Support\SiteMoney::format($d->value, \App\Support\SiteMoney::siteCurrency($site)).' off' }} &middot; used {{ $d->uses }}{{ $d->max_uses ? ' of '.$d->max_uses : '' }}{{ $d->expires_at ? ' · ends '.$d->expires_at->format('d M Y') : '' }}</span></div>
                <form method="POST" action="{{ route('app.sites.discounts.destroy', [$site, $d]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form>
            </div>
        @endforeach
        <form method="POST" action="{{ route('app.sites.discounts.store', $site) }}" class="row g-3 mt-1 align-items-end">
            @csrf
            <div class="col-12 col-md-4"><label class="form-label">Code</label><input class="form-control" name="code" maxlength="60" placeholder="LAUNCH20" required></div>
            <div class="col-6 col-md-4"><label class="form-label">Type</label><select class="form-select" name="kind"><option value="percent">Percent off</option><option value="fixed">Amount off</option></select></div>
            <div class="col-6 col-md-4"><label class="form-label">Value</label><input class="form-control" type="number" step="0.01" min="0" name="value" required></div>
            <div class="col-6 col-md-4"><label class="form-label">Max uses (optional)</label><input class="form-control" type="number" min="1" name="max_uses"></div>
            <div class="col-6 col-md-4"><label class="form-label">End date (optional)</label><input class="form-control" type="date" name="expires_at"></div>
            <div class="col-12 col-md-4"><button class="btn btn-outline-primary w-100" type="submit">Save code</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Students ({{ $students->count() }})</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Student</th><th>Courses</th><th>Last sign-in</th><th></th></tr></thead>
                <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td>{{ $s->name }}<div class="small text-body-secondary">{{ $s->email }}</div></td>
                        <td>{{ $s->enrollments_count }}</td>
                        <td class="small">{{ $s->last_login_at?->format('d M Y H:i') ?? 'never' }}</td>
                        <td></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-body-secondary">No students yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <hr>
        <form method="POST" action="{{ route('app.sites.courses.enroll', $site) }}" class="row g-2 align-items-end">
            @csrf
            <h3 class="h6">Give a student a course (free)</h3>
            <div class="col-12 col-md-2"><select class="form-select" name="course_id" required>@foreach ($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach</select></div>
            <div class="col-6 col-md-3"><input class="form-control" name="name" maxlength="190" placeholder="Student name" required></div>
            <div class="col-6 col-md-3"><input class="form-control" type="email" name="email" maxlength="190" placeholder="Student email" required></div>
            <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Give access</button></div>
        </form>
        <div class="form-text">Completed students can download their certificate from the course page; you can also print it from Admin, Websites, later.</div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var n = 0;
    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-panel]');
        if (toggle) { document.getElementById(toggle.dataset.panel).classList.toggle('d-none'); return; }
        var add = e.target.closest('[data-lesson-add]');
        if (add) {
            var box = add.closest('[data-lessons]');
            var row = box.querySelector('[data-lesson-template]').content.firstElementChild.cloneNode(true);
            var key = 'n' + (n++);
            row.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace('__i__', key); });
            var field = row.querySelector('[data-pz-field]');
            field.dataset.name = field.dataset.name.replace('__i__', key);
            box.querySelector('[data-lesson-list]').appendChild(row);
            if (window.PzAssets) window.PzAssets.init(field); // same upload picker as products
            return;
        }
        var rm = e.target.closest('[data-lesson-remove]');
        if (rm) rm.closest('.lesson-row').remove();
    });
})();
</script>
@endpush
@endsection
