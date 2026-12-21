<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm {{ request()->routeIs('app.studio') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.studio') }}"><x-icon name="sparkles" /> Create</a>
    <a class="btn btn-sm {{ request()->routeIs('app.creations') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.creations') }}"><x-icon name="layers" /> Creations</a>
    <a class="btn btn-sm {{ request()->routeIs('app.assets') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.assets') }}"><x-icon name="image" /> Assets</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('app.studio.recorder') }}"><x-icon name="monitor" /> Demo recorder</a>
</div>
