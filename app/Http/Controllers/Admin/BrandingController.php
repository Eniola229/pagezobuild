<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\R2Storage;
use Illuminate\Http\Request;

class BrandingController extends Controller
{
    public function edit(R2Storage $r2)
    {
        $this->authorize('branding.manage');

        return view('admin.branding.edit', ['r2' => $r2->configured(), 'slots' => config('media_slots.brand')]);
    }

    public function update(Request $request)
    {
        $this->authorize('branding.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'], 'tagline' => ['nullable', 'string', 'max:160'],
            'support_email' => ['nullable', 'email', 'max:190'], 'footer_text' => ['nullable', 'string', 'max:300'],
            'socials' => ['array'], 'socials.*' => ['nullable', 'url', 'max:300'],
            'banner_text' => ['nullable', 'string', 'max:200'], 'banner_link' => ['nullable', 'url', 'max:300'], 'banner_ends_at' => ['nullable', 'date'],
        ]);

        foreach (['name', 'tagline', 'support_email', 'footer_text', 'banner_text', 'banner_link', 'banner_ends_at'] as $k) {
            Setting::set('brand.'.$k, $data[$k] ?? null);
        }
        Setting::set('brand.socials', array_filter($data['socials'] ?? []));
        Setting::set('brand.banner_on', $request->boolean('banner_on'));

        AuditLogger::log('branding.changed', null, [], ['name' => $data['name']]);

        return back()->with('status', 'Branding saved.');
    }
}
