@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Email: '.$site->name)
@section('heading', 'Email')

@section('content')
<x-alerts />
<a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
@include('app.sites.email._card')
@endsection
