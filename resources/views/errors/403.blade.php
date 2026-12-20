@extends('layouts.auth')
@section('title', 'Forbidden')
@section('content')<p class="mb-0">You do not have access to this page.</p>
<p>{{ $exception->getMessage() ?: 'No message' }}</p>@endsection
