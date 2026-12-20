@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Websites')
@section('heading', 'Websites')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-4"><label class="form-label small" for="f-q">Search</label><input id="f-q" class="form-control form-control-sm" type="text" name="q" value="{{ $q }}" placeholder="Site name or address"></div>
        <div class="col-6 col-md-3"><label class="form-label small" for="f-status">Status</label>
            <select id="f-status" class="form-select form-select-sm" name="status">
                <option value="">All</option>
                @foreach (['published' => 'Live', 'draft' => 'Draft', 'suspended' => 'Paused by admin'] as $k => $label)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Site</th><th>Owner</th><th>Pages</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            @forelse ($sites as $site)
                <tr>
                    <td>
                        <strong>{{ $site->name }}</strong>
                        <div class="small"><a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">{{ $site->publicUrl() }}</a></div>
                    </td>
                    <td class="small">{{ $site->user?->email }}</td>
                    <td>{{ $site->pages_count }}</td>
                    <td>
                        <span class="badge {{ $site->admin_status === 'suspended' ? 'bg-danger' : ($site->status === 'published' ? 'bg-success' : 'bg-secondary') }}">
                            {{ $site->admin_status === 'suspended' ? 'Paused' : ($site->status === 'published' ? 'Live' : 'Draft') }}
                        </span>
                    </td>
                    <td class="small text-nowrap">{{ $site->updated_at?->format('d M Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        @if ($site->admin_status === 'active')
                            <form method="POST" action="{{ route('admin.websites.suspend', $site) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-warning" type="submit">Pause</button></form>
                        @else
                            <form method="POST" action="{{ route('admin.websites.resume', $site) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success" type="submit">Resume</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.websites.destroy', $site) }}" class="d-inline"
                              onsubmit="return confirm('Type the site address in the prompt to confirm a full delete.') && (prompt('Type {{ $site->slug }} to confirm:') === '{{ $site->slug }}')">
                            @csrf @method('DELETE')<input type="hidden" name="confirm_slug" value="{{ $site->slug }}"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-body-secondary">No websites yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $sites->links() }}</div>
</div>
@endsection
