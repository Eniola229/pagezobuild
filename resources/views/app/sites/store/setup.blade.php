@extends('layouts.dashboard', ['area' => 'app'])
@section('title', ($site->supports('store') ? 'Store settings: ' : 'Payment settings: ').$site->name)
@section('heading', $site->supports('store') ? 'Store settings' : 'Payment settings')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
    @if ($site->supports('store'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.products', $site) }}">Shop</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.orders', $site) }}">Orders</a>
    @elseif ($site->supports('donations'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.donations', $site) }}">Donations</a>
    @elseif ($site->supports('courses'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.courses', $site) }}">Courses / Digital products</a>
    @endif
</div>

<form method="POST" action="{{ route('app.sites.store-setup', $site) }}">
    @csrf
    @method('PUT')
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Currency and WhatsApp</h2>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <div class="mb-3"><label class="form-label" for="f-cur">Shop currency</label>
                        <select id="f-cur" class="form-select" name="currency">
                            @foreach (['NGN', 'USD', 'GHS', 'KES', 'ZAR', 'GBP', 'EUR', 'CAD'] as $c)
                                <option value="{{ $c }}" @selected(\App\Support\SiteMoney::siteCurrency($site) === $c)>{{ $c }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Product prices stay as typed; this is how they display and charge.</div>
                    </div>
                </div>
                <div class="col-12 col-md-4"><x-field name="whatsapp_number" label="WhatsApp number (optional, digits only)" :value="$site->setting('whatsapp_number')" hint="Optional. Add it only if you want customers to order on WhatsApp, e.g. 2348012345678." /></div>
                <div class="col-12 col-md-4">
                    <label class="form-label d-block">Bank details shown at checkout (optional)</label>
                    <textarea class="form-control" name="bank_details" rows="2" maxlength="1000" placeholder="Account name, number, bank">{{ $site->setting('bank_details') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Get paid online (your own account)</h2>
            <p class="text-body-secondary small">Paste your keys from Paystack, Flutterwave, Stripe, Bachs.io, PayPal or Moniepoint (you can connect several). It is encrypted before it touches the database and buyers pay straight into YOUR account. Keys are never shown again in full.</p>
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="f-ps">Paystack secret key (sk_test_ / sk_live_)</label>
                    <input id="f-ps" class="form-control" type="password" name="paystack_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'paystack_secret') ?: 'not connected' }}">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_paystack" value="1" id="f-ps-clear"><label class="form-check-label small" for="f-ps-clear">Remove saved Paystack key</label></div>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="f-fw">Flutterwave secret key</label>
                    <input id="f-fw" class="form-control" type="password" name="flutterwave_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'flutterwave_secret') ?: 'not connected' }}">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_flutterwave" value="1" id="f-fw-clear"><label class="form-check-label small" for="f-fw-clear">Remove saved Flutterwave key</label></div>
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end"><span class="badge {{ \App\Services\Sites\SellerKeys::provider($site) ? 'bg-success' : 'bg-secondary' }}">{{ \App\Services\Sites\SellerKeys::provider($site) ? 'Connected: '.\App\Services\Sites\SellerKeys::provider($site) : 'Online payments off' }}</span></div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-st">Stripe secret key (sk_test_ / sk_live_)</label>
                    <input id="f-st" class="form-control" type="password" name="stripe_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'stripe_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-stw">Stripe webhook signing secret (whsec_)</label>
                    <input id="f-stw" class="form-control" type="password" name="stripe_webhook_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'stripe_webhook_secret') ?: 'not set' }}">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_stripe" value="1" id="f-st-clear"><label class="form-check-label small" for="f-st-clear">Remove saved Stripe keys</label></div>
                </div>
            </div>
            <h3 class="h6 mt-4">Bachs.io</h3>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-bs">Bachs secret API key</label>
                    <input id="f-bs" class="form-control" type="password" name="bachs_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'bachs_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-bsw">Bachs webhook signing secret</label>
                    <input id="f-bsw" class="form-control" type="password" name="bachs_webhook_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'bachs_webhook_secret') ?: 'not set' }}">
                </div>
                <div class="col-12 col-md-6 d-flex flex-column justify-content-end">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="bachs_sandbox" value="1" id="f-bachs_sandbox" @checked(\App\Services\Sites\SellerKeys::get($site, 'bachs_sandbox'))><label class="form-check-label small" for="f-bachs_sandbox">Use the Bachs sandbox (test mode)</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="clear_bachs" value="1" id="f-clear_bachs"><label class="form-check-label small" for="f-clear_bachs">Remove saved keys</label></div>
                </div>
            </div>
            <h3 class="h6 mt-4">PayPal</h3>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-ppc">PayPal client ID</label>
                    <input id="f-ppc" class="form-control" type="password" name="paypal_client_id" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'paypal_client_id') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-pps">PayPal secret</label>
                    <input id="f-pps" class="form-control" type="password" name="paypal_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'paypal_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-ppw">PayPal webhook ID (for the payment webhook)</label>
                    <input id="f-ppw" class="form-control" type="password" name="paypal_webhook_id" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'paypal_webhook_id') ?: 'not set' }}">
                </div>
                <div class="col-12 col-md-6 d-flex flex-column justify-content-end">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="paypal_sandbox" value="1" id="f-paypal_sandbox" @checked(\App\Services\Sites\SellerKeys::get($site, 'paypal_sandbox'))><label class="form-check-label small" for="f-paypal_sandbox">Use the PayPal sandbox (test mode)</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="clear_paypal" value="1" id="f-clear_paypal"><label class="form-check-label small" for="f-clear_paypal">Remove saved keys</label></div>
                </div>
            </div>
            <h3 class="h6 mt-4">Moniepoint (Monnify collections)</h3>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-mk">API key</label>
                    <input id="f-mk" class="form-control" type="password" name="monnify_api_key" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'monnify_api_key') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-ms">Secret key</label>
                    <input id="f-ms" class="form-control" type="password" name="monnify_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'monnify_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="f-mc">Contract code</label>
                    <input id="f-mc" class="form-control" type="password" name="monnify_contract" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'monnify_contract') ?: 'not set' }}">
                </div>
                <div class="col-12 col-md-6 d-flex flex-column justify-content-end">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="monnify_sandbox" value="1" id="f-monnify_sandbox" @checked(\App\Services\Sites\SellerKeys::get($site, 'monnify_sandbox'))><label class="form-check-label small" for="f-monnify_sandbox">Use the Moniepoint sandbox (test mode)</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="clear_moniepoint" value="1" id="f-clear_moniepoint"><label class="form-check-label small" for="f-clear_moniepoint">Remove saved keys</label></div>
                </div>
            </div>
            @php($conn = \App\Services\Sites\SellerKeys::connected($site))
            @if (count($conn) > 1)
            <div class="mt-4" style="max-width:360px">
                <label class="form-label" for="f-pp">Which one should buyers use?</label>
                <select id="f-pp" class="form-select" name="pay_provider">
                    @foreach ($conn as $c)<option value="{{ $c }}" @selected(\App\Services\Sites\SellerKeys::provider($site) === $c)>{{ ucfirst($c) }}</option>@endforeach
                </select>
            </div>
            @endif
            <div class="form-text mt-2">Also add your webhook URL in the provider dashboard: <code>{{ config('pagezo.scheme') }}://{{ $site->slug }}.{{ config('pagezo.primary_domain') }}/_pz/pay/webhook/paystack</code> (and <code>/flutterwave</code>, <code>/stripe</code> with the event checkout.session.completed, <code>/bachs</code> with the event checkout.completed, <code>/paypal</code> with PAYMENT.CAPTURE.COMPLETED, <code>/moniepoint</code> with the successful transaction event). If you connect more than one, choose which one buyers use below the keys.</div>
        </div>
    </div>

    @if ($site->supports('store'))
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">International carriers: DHL Express and FedEx (optional)</h2>
            <p class="text-body-secondary small">Use your own DHL Express (MyDHL API) and/or FedEx account. Buyers type country, city and postcode and see live prices from your account. Set where you ship from first. Prices come back in your carrier account's currency, so keep it the same as your shop currency. Package size and weight use the values in the shipping section below.</p>
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-3"><label class="form-label" for="f-oc">Ship-from country (2 letters)</label><input id="f-oc" class="form-control" name="origin_country" maxlength="2" value="{{ old('origin_country', $site->setting('origin_country')) }}" placeholder="US"></div>
                <div class="col-12 col-md-5"><label class="form-label" for="f-ocity">Ship-from city</label><input id="f-ocity" class="form-control" name="origin_city" value="{{ old('origin_city', $site->setting('origin_city')) }}"></div>
                <div class="col-12 col-md-4"><label class="form-label" for="f-opc">Ship-from postcode</label><input id="f-opc" class="form-control" name="origin_postcode" value="{{ old('origin_postcode', $site->setting('origin_postcode')) }}"></div>
            </div>
            <h3 class="h6">DHL Express</h3>
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-dk">MyDHL API key</label>
                    <input id="f-dk" class="form-control" type="password" name="dhl_api_key" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'dhl_api_key') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-ds">MyDHL API secret</label>
                    <input id="f-ds" class="form-control" type="password" name="dhl_api_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'dhl_api_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-da">DHL account number</label>
                    <input id="f-da" class="form-control" type="password" name="dhl_account" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'dhl_account') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="dhl_sandbox" value="1" id="f-dhl_sandbox" @checked(\App\Services\Sites\SellerKeys::get($site, 'dhl_sandbox'))><label class="form-check-label small" for="f-dhl_sandbox">Use the DHL test server</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="clear_dhl" value="1" id="f-clear_dhl"><label class="form-check-label small" for="f-clear_dhl">Remove saved keys</label></div></div>
            </div>
            <h3 class="h6">FedEx</h3>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-fi">FedEx API key (client ID)</label>
                    <input id="f-fi" class="form-control" type="password" name="fedex_client_id" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'fedex_client_id') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-fs">FedEx secret key</label>
                    <input id="f-fs" class="form-control" type="password" name="fedex_client_secret" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'fedex_client_secret') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-fa">FedEx account number</label>
                    <input id="f-fa" class="form-control" type="password" name="fedex_account" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'fedex_account') ?: 'not connected' }}">
                </div>
                <div class="col-12 col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="fedex_sandbox" value="1" id="f-fedex_sandbox" @checked(\App\Services\Sites\SellerKeys::get($site, 'fedex_sandbox'))><label class="form-check-label small" for="f-fedex_sandbox">Use the FedEx sandbox</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="clear_fedex" value="1" id="f-clear_fedex"><label class="form-check-label small" for="f-clear_fedex">Remove saved keys</label></div></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Carrier shipping (Shipbubble — optional)</h2>
            <p class="text-body-secondary small">Connect your own Shipbubble API key and buyers see real courier prices at checkout after typing their address. Your flat delivery areas below always stay as the fallback. Get a key at shipbubble.com (test keys start with <code>sb_sandbox</code>, live with <code>sb_prod</code>).</p>
            @php($sbCats = \App\Services\Sites\SellerKeys::get($site, 'shipbubble_key') ? app(\App\Services\Sites\ShippingRates::class)->categories($site) : [])
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="f-sb">Shipbubble API key</label>
                    <input id="f-sb" class="form-control" type="password" name="shipbubble_key" autocomplete="new-password" placeholder="{{ \App\Services\Sites\SellerKeys::mask($site, 'shipbubble_key') ?: 'not connected' }}">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_shipbubble" value="1" id="f-sb-clear"><label class="form-check-label small" for="f-sb-clear">Remove saved Shipbubble key</label></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="f-pc">Package category (mostly ship)</label>
                    @if ($sbCats)
                        <select id="f-pc" class="form-select" name="pickup_category_id">
                            <option value="">Choose...</option>
                            @foreach ($sbCats as $c)<option value="{{ $c['category_id'] ?? '' }}" @selected((string) $site->setting('pickup_category_id') === (string) ($c['category_id'] ?? ''))>{{ $c['category'] ?? 'Category' }}</option>@endforeach
                        </select>
                    @else
                        <input id="f-pc" class="form-control" name="pickup_category_id" value="{{ $site->setting('pickup_category_id') }}" placeholder="Save your key first, then reload">
                    @endif
                </div>
                <div class="col-6 col-md-2"><label class="form-label" for="f-pw">Parcel weight (kg)</label><input id="f-pw" class="form-control" type="number" step="0.01" min="0.01" name="package_weight_kg" value="{{ $site->setting('package_weight_kg') }}" placeholder="0.5"></div>
                <div class="col-4 col-md-1"><label class="form-label" for="f-pl">L cm</label><input id="f-pl" class="form-control" type="number" min="1" name="package_length_cm" value="{{ $site->setting('package_length_cm') }}" placeholder="20"></div>
                <div class="col-4 col-md-1"><label class="form-label" for="f-pwd">W cm</label><input id="f-pwd" class="form-control" type="number" min="1" name="package_width_cm" value="{{ $site->setting('package_width_cm') }}" placeholder="20"></div>
                <div class="col-4 col-md-1"><label class="form-label" for="f-ph">H cm</label><input id="f-ph" class="form-control" type="number" min="1" name="package_height_cm" value="{{ $site->setting('package_height_cm') }}" placeholder="15"></div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-12 col-md-3"><label class="form-label" for="f-pn">Pickup contact name</label><input id="f-pn" class="form-control" name="pickup_name" maxlength="190" value="{{ $site->setting('pickup_name') }}"></div>
                <div class="col-12 col-md-3"><label class="form-label" for="f-pp">Pickup phone</label><input id="f-pp" class="form-control" name="pickup_phone" maxlength="40" value="{{ $site->setting('pickup_phone') }}"></div>
                <div class="col-12 col-md-6"><label class="form-label" for="f-pa">Pickup address (verified with Shipbubble when you save)</label><input id="f-pa" class="form-control" name="pickup_address" maxlength="500" value="{{ $site->setting('pickup_address') }}" placeholder="e.g. 15 Babatunde Jose St, Victoria Island, Lagos, Nigeria"></div>
                @if ($site->setting('pickup_address_code'))<div class="col-12"><span class="badge bg-success">Pickup verified: {{ $site->setting('pickup_formatted_address') }}</span></div>@endif
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5"><x-icon name="sparkles" /> AI storefront assistant</h2>
            @if (\App\Support\Feature::enabled('storefront_ai_chat', auth('web')->user()))
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="assistant_enabled" value="1" id="f-assist" @checked($site->setting('assistant_enabled'))>
                    <label class="form-check-label" for="f-assist">Show the AI chat widget on my published site (answers from my products and services)</label>
                </div>
                <div class="form-text">Uses your storefront chat messages ({{ \App\Services\Ai\CreditLedger::state(auth('web')->user(), 'storefront_chat_messages_month')['remaining'] }} left this month). Fails over to "message us directly" when out of credits.</div>
            @else
                <p class="text-body-secondary small mb-0">The AI storefront assistant is not on your plan yet.</p>
            @endif
        </div>
    </div>
    @endif


    <button class="btn btn-primary mb-3" type="submit">{{ $site->supports('store') ? 'Save store settings' : 'Save payment settings' }}</button>
