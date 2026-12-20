@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Legal documents')
@section('content')
<div class="alert alert-warning">These are starting points, not legal advice. Have a lawyer read them before launch. Company details are filled in from Admin, Settings.</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Document</th><th>Live version</th><th>Accepted by</th><th></th></tr></thead><tbody>
@foreach ($docs as $d)
 @php $vs = $versions[$d->id] ?? collect(); $live = $vs->firstWhere('id', $d->current_version_id); @endphp
 <tr><td>{{ $d->title }}<div class="small text-body-secondary"><a href="{{ route('legal', $d->slug) }}" target="_blank" rel="noopener">View public page</a></div></td><td>{{ $live ? 'Version '.$live->version.' ('.$live->published_at?->format('j M Y').')' : 'None' }}{{ $vs->where('status','draft')->count() ? ' + '.$vs->where('status','draft')->count().' draft' : '' }}</td><td>{{ $live ? ($accepted[$live->id] ?? 0) : 0 }}</td>
 <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.legal.edit', $d) }}">{{ auth('admin')->user()->can('legal.edit') ? 'Edit' : 'View' }}</a></td></tr>
@endforeach</tbody></table></div></div></div>
@endsection
