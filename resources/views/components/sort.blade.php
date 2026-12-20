@props(['col', 'label'])
@php $dir = request('sort') === $col && request('dir') === 'asc' ? 'desc' : 'asc'; @endphp
<a class="text-reset text-decoration-none" href="{{ request()->fullUrlWithQuery(['sort' => $col, 'dir' => $dir]) }}">{{ $label }}@if (request('sort') === $col) {{ request('dir') === 'asc' ? '▲' : '▼' }}@endif</a>