</form>

@include('app.sites.email._card')

@if ($site->supports('store'))
<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Delivery areas and fees</h2>
        <table class="table table-sm align-middle">
            <thead><tr><th>Area</th><th>Fee</th><th></th></tr></thead>
            <tbody>
            @forelse ($site->deliveryZones as $z)
                <tr><td>{{ $z->name }}</td><td>{{ \App\Support\SiteMoney::format($z->fee_minor, \App\Support\SiteMoney::siteCurrency($site)) }}</td>
                    <td><form method="POST" action="{{ route('app.sites.zones.destroy', [$site, $z]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form></td></tr>
            @empty
                <tr><td colspan="3" class="text-body-secondary">No delivery areas yet. Digital-only shops do not need them.</td></tr>
            @endforelse
            </tbody>
        </table>
        <form method="POST" action="{{ route('app.sites.zones.store', $site) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-6 col-md-4"><input class="form-control" name="name" maxlength="120" placeholder="Area name, e.g. Ibadan city" required></div>
            <div class="col-4 col-md-3"><input class="form-control" type="number" step="0.01" name="fee" placeholder="Fee" required></div>
            <div class="col-2 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Add</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Discount codes</h2>
        <table class="table table-sm align-middle">
            <thead><tr><th>Code</th><th>Discount</th><th>Used</th><th>Ends</th><th></th></tr></thead>
            <tbody>
            @forelse ($site->discountCodes as $d)
                <tr><td><strong>{{ $d->code }}</strong></td>
                    <td>{{ $d->kind === 'percent' ? $d->value.'%' : \App\Support\SiteMoney::format($d->value, \App\Support\SiteMoney::siteCurrency($site)) }}</td>
                    <td>{{ $d->uses }}@if($d->max_uses)/{{ $d->max_uses }}@endif</td>
                    <td>{{ $d->expires_at?->format('d M Y') ?? '-' }}</td>
                    <td><form method="POST" action="{{ route('app.sites.discounts.destroy', [$site, $d]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form></td></tr>
            @empty
                <tr><td colspan="5" class="text-body-secondary">No discount codes yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <form method="POST" action="{{ route('app.sites.discounts.store', $site) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-6 col-md-2"><input class="form-control" name="code" maxlength="60" placeholder="CODE" required></div>
            <div class="col-6 col-md-2"><select class="form-select" name="kind"><option value="percent">Percent</option><option value="fixed">Fixed amount</option></select></div>
            <div class="col-4 col-md-2"><input class="form-control" type="number" step="0.01" name="value" placeholder="Value" required></div>
            <div class="col-4 col-md-2"><input class="form-control" type="number" name="max_uses" placeholder="Max uses"></div>
            <div class="col-4 col-md-2"><input class="form-control" type="date" name="expires_at"></div>
            <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Save code</button></div>
        </form>
    </div>
</div>
@endif
@endsection
