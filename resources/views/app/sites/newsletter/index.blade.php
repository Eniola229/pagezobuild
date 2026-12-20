@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Newsletter: '.$site->name)
@section('heading', 'Newsletter')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Active subscribers</div><div class="h4 mb-0">{{ number_format($active) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Plan limit</div><div class="h4 mb-0">{{ number_format($limit) }}</div></div></div></div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Write a newsletter</h2>
        <p class="text-body-secondary small">Format it like a normal email: headings, bold, links, pictures, lists. It is queued and sent a little at a time to every active subscriber, and every email carries an unsubscribe link.</p>
        <form method="POST" action="{{ route('app.sites.newsletter.send', $site) }}" id="nl-form">
            @csrf
            <div class="row g-2">
                <div class="col-12 col-md-7"><input class="form-control" name="subject" maxlength="190" placeholder="Subject" value="{{ old('subject') }}" required></div>
                <div class="col-12 col-md-5"><input class="form-control" name="preheader" maxlength="190" placeholder="Preview text shown in the inbox (optional)" value="{{ old('preheader') }}"></div>
                <div class="col-12">
                    <textarea id="nl-body" name="body" class="form-control @error('body') is-invalid @enderror" rows="14">{{ old('body') }}</textarea>
                    @error('body')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit" id="nl-send">Send to {{ number_format($active) }} subscribers</button>
                    <button class="btn btn-outline-secondary" type="submit" formaction="{{ route('app.sites.newsletter.test', $site) }}" id="nl-test">Send a test to me</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if ($campaigns->isNotEmpty())
<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">All newsletters sent ({{ $campaigns->total() }})</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Subject</th><th style="width:34%">Progress</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($campaigns as $c)
                    <tr data-campaign="{{ $c->id }}" data-status-url="{{ route('app.sites.newsletter.status', [$site, $c]) }}" data-open="{{ in_array($c->status, ['queued', 'sending'], true) ? 1 : 0 }}">
                        <td>{{ $c->subject }}<div class="small text-body-secondary">{{ $c->created_at?->format('d M Y H:i') }}</div></td>
                        <td>
                            <div class="progress" style="height:8px"><div class="progress-bar" data-bar style="width:{{ $c->percent() }}%"></div></div>
                            <div class="small text-body-secondary mt-1"><span data-sent>{{ $c->sent_count }}</span> sent of <span data-total>{{ $c->recipients }}</span><span data-failed-wrap @if(! $c->failed_count) hidden @endif>, <span class="text-danger"><span data-failed>{{ $c->failed_count }}</span> failed</span></span></div>
                        </td>
                        <td><span class="badge {{ $c->status === 'sent' ? 'bg-success' : ($c->status === 'failed' ? 'bg-danger' : 'bg-secondary') }}" data-badge>{{ $c->status }}</span></td>
                        <td class="text-end">
                            @if ($c->failed_count > 0)
                                <form method="POST" action="{{ route('app.sites.newsletter.retry', [$site, $c]) }}">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Retry failed</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $campaigns->links() }}</div>
    </div>
</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Import a list</h2>
        <form method="POST" action="{{ route('app.sites.newsletter.import', $site) }}">
            @csrf
            <textarea class="form-control" name="list" rows="4" placeholder="One email per line" required></textarea>
            <button class="btn btn-outline-primary mt-2" type="submit">Add subscribers</button>
        </form>
        <div class="form-text">Only paste people who asked to hear from you. Unsolicited email gets sending accounts banned.</div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Email</th><th>Name</th><th>Source</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($subscribers as $s)
                <tr>
                    <td>{{ $s->email }}</td>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->source }}</td>
                    <td><span class="badge {{ $s->subscribed() ? 'bg-success' : 'bg-secondary' }}">{{ $s->subscribed() ? 'active' : 'unsubscribed' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-body-secondary">No subscribers yet. Switch on "with form" in your Contact section, or add the sign-up block.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $subscribers->links() }}</div>
</div>

@push('scripts')
{{-- Same editor as the blog newsletter in Admin. --}}
<script src="https://cdn.tiny.cloud/1/y1arjz8q18ygqhdt9h6udqly19xaa4hw4yzpoqzrg9do2gbd/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
    var csrf = '{{ csrf_token() }}';
    var imagesOn = @json($imagesOn);

    if (window.tinymce) {
        tinymce.init({
            selector: '#nl-body',
            height: 460,
            promotion: false,
            branding: false,
            menubar: false,
            plugins: ['advlist', 'autolink', 'autoresize', 'charmap', 'code', 'emoticons', 'image', 'link', 'lists', 'preview', 'table', 'wordcount'],
            toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link ' + (imagesOn ? 'image ' : '') + 'table | removeformat | code preview',
            toolbar_mode: 'sliding',
            min_height: 380,
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            content_style: 'body { font-family: Helvetica, Arial, sans-serif; font-size: 15px; line-height: 1.6; max-width: 600px; margin: 12px auto; }',
            automatic_uploads: imagesOn,
            images_upload_handler: function (blobInfo) {
                return new Promise(function (resolve, reject) {
                    var fd = new FormData();
                    fd.append('file', blobInfo.blob(), blobInfo.filename());
                    fetch('{{ route('app.sites.newsletter.image', $site) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
                        .then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.message || 'Upload failed'); } return j; }); })
                        .then(function (j) { resolve(j.location); })
                        .catch(function (e) { reject({ message: e.message, remove: true }); });
                });
            },
            setup: function (ed) { ed.on('change input', function () { ed.save(); }); }
        });
    }

    var form = document.getElementById('nl-form');
    form.addEventListener('submit', function (e) {
        if (window.tinymce) { tinymce.triggerSave(); }
        var sender = e.submitter && e.submitter.id;
        if (sender === 'nl-send' && !confirm('Send this to {{ (int) $active }} subscribers?')) { e.preventDefault(); }
    });

    // Live progress for newsletters that are still going out.
    function poll() {
        var rows = document.querySelectorAll('tr[data-campaign][data-open="1"]');
        if (!rows.length) { return; }
        rows.forEach(function (row) {
            fetch(row.dataset.statusUrl, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
                row.querySelector('[data-bar]').style.width = d.percent + '%';
                row.querySelector('[data-sent]').textContent = d.sent;
                row.querySelector('[data-total]').textContent = d.recipients;
                row.querySelector('[data-failed]').textContent = d.failed;
                row.querySelector('[data-failed-wrap]').hidden = !d.failed;
                var b = row.querySelector('[data-badge]'); b.textContent = d.status;
                b.className = 'badge ' + (d.status === 'sent' ? 'bg-success' : d.status === 'failed' ? 'bg-danger' : 'bg-secondary');
                if (d.status === 'sent' || d.status === 'failed') { row.dataset.open = '0'; }
            }).catch(function () {});
        });
        setTimeout(poll, 5000);
    }
    setTimeout(poll, 3000);
})();
</script>
@endpush
@endsection
