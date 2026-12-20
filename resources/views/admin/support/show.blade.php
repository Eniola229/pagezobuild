@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $chat->subject)
@section('heading', $chat->subject)
@push('scripts')<script src="{{ asset('js/support-admin.js') }}" defer></script>@endpush
@section('content')
<div class="mb-3"><a href="{{ route('admin.support.index') }}" class="small"><x-icon name="arrow-left" class="me-1" /> All conversations</a></div>
<div class="row g-3">
  <div class="col-12 col-xl-8">
    <div class="card"><div class="card-body">
      <div id="pz-admin-chat"
           data-poll="{{ route('admin.support.poll', $chat) }}" data-send="{{ route('admin.support.send', $chat) }}"
           data-presign="{{ route('admin.support.attachments.presign', $chat) }}" data-complete="{{ route('admin.support.attachments.complete', $chat) }}"
           data-csrf="{{ csrf_token() }}" data-cursor="{{ $cursor }}" data-closed="{{ $chat->isClosed() ? 1 : 0 }}"
           data-messages="{{ json_encode($messages) }}">
        <div class="pz-adm-banner alert alert-warning py-2" id="adm-other" @if (! $otherAgent) hidden @endif><x-icon name="user-check" class="me-1" /><span>{{ $otherAgent }}</span> is replying to this chat.</div>
        <div class="pz-adm-msgs" id="adm-msgs" role="log" aria-live="polite"></div>
        @if ($chat->isClosed())
          <div class="alert alert-secondary mt-3 mb-0">
            This chat is closed{{ $chat->merged_into_id ? ' (merged into another chat)' : '' }}.
            @can('support.close')
              @if (! $chat->merged_into_id)
                <form class="d-inline" method="POST" action="{{ route('admin.support.reopen', $chat) }}">
                  @csrf
                  <button class="btn btn-sm btn-outline-secondary ms-2" type="submit">Reopen</button>
                </form>
              @endif
            @endcan
          </div>
        @else
          @can('support.reply')
          <form id="adm-form" class="mt-3">
            <div class="d-flex gap-2 mb-2">
              <select class="form-select form-select-sm w-auto" id="adm-canned" aria-label="Canned replies">
                <option value="">Insert a canned reply</option>
                @foreach ($canned as $cr)
                  <option value="{{ $cr->body }}">{{ $cr->title }}</option>
                @endforeach
              </select>
              <div class="form-check ms-auto align-self-center mb-0">
                <input class="form-check-input" type="checkbox" id="adm-note">
                <label class="form-check-label" for="adm-note">Internal note (customer cannot see it)</label>
              </div>
            </div>
            <textarea class="form-control" id="adm-text" rows="3" maxlength="5000" placeholder="Write a reply..." aria-label="Reply"></textarea>
            <div id="adm-files" class="d-flex flex-wrap gap-2 mt-2"></div>
            <div class="small text-danger mt-1" id="adm-err" hidden></div>
            <div class="d-flex gap-2 mt-2">
              <label class="btn btn-outline-secondary btn-sm mb-0">
                <x-icon name="paperclip" class="me-1" /> Attach
                <input type="file" id="adm-file" hidden multiple accept="image/*,video/mp4,video/webm,application/pdf,application/zip,text/plain">
              </label>
              <button class="btn btn-primary btn-sm ms-auto" type="submit" id="adm-send">
                <x-icon name="send" class="me-1" /> Send
              </button>
            </div>
          </form>
          @endcan
        @endif
      </div>
    </div></div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="card"><div class="card-body">
      <h2 class="h5">Customer</h2>
      @if ($chat->user)
        <p class="mb-1"><a href="{{ route('admin.customers.show', $chat->user) }}">{{ $chat->user->name }}</a></p>
        <p class="small text-body-secondary mb-1">{{ $chat->user->email }}</p>
        <p class="small mb-1">Plan: <strong>{{ $plan?->plan?->name ?? 'None' }}</strong>
          @if ($plan)
            <span class="text-body-secondary">({{ $plan->label() }})</span>
          @endif
        </p>
        @if ($chat->site)
          <p class="small mb-0">Related website: {{ $chat->site->name }}</p>
        @endif
      @else
        <p class="text-body-secondary mb-0">This customer account was deleted.</p>
      @endif
      @if ($chat->rating)
        <hr>
        <p class="mb-1">Rating: <strong>{{ $chat->rating }} / 5</strong></p>
        @if ($chat->rating_comment)
          <p class="small mb-0">"{{ $chat->rating_comment }}"</p>
        @endif
      @endif
    </div></div>

    @can('support.reply')
    <div class="card"><div class="card-body">
      <h2 class="h5">Handling</h2>
      <p class="small mb-2">Handled by: <strong>{{ $chat->assignedAdmin?->name ?? 'Unassigned' }}</strong></p>
      <div class="d-flex gap-2 mb-3">
        <button class="btn btn-sm btn-outline-secondary" data-adm-post="{{ route('admin.support.join', $chat) }}">Join chat</button>
        @if ($chat->assigned_admin_id === auth('admin')->id())
          <button class="btn btn-sm btn-outline-secondary" data-adm-post="{{ route('admin.support.leave', $chat) }}">Leave chat</button>
        @endif
        @can('support.close')
          @if (! $chat->isClosed())
            <form method="POST" action="{{ route('admin.support.close', $chat) }}" class="ms-auto">
              @csrf
              <button class="btn btn-sm btn-outline-danger" type="submit">Close chat</button>
            </form>
          @endif
        @endcan
      </div>

      @can('support.close')
        @if (! $chat->merged_into_id && $mergeTargets->count())
          <form method="POST" action="{{ route('admin.support.merge', $chat) }}" class="mb-3" onsubmit="return confirm('Move every message of this chat into the chat you picked and close this one?')">
            @csrf
            <label class="form-label small mb-1" for="merge-target">Same issue as another chat from this customer?</label>
            <div class="input-group input-group-sm">
              <select id="merge-target" name="target_id" class="form-select" required>
                <option value="">Merge into...</option>
                @foreach ($mergeTargets as $t)
                  <option value="{{ $t->id }}">{{ \Illuminate\Support\Str::limit($t->subject, 40) }} ({{ $t->status }})</option>
                @endforeach
              </select>
              <button class="btn btn-outline-secondary" type="submit">Merge</button>
            </div>
          </form>
        @endif
      @endcan

      @can('support.assign')
        <form method="POST" action="{{ route('admin.support.assign', $chat) }}" class="mb-3">
          @csrf
          <label class="form-label" for="tr-to">Transfer to</label>
          <select class="form-select mb-2" id="tr-to" name="admin_id" required>
            @foreach ($admins as $a)
              <option value="{{ $a->id }}" @selected($chat->assigned_admin_id === $a->id)>{{ $a->name }}</option>
            @endforeach
          </select>
          <input class="form-control mb-2" name="note" maxlength="1000" placeholder="Note for the next agent (private)" aria-label="Transfer note">
          <button class="btn btn-sm btn-outline-secondary" type="submit">Transfer</button>
        </form>
      @endcan

      <form method="POST" action="{{ route('admin.support.update', $chat) }}">
        @csrf
        <label class="form-label" for="u-pr">Priority</label>
        <select class="form-select mb-2" id="u-pr" name="priority">
          @foreach (\App\Models\SupportChat::PRIORITIES as $p)
            <option value="{{ $p }}" @selected($chat->priority === $p)>{{ ucfirst($p) }}</option>
          @endforeach
        </select>
        <label class="form-label" for="u-cat">Category</label>
        <select class="form-select mb-2" id="u-cat" name="category">
          @foreach (\App\Models\SupportChat::CATEGORIES as $k => $l)
            <option value="{{ $k }}" @selected($chat->category === $k)>{{ $l }}</option>
          @endforeach
        </select>
        <label class="form-label" for="u-tags">Tags</label>
        <input class="form-control mb-2" id="u-tags" name="tags" value="{{ implode(', ', $chat->tags ?? []) }}" placeholder="refund, bug, domain">
        <button class="btn btn-sm btn-primary" type="submit">Save details</button>
      </form>
    </div></div>

    <div class="card"><div class="card-body">
      <h2 class="h5">Canned replies</h2>
      @foreach ($canned as $cr)
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
          <div>
            <strong class="small">{{ $cr->title }}</strong>
            <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit($cr->body, 80) }}</div>
          </div>
          <form method="POST" action="{{ route('admin.support.canned.destroy', $cr) }}">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-secondary" aria-label="Remove {{ $cr->title }}"><x-icon name="trash-2" /></button>
          </form>
        </div>
      @endforeach
      <form method="POST" action="{{ route('admin.support.canned.store') }}" class="mt-2">
        @csrf
        <input class="form-control mb-2" name="title" maxlength="80" placeholder="Title" required aria-label="Canned reply title">
        <textarea class="form-control mb-2" name="body" rows="3" maxlength="3000" placeholder="Reply text" required aria-label="Canned reply text"></textarea>
        <button class="btn btn-sm btn-outline-secondary" type="submit">Add canned reply</button>
      </form>
    </div></div>
    @endcan
  </div>
</div>
<style>
.pz-adm-msgs{display:flex;flex-direction:column;gap:12px;max-height:60vh;overflow:auto;padding:4px}
.pz-adm-m{max-width:85%;padding:10px 12px;border-radius:12px;background:var(--bs-tertiary-bg);color:var(--bs-body-color)}
.pz-adm-m.agent{align-self:flex-end;background:var(--bs-primary-bg-subtle)}
.pz-adm-m.note{align-self:stretch;max-width:100%;background:var(--bs-warning-bg-subtle);border:1px dashed var(--bs-warning-border-subtle)}
.pz-adm-m.event{align-self:center;background:transparent;color:var(--bs-secondary-color);font-size:.85rem;padding:2px}
.pz-adm-m .who{font-size:.8rem;color:var(--bs-secondary-color);margin-bottom:2px}
.pz-adm-m img{max-width:240px;border-radius:8px;display:block;margin-top:6px}
.pz-adm-m pre{white-space:pre-wrap;font-family:inherit;margin:0;color:inherit}
</style>
@endsection