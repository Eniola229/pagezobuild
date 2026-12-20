<?php

namespace App\Services;

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\Setting;
use App\Models\User;
use App\Support\Brand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Legal
{
    public const SIGNUP_DOCS = ['terms-of-service', 'privacy-policy', 'acceptable-use-policy'];

    /** Fills {{company_name}} and friends. Edited in Admin > Settings. */
    public static function render(LegalDocumentVersion $version): string
    {
        $company = Setting::get('legal.company_name') ?: Brand::name();
        $address = Setting::get('legal.address') ?: 'the address shown on our Contact page';
        $email = Setting::get('legal.contact_email') ?: (Brand::supportEmail() ?: 'the contact form on our website');
        $law = Setting::get('legal.governing_law') ?: 'the laws that apply where '.$company.' is registered';

        return strtr($version->body, [
            '{{company_name}}' => e($company),
            '{{company_address}}' => e($address),
            '{{contact_email}}' => e($email),
            '{{governing_law}}' => e($law),
            '{{site_name}}' => e(Brand::name()),
            '{{effective_date}}' => e(($version->published_at ?? now())->format('j F Y')),
        ]);
    }

    public static function current(string $slug): ?array
    {
        $doc = LegalDocument::where('slug', $slug)->first();
        $version = $doc && $doc->current_version_id ? LegalDocumentVersion::find($doc->current_version_id) : null;

        return $version ? ['doc' => $doc, 'version' => $version, 'html' => self::render($version)] : null;
    }

    /** Records that this person accepted the current version of each document. */
    public static function accept(User $user, array $slugs, ?string $ip): void
    {
        foreach (LegalDocument::whereIn('slug', $slugs)->whereNotNull('current_version_id')->get() as $doc) {
            DB::table('legal_acceptances')->insert([
                'id' => (string) Str::uuid(), 'user_id' => $user->id, 'version_id' => $doc->current_version_id, 'ip' => $ip, 'accepted_at' => now(),
            ]);
        }
    }

    /** Only simple formatting tags survive. */
    public static function clean(string $html): string
    {
        return strip_tags($html, '<h2><h3><p><ul><ol><li><strong><em><a><br><table><thead><tbody><tr><th><td>');
    }
}
