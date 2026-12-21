<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5"><x-icon name="globe" /> Custom domains</h2>
        @if ($domainsEnabled)
            <p class="small text-body-secondary">Use your own address, like <strong>www.myshop.com</strong>. {{ $site->domains->count() }} of {{ $domainQuota }} on your plan.</p>

            @foreach ($site->domains as $d)
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <strong class="text-break">{{ $d->host }}</strong>
                        @if ($d->status === 'active')
                            <span class="badge bg-success">{{ $d->ssl_state === 'active' ? 'Live' : 'Live, padlock coming' }}</span>
                        @else
                            <span class="badge bg-warning text-dark">Waiting for you</span>
                        @endif
                    </div>

                    @if ($d->isPending())
                        @php $records = app(\App\Services\Domains\DomainManager::class)->instructions($d); @endphp
                        @if ($records)
                            <ol class="small mt-3 mb-2 ps-3">
                                <li class="mb-2">Sign in to the company where you bought your domain (GoDaddy, Namecheap, Whogohost, Cloudflare and so on).</li>
                                <li class="mb-2">Open <strong>DNS settings</strong> (also called DNS records or Zone editor).</li>
                                <li class="mb-2">Add each record below, then save. If an old record already uses the same name (other than TXT or MX), delete it first.
                                    <div class="table-responsive mt-1">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead><tr><th>Type</th><th>Name (or Host)</th><th>Value (or Target)</th></tr></thead>
                                            <tbody>
                                                @foreach ($records as $rec)
                                                    <tr><td><code>{{ $rec['type'] ?? '' }}</code></td><td><code class="user-select-all">{{ $rec['name'] ?? '' }}</code></td><td><code class="user-select-all text-break">{{ $rec['value'] ?? '' }}</code></td></tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-body-secondary mt-1">Using Cloudflare? Set the cloud to <strong>DNS only</strong> (grey).</div>
                                    @if (collect($records)->contains('type', 'ALIAS'))
                                        <div class="text-body-secondary mt-1">No <strong>ALIAS</strong> or <strong>ANAME</strong> type? On Cloudflare choose CNAME with the same name and value. Elsewhere, remove this domain and add <strong>www.{{ $d->host }}</strong> instead.</div>
                                    @endif
                                </li>
                                <li>Come back here and press <strong>Check now</strong>. It usually takes a few minutes, sometimes a few hours.</li>
                            </ol>
                        @else
                            <p class="small mt-3 mb-2">Your DNS records are not ready yet. Press <strong>Check now</strong> to get them.</p>
                        @endif
                        @if ($d->last_error)
                            <p class="small text-danger">Last check: {{ $d->last_error }}</p>
                        @endif
                        <form method="POST" action="{{ route('app.sites.domains.check', [$site, $d]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary" type="submit">Check now</button></form>
                    @endif

                    <form method="POST" action="{{ route('app.sites.domains.destroy', [$site, $d]) }}" class="d-inline" onsubmit="return confirm('Remove {{ $d->host }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove</button></form>
                </div>
            @endforeach

            <form method="POST" action="{{ route('app.sites.domains.store', $site) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-8"><input class="form-control" type="text" name="host" maxlength="190" placeholder="www.myshop.com or myshop.com" required></div>
                <div class="col-4"><button class="btn btn-outline-primary w-100" type="submit">Add domain</button></div>
                <div class="col-12 form-text">You must already own the domain. Type it, press Add domain, then follow the steps.</div>
            </form>
        @else
            <p class="small text-body-secondary mb-0">Custom domains are not on your plan. Upgrade to connect your own domain.</p>
        @endif
    </div>
</div>
