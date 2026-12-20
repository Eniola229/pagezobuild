@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Templates')
@section('heading', 'Site templates')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col">
                <input class="form-control form-control-sm" name="q" value="{{ $search }}" placeholder="Search by name or key…">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
            </div>
            <div class="col-auto ms-auto">
                <a class="btn btn-sm btn-primary" href="{{ route('admin.templates.create') }}">+ New template</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Preview</th>
                    <th>Name</th>
                    <th>Key</th>
                    <th>Pages</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($templates as $t)
                <tr>
                    <td style="width:110px">
                        @if ($t->previewUrl())
                            @if ($t->previewKind() === 'video')
                                <video muted preload="metadata" style="max-width:100px;max-height:70px" class="rounded border">
                                    <source src="{{ $t->previewUrl() }}" type="{{ $t->preview_mime }}">
                                </video>
                            @else
                                <img src="{{ $t->previewUrl() }}" alt="" style="max-width:100px;max-height:70px" class="rounded border">
                            @endif
                        @else
                            <span class="badge bg-light text-body-secondary">No preview</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $t->name }}</strong>
                        @if ($t->description)
                            <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit($t->description, 80) }}</div>
                        @endif
                    </td>
                    <td><code>{{ $t->key }}</code></td>
                    <td class="small">{{ is_array($t->pages) ? count($t->pages) : 0 }} page(s)</td>
                    <td>
                        <span class="badge template-badge {{ $t->is_active ? 'bg-success' : 'bg-secondary' }}">
                            {{ $t->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="small text-nowrap">{{ $t->updated_at?->format('d M Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-secondary js-toggle"
                                data-url="{{ route('admin.templates.toggle', $t) }}"
                                type="button">
                            {{ $t->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.templates.edit', $t) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.templates.destroy', $t) }}" class="d-inline" onsubmit="return confirm('Delete this template?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-body-secondary">No templates yet. Create the first one.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $templates->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
  document.querySelectorAll('.js-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.disabled = true;
      fetch(btn.dataset.url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
      }).then(function (r) { return r.json(); }).then(function (data) {
        var row = btn.closest('tr');
        var badge = row.querySelector('.template-badge');
        badge.className = 'badge template-badge ' + (data.is_active ? 'bg-success' : 'bg-secondary');
        badge.textContent = data.label;
        btn.textContent = data.is_active ? 'Deactivate' : 'Activate';
      }).catch(function (e) { alert(e.message); })
        .finally(function () { btn.disabled = false; });
    });
  });
})();
</script>
@endpush