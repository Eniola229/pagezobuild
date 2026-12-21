<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\DiscountCode;
use App\Models\Site;
use App\Services\Sites\SellerKeys;
use App\Services\Sites\ShippingRates;
use Illuminate\Http\Request;

/** Store settings: delivery zones, discount codes, payment connection, WhatsApp, assistant switch. */
class StoreSetupController extends Controller
{
    use OwnsSite;

    /** The payment and store settings page (shops and donation sites both connect their payment accounts here). */
    public function edit(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requiresPayments($site);

        return view('app.sites.store.setup', ['site' => $site->load('deliveryZones', 'discountCodes')]);
    }

    private function requiresPayments(Site $site): void
    {
        // Every site type that takes money: shops, courses, bookings and donations.
        abort_unless($site->hasBackend(), 404);
        $this->requires($site, \App\Models\Site::BACKEND_TYPES[$site->site_type]);
    }

    public function save(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requiresPayments($site);

        $data = $request->validate([
            'currency' => ['required', 'in:NGN,USD,GHS,KES,ZAR,GBP,EUR,CAD'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'paystack_secret' => ['nullable', 'string', 'max:200'],
            'flutterwave_secret' => ['nullable', 'string', 'max:200'],
            'stripe_secret' => ['nullable', 'string', 'max:200'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:200'],
            'bachs_secret' => ['nullable', 'string', 'max:200'],
            'bachs_webhook_secret' => ['nullable', 'string', 'max:200'],
            'paypal_client_id' => ['nullable', 'string', 'max:200'],
            'paypal_secret' => ['nullable', 'string', 'max:200'],
            'paypal_webhook_id' => ['nullable', 'string', 'max:200'],
            'monnify_api_key' => ['nullable', 'string', 'max:200'],
            'monnify_secret' => ['nullable', 'string', 'max:200'],
            'monnify_contract' => ['nullable', 'string', 'max:200'],
            'bachs_sandbox' => ['boolean'], 'paypal_sandbox' => ['boolean'], 'monnify_sandbox' => ['boolean'],
            'clear_bachs' => ['boolean'], 'clear_paypal' => ['boolean'], 'clear_moniepoint' => ['boolean'],
            'pay_provider' => ['nullable', 'in:paystack,flutterwave,stripe,bachs,paypal,moniepoint'],
            'dhl_api_key' => ['nullable', 'string', 'max:200'],
            'dhl_api_secret' => ['nullable', 'string', 'max:200'],
            'dhl_account' => ['nullable', 'string', 'max:200'],
            'fedex_client_id' => ['nullable', 'string', 'max:200'],
            'fedex_client_secret' => ['nullable', 'string', 'max:200'],
            'fedex_account' => ['nullable', 'string', 'max:200'],
            'dhl_sandbox' => ['boolean'], 'fedex_sandbox' => ['boolean'], 'clear_dhl' => ['boolean'], 'clear_fedex' => ['boolean'],
            'origin_country' => ['nullable', 'string', 'size:2'], 'origin_city' => ['nullable', 'string', 'max:120'], 'origin_postcode' => ['nullable', 'string', 'max:20'],
            'clear_stripe' => ['boolean'],
            'clear_paystack' => ['boolean'],
            'clear_flutterwave' => ['boolean'],
            'assistant_enabled' => ['boolean'],
            'bank_details' => ['nullable', 'string', 'max:1000'],
            'shipbubble_key' => ['nullable', 'string', 'max:200'],
            'clear_shipbubble' => ['boolean'],
            'pickup_name' => ['nullable', 'string', 'max:190'],
            'pickup_email' => ['nullable', 'email', 'max:190'],
            'pickup_phone' => ['nullable', 'string', 'max:40'],
            'pickup_address' => ['nullable', 'string', 'max:500'],
            'pickup_category_id' => ['nullable', 'string', 'max:20'],
            'package_weight_kg' => ['nullable', 'numeric', 'min:0.01', 'max:1000'],
            'package_length_cm' => ['nullable', 'integer', 'min:1', 'max:300'],
            'package_width_cm' => ['nullable', 'integer', 'min:1', 'max:300'],
            'package_height_cm' => ['nullable', 'integer', 'min:1', 'max:300'],
        ]);

        $settings = $site->settings ?? [];
        $settings['currency'] = $data['currency'];
        $settings['whatsapp_number'] = preg_replace('/\D+/', '', (string) ($data['whatsapp_number'] ?? '')) ?: null;
        $settings['bank_details'] = ($data['bank_details'] ?? '') ?: null;
        $settings['assistant_enabled'] = (bool) ($data['assistant_enabled'] ?? false);
        $settings['pickup_name'] = ($data['pickup_name'] ?? '') ?: null;
        $settings['pickup_email'] = ($data['pickup_email'] ?? '') ?: null;
        $settings['pickup_phone'] = preg_replace('/\D+/', '', (string) ($data['pickup_phone'] ?? '')) ?: null;
        $settings['pickup_category_id'] = ($data['pickup_category_id'] ?? '') ?: null;
        $settings['package_weight_kg'] = $data['package_weight_kg'] ?? null;
        $settings['package_length_cm'] = $data['package_length_cm'] ?? null;
        $settings['package_width_cm'] = $data['package_width_cm'] ?? null;
        $settings['package_height_cm'] = $data['package_height_cm'] ?? null;
        $settings['pay_provider'] = $data['pay_provider'] ?? null;
        $settings['origin_country'] = isset($data['origin_country']) && $data['origin_country'] !== '' ? strtoupper($data['origin_country']) : null;
        $settings['origin_city'] = $data['origin_city'] ?? null;
        $settings['origin_postcode'] = $data['origin_postcode'] ?? null;
        $site->forceFill(['settings' => $settings])->save();

        if ($data['clear_stripe'] ?? false) {
            SellerKeys::set($site, 'stripe_secret', null);
            SellerKeys::set($site, 'stripe_webhook_secret', null);
        } else {
            if (($data['stripe_secret'] ?? '') !== '') {
                SellerKeys::set($site, 'stripe_secret', $data['stripe_secret']);
            }
            if (($data['stripe_webhook_secret'] ?? '') !== '') {
                SellerKeys::set($site, 'stripe_webhook_secret', $data['stripe_webhook_secret']);
            }
        }

        $groups = [
            'bachs' => ['bachs_secret', 'bachs_webhook_secret'],
            'paypal' => ['paypal_client_id', 'paypal_secret', 'paypal_webhook_id'],
            'moniepoint' => ['monnify_api_key', 'monnify_secret', 'monnify_contract'],
        ];
        $groups += [
            'dhl' => ['dhl_api_key', 'dhl_api_secret', 'dhl_account'],
            'fedex' => ['fedex_client_id', 'fedex_client_secret', 'fedex_account'],
        ];
        foreach ($groups as $group => $keys) {
            if (in_array($group, ['dhl', 'fedex'], true)) {
                if ($data['clear_'.$group] ?? false) {
                    foreach ($keys as $k) {
                        SellerKeys::set($site, $k, null);
                    }
                    SellerKeys::set($site, $group.'_sandbox', null);

                    continue;
                }
                foreach ($keys as $k) {
                    if (($data[$k] ?? '') !== '') {
                        SellerKeys::set($site, $k, $data[$k]);
                    }
                }
                SellerKeys::set($site, $group.'_sandbox', $request->boolean($group.'_sandbox') ? '1' : null);

                continue;
            }
            if ($data['clear_'.$group] ?? false) {
                foreach ($keys as $k) {
                    SellerKeys::set($site, $k, null);
                }
                SellerKeys::set($site, ($group === 'moniepoint' ? 'monnify' : $group).'_sandbox', null);

                continue;
            }
            foreach ($keys as $k) {
                if (($data[$k] ?? '') !== '') {
                    SellerKeys::set($site, $k, $data[$k]);
                }
            }
            if (SellerKeys::connected($site) && in_array($group, SellerKeys::connected($site), true) || collect($keys)->contains(fn ($k) => ($data[$k] ?? '') !== '')) {
                SellerKeys::set($site, ($group === 'moniepoint' ? 'monnify' : $group).'_sandbox', $request->boolean(($group === 'moniepoint' ? 'monnify' : $group).'_sandbox') ? '1' : null);
            }
        }

        if ($data['clear_paystack'] ?? false) {
            SellerKeys::set($site, 'paystack_secret', null);
        } elseif (($data['paystack_secret'] ?? '') !== '') {
            SellerKeys::set($site, 'paystack_secret', $data['paystack_secret']);
        }

        if ($data['clear_flutterwave'] ?? false) {
            SellerKeys::set($site, 'flutterwave_secret', null);
        } elseif (($data['flutterwave_secret'] ?? '') !== '') {
            SellerKeys::set($site, 'flutterwave_secret', $data['flutterwave_secret']);
        }

        if ($data['clear_shipbubble'] ?? false) {
            SellerKeys::set($site, 'shipbubble_key', null);
        } elseif (($data['shipbubble_key'] ?? '') !== '') {
            SellerKeys::set($site, 'shipbubble_key', $data['shipbubble_key']);
        }

        // A typed pickup address is verified with Shipbubble once here; its
        // address_code is what courier rates are quoted against.
        if (trim((string) ($data['pickup_address'] ?? '')) !== '') {
            try {
                $a = (new ShippingRates)->validateAddress($site, [
                    'name' => $data['pickup_name'] ?: $site->name,
                    'email' => $data['pickup_email'] ?: ($site->user?->email ?? ''),
                    'phone' => $settings['pickup_phone'] ?? '',
                    'address' => $data['pickup_address'],
                ]);
                $settings['pickup_address'] = $data['pickup_address'];
                $settings['pickup_address_code'] = (string) $a['address_code'];
                $settings['pickup_formatted_address'] = (string) ($a['formatted_address'] ?? '');
                $site->forceFill(['settings' => $settings])->save();
            } catch (\RuntimeException $e) {
                return back()->with('error', 'Shipping pickup address: '.$e->getMessage())->withInput();
            }
        }

        return back()->with('status', 'Store settings saved.'.($settings['assistant_enabled'] ? ' The AI chat widget is live on your site.' : ''));
    }

    public function storeZone(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'fee' => ['required', 'numeric', 'min:0', 'max:999999']]);
        $site->deliveryZones()->create(['name' => $data['name'], 'fee_minor' => (int) round($data['fee'] * 100), 'sort_order' => $site->deliveryZones()->count()]);

        return back()->with('status', 'Delivery area added.');
    }

    public function destroyZone(Request $request, Site $site, DeliveryZone $zone)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $zone);
        $zone->delete();

        return back()->with('status', 'Delivery area removed.');
    }

    public function storeDiscount(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, $site->supports('courses') ? 'courses' : 'store');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'kind' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        if ($data['kind'] === 'percent' && $data['value'] > 100) {
            return back()->with('error', 'A percentage discount cannot be more than 100.');
        }

        DiscountCode::updateOrCreate(
            ['site_id' => $site->id, 'code' => strtoupper(trim($data['code']))],
            [
                'kind' => $data['kind'],
                'value' => $data['kind'] === 'percent' ? (int) $data['value'] : (int) round($data['value'] * 100),
                'max_uses' => $data['max_uses'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'active' => true,
            ]
        );

        return back()->with('status', 'Discount code saved.');
    }

    public function destroyDiscount(Request $request, Site $site, DiscountCode $discount)
    {
        $this->own($request, $site);
        $this->requires($site, $site->supports('courses') ? 'courses' : 'store');
        $this->belongs($site, $discount);
        $discount->delete();

        return back()->with('status', 'Discount code removed.');
    }
}
