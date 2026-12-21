<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Email provider</h2>
        <p class="small text-body-secondary">Send order, booking, course and newsletter emails from your own account. Verify your sending domain with the provider first. For Mailchimp, use a Mailchimp Transactional (Mandrill) key, not the marketing key.</p>
        <form method="POST" action="{{ route('app.sites.email.save', $site) }}" class="row g-3">
            @csrf @method('PUT')
            <div class="col-md-4"><label class="form-label">Provider</label>
                <select class="form-select" name="email_provider">
                    @foreach (\App\Services\Sites\SellerMailer::PROVIDERS as $key => $label)
                        <option value="{{ $key }}" @selected(old('email_provider', $site->setting('email_provider')) === $key)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-4"><label class="form-label">API key</label><input class="form-control" type="password" name="email_api_key" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'email_api_key') ?? 'Paste your key' }}"></div>
            <div class="col-md-4"><label class="form-label">From email</label><input class="form-control" type="email" name="email_from" value="{{ old('email_from', $site->setting('email_from')) }}" placeholder="hello@yourdomain.com" required></div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Save email settings</button>
                @if (\App\Services\Sites\SellerMailer::connected($site))
                    <button class="btn btn-outline-danger" type="submit" name="disconnect" value="1">Disconnect</button>
                @endif
            </div>
        </form>
        @if (\App\Services\Sites\SellerMailer::connected($site))
            <form method="POST" action="{{ route('app.sites.email.test', $site) }}" class="mt-2">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Send me a test email</button></form>
        @endif
    </div>
</div>
