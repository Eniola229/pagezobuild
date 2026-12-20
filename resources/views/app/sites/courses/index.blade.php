@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Courses: '.$site->name)
@section('heading', 'Courses')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Your courses</h2>
        @forelse ($courses as $course)
            <div class="border rounded p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div>
                        <strong>{{ $course->title }}</strong>
                        <span class="badge {{ $course->published ? 'bg-success' : 'bg-secondary' }} ms-1">{{ $course->published ? 'published' : 'draft' }}</span>
                        <span class="badge bg-light text-dark ms-1">{{ $course->isFree() ? 'Free' : \App\Support\SiteMoney::format($course->price_minor, \App\Support\SiteMoney::siteCurrency($site)) }}</span>
                        @if ($course->drip_days > 0)<span class="badge bg-light text-dark ms-1">drip: {{ $course->drip_days }} day(s)</span>@endif
                    </div>
                    <div class="text-nowrap small text-body-secondary">{{ $course->lessons_count }} lessons · {{ $course->enrollments_count }} students</div>
                </div>
                <div class="row g-2">
                    <div class="col-12">
                        <strong class="small">Lessons</strong>
                        <ol class="small mb-2">
                            @foreach ($course->lessons as $lesson)
                                <li>{{ $lesson->title }} <span class="text-body-secondary">({{ $lesson->type }}{{ $lesson->free_preview ? ', free preview' : '' }})</span>
                                    <form method="POST" action="{{ route('app.sites.courses.lessons.destroy', [$site, $course, $lesson]) }}" class="d-inline" onsubmit="return confirm('Remove lesson?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit">remove</button></form>
                                </li>
                            @empty
                                <li class="text-body-secondary">No lessons yet.</li>
                            @endforeach
                        </ol>
                        <form method="POST" action="{{ route('app.sites.courses.lessons.store', [$site, $course]) }}" class="row g-2 align-items-end border-top pt-2">
                            @csrf
                            <div class="col-12 col-md-3"><input class="form-control form-control-sm" name="title" maxlength="190" placeholder="Lesson title" required></div>
                            <div class="col-4 col-md-2"><select class="form-select form-select-sm" name="type"><option value="text">Text</option><option value="video">Video</option><option value="download">Download file</option></select></div>
                            <div class="col-8 col-md-4"><input class="form-control form-control-sm" name="body" maxlength="20000" placeholder="Lesson text"></div>
                            <div class="col-12 col-md-5"><input class="form-control form-control-sm" name="video_url" maxlength="500" placeholder="Video link (YouTube, Vimeo), or leave empty and upload below"></div>
                            <div class="col-12 col-md-5"><x-asset-field name="media_key" kinds="video,file" button="Choose or upload a video or file" /></div>
                            <div class="col-4 col-md-2 form-check ps-3"><input class="form-check-input" type="checkbox" name="free_preview" value="1" id="fp-{{ $course->id }}"><label class="form-check-label small" for="fp-{{ $course->id }}">Free</label></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary" type="submit">Add lesson</button></div>
                        </form>
                    </div>
                </div>
                <details class="mt-2"><summary class="small">Edit course details</summary>
                    <form method="POST" action="{{ route('app.sites.courses.update', [$site, $course]) }}" class="row g-2 align-items-end mt-1" enctype="multipart/form-data">
                        @csrf
                        <div class="col-12 col-md-4"><input class="form-control form-control-sm" name="title" value="{{ $course->title }}" maxlength="190" required></div>
                        <div class="col-6 col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="price" value="{{ $course->price_minor / 100 }}" required></div>
                        <div class="col-6 col-md-2"><input class="form-control form-control-sm" type="number" name="drip_days" value="{{ $course->drip_days }}" min="0"></div>
                        <div class="col-6 col-md-3 form-check ps-3"><input class="form-check-input" type="checkbox" name="published" value="1" id="pub-{{ $course->id }}" @checked($course->published)><label class="form-check-label small" for="pub-{{ $course->id }}">Published</label></div>
                        <div class="col-6 col-md-2"><button class="btn btn-sm btn-primary" type="submit">Save</button></div>
                        <div class="col-12"><textarea class="form-control form-control-sm" name="description" rows="2" maxlength="4000">{{ $course->description }}</textarea></div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small mb-1">How do students get the lessons?</label>
                            <select class="form-select form-select-sm" name="allow_download">
                                <option value="0" @selected(! $course->allow_download)>Watch and read on the site only (private player and reader)</option>
                                <option value="1" @selected($course->allow_download)>Students can download the files</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <input type="hidden" name="gallery_sent" value="1">
                            <x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" :value="array_merge(array_values(array_unique(array_filter(array_merge([$course->cover_key], (array) $course->images)))), (array) ($course->videos ?? []))" button="Choose or upload" hint="The first picture is the cover." />
                        </div>
                    </form>
                </details>
            </div>
        @empty
            <p class="text-body-secondary mb-0">No courses yet. Create one below, then add lessons.</p>
        @endforelse
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">New course</h2>
        <form method="POST" action="{{ route('app.sites.courses.store', $site) }}" class="row g-2 align-items-end" enctype="multipart/form-data">
            @csrf
            <div class="col-12 col-md-4"><input class="form-control" name="title" maxlength="190" placeholder="Course title" required></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" step="0.01" name="price" placeholder="Price (0 = free)" required></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" name="drip_days" value="0" min="0" title="Days between lesson unlocks"></div>
            <div class="col-6 col-md-3 form-check ps-3"><input class="form-check-input" type="checkbox" name="certificate_enabled" value="1" id="f-cert" checked><label class="form-check-label small" for="f-cert">Certificate on completion</label></div>
            <div class="col-6 col-md-1 form-check ps-3"><input class="form-check-input" type="checkbox" name="published" value="1" id="f-pub" checked><label class="form-check-label small" for="f-pub">Live</label></div>
            <div class="col-12"><textarea class="form-control" name="description" rows="2" maxlength="4000" placeholder="One honest paragraph about the course"></textarea></div>
            <div class="col-12 col-md-6">
                <label class="form-label small mb-1" for="f-delivery">How do students get the lessons?</label>
                <select class="form-select form-select-sm" id="f-delivery" name="allow_download">
                    <option value="0">Watch and read on the site only (no download link, private player and reader)</option>
                    <option value="1">Students can download the files</option>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <input type="hidden" name="gallery_sent" value="1">
                <x-asset-field name="gallery" label="Pictures and videos" kinds="image,video" :multiple="true" :max="12" button="Choose or upload" hint="The first picture is the cover." />
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Create course</button></div>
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
@endsection
