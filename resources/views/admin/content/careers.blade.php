@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Careers')
@section('heading', 'Careers')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Post a job</h2>
        <form method="POST" action="{{ route('admin.content.careers.store') }}" class="row g-2">
            @csrf
            <div class="col-12 col-md-5"><input class="form-control" name="title" maxlength="190" placeholder="Job title" required></div>
            <div class="col-6 col-md-2"><input class="form-control" name="department" maxlength="120" placeholder="Department"></div>
            <div class="col-6 col-md-2"><input class="form-control" name="location" maxlength="120" placeholder="Location"></div>
            <div class="col-6 col-md-2"><input class="form-control" name="employment_type" maxlength="60" placeholder="Full-time / Contract"></div>
            <div class="col-6 col-md-1 form-check ps-3 align-self-center"><input class="form-check-input" type="checkbox" name="is_open" value="1" id="f-open" checked><label class="form-check-label small" for="f-open">Open</label></div>
            <div class="col-12"><textarea class="form-control" name="description" rows="4" placeholder="What the role is" required></textarea></div>
            <div class="col-12"><textarea class="form-control" name="requirements" rows="3" placeholder="Requirements (one per line)"></textarea></div>
            <div class="col-12"><textarea class="form-control" name="how_to_apply" rows="2" placeholder="How to apply"></textarea></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Create job</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Job</th><th>Location</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($jobs as $job)
                <tr>
                    <td>{{ $job->title }}<div class="small text-body-secondary">/careers/{{ $job->slug }} · {{ $job->department }}</div></td>
                    <td>{{ $job->location }}</td>
                    <td><span class="badge {{ $job->is_open ? 'bg-success' : 'bg-secondary' }}">{{ $job->is_open ? 'open' : 'closed' }}</span></td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('admin.content.careers.update', $job) }}" class="d-inline">@csrf<input type="hidden" name="is_open" value="{{ $job->is_open ? '0' : '1' }}"><input type="hidden" name="title" value="{{ $job->title }}"><input type="hidden" name="description" value="{{ $job->description }}"><button class="btn btn-sm btn-outline-secondary" type="submit">{{ $job->is_open ? 'Close' : 'Reopen' }}</button></form>
                        <form method="POST" action="{{ route('admin.content.careers.destroy', $job) }}" class="d-inline" onsubmit="return confirm('Delete this job?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-body-secondary">No jobs yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $jobs->links() }}</div>
</div>
@endsection
