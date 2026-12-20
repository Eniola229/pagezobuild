@extends('mail.layouts.base')

@section('title', $post->title)

@section('content')
  @if ($intro)
    <p style="margin:0 0 20px;font-size:15px;color:#0F172A">{!! nl2br(e($intro)) !!}</p>
  @endif

  <h1 style="margin:0 0 6px;font-size:20px;line-height:1.3;font-weight:bold;color:#0F172A">
    {{ $post->title }}
  </h1>

  @if ($post->author)
    <p style="margin:0 0 16px;font-size:13px;color:#6B7280">{{ $post->author }}</p>
  @endif

  @if ($format === 'full')
    @foreach ($paragraphs as $paragraph)
      <p style="margin:0 0 12px;font-size:15px;color:#0F172A">{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
  @else
    <p style="margin:0 0 12px;font-size:15px;color:#0F172A">
      {{ $post->excerpt ?: \Illuminate\Support\Str::limit($post->body, 300) }}
    </p>
  @endif

  @include('mail.partials.button', [
    'url'   => $postUrl,
    'label' => $format === 'full' ? 'Read online' : 'Read the full post',
  ])
@endsection

@section('footer')
  {{ \App\Support\Brand::name() }}<br>
  You're receiving this because you opted in to our mails.
  <a href="{{ $unsubscribeUrl }}" style="color:#6B7280;text-decoration:underline">Unsubscribe</a>
@endsection