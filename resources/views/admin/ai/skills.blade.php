@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'AI Skills')
@section('heading', 'AI Skills')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<p class="text-body-secondary">These are the instructions the AI follows. Edit a built-in skill, or add your own and choose which AI feature uses it. Keep words in double curly brackets, such as <code>@{{catalog}}</code>: the app fills them in.</p>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Add a skill</h2>
        <form method="POST" action="{{ route('admin.ai.skills.store') }}" class="row g-2">
            @csrf
            <div class="col-12 col-md-6"><input class="form-control" name="name" maxlength="120" placeholder="Name, for example: Nigerian business tone" value="{{ old('name') }}" required></div>
            <div class="col-12 col-md-6">
                <select class="form-select" name="role" aria-label="Used by">
                    @foreach ($roles as $id => $label)<option value="{{ $id }}" @selected(old('role') === $id)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-12"><textarea class="form-control" name="instructions" rows="4" maxlength="20000" placeholder="What should the AI do?" required>{{ old('instructions') }}</textarea></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Add skill</button></div>
        </form>
    </div>
</div>

@foreach ($skills as $s)
    <details class="card mb-2">
        <summary class="card-body" style="cursor:pointer">
            <strong>{{ $s->name }}</strong>
            <span class="badge bg-secondary ms-1">{{ $roles[$s->role] ?? $s->role }}</span>
            <span class="badge {{ $s->isBuiltIn() ? 'bg-info text-dark' : ($s->is_active ? 'bg-success' : 'bg-warning text-dark') }} ms-1">{{ $s->isBuiltIn() ? 'Built in' : ($s->is_active ? 'On' : 'Off') }}</span>
        </summary>
        <div class="card-body border-top">
            <form method="POST" action="{{ route('admin.ai.skills.update', $s) }}" id="skill-{{ $s->id }}">
                @csrf @method('PUT')
                @unless ($s->isBuiltIn())
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-md-6"><input class="form-control" name="name" maxlength="120" value="{{ $s->name }}" required></div>
                        <div class="col-12 col-md-6">
                            <select class="form-select" name="role" aria-label="Used by">
                                @foreach ($roles as $id => $label)<option value="{{ $id }}" @selected($s->role === $id)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                @endunless
                <textarea class="form-control font-monospace small" name="instructions" rows="14" maxlength="20000" aria-label="Instructions" required>{{ $s->instructions }}</textarea>
                @unless ($s->isBuiltIn())
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="on-{{ $s->id }}" @checked($s->is_active)>
                        <label class="form-check-label" for="on-{{ $s->id }}">Use this skill</label>
                    </div>
                @endunless
            </form>
            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-primary btn-sm" type="submit" form="skill-{{ $s->id }}">Save</button>
                @if ($s->isBuiltIn())
                    <form method="POST" action="{{ route('admin.ai.skills.reset', $s) }}" onsubmit="return confirm('Put back the original text?')">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">Reset to original</button></form>
                @else
                    <form method="POST" action="{{ route('admin.ai.skills.destroy', $s) }}" onsubmit="return confirm('Delete this skill?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" type="submit">Delete</button></form>
                @endif
            </div>
        </div>
    </details>
@endforeach
@endsection
