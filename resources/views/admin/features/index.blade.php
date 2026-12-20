@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Feature Manager')
@section('content')
<form method="POST" action="{{ route('admin.features.update') }}">@csrf @method('PUT')
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Which plan has which feature</h2></div><div class="card-body">
 <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Feature</th>@foreach ($plans as $p)<th class="text-center">{{ $p->name }}</th>@endforeach</tr></thead><tbody>
 @foreach ($features as $f)
  <tr><td>{{ $f->name }}<div class="small text-body-secondary">{{ $f->description }}</div></td>
  @foreach ($plans as $p)<td class="text-center"><input class="form-check-input" type="checkbox" name="matrix[{{ $p->id }}][]" value="{{ $f->id }}" @checked(in_array($f->id, $on[$p->id] ?? [])) aria-label="{{ $f->name }} on {{ $p->name }}"></td>@endforeach</tr>
 @endforeach</tbody></table></div>
</div></div>
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Pause a feature for everyone</h2></div><div class="card-body">
 <p class="text-body-secondary">A paused feature is hidden or shows your message. Nothing is deleted and payments keep being processed.</p>
 @foreach ($features as $f)
  <div class="row g-2 align-items-end mb-3"><div class="col-md-3"><strong>{{ $f->name }}</strong></div>
   <div class="col-md-2"><select class="form-select" name="status[{{ $f->id }}]" aria-label="Status of {{ $f->name }}">@foreach (['active'=>'Active','paused'=>'Paused','retired'=>'Retired'] as $v=>$l)<option value="{{ $v }}" @selected($f->status===$v)>{{ $l }}</option>@endforeach</select></div>
   <div class="col-md-5"><input class="form-control" name="message[{{ $f->id }}]" value="{{ $f->pause_message }}" placeholder="Message people see" aria-label="Message"></div>
   <div class="col-md-2"><input class="form-control" type="date" name="resume[{{ $f->id }}]" value="{{ $f->resume_at?->format('Y-m-d') }}" aria-label="Resume on"></div></div>
 @endforeach
</div></div>
<button class="btn btn-primary" type="submit">Save changes</button>
</form>
@endsection
