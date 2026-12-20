<?php

namespace App\Services\Sites;

use App\Models\CourseEnrollment;
use Illuminate\Support\Str;

/** Course completion certificates, generated with dompdf in the site's colours. */
class CertificateService
{
    public static function pdf(CourseEnrollment $enrollment): \Symfony\Component\HttpFoundation\Response
    {
        if (! InvoiceService::available()) {
            abort(503, 'PDF support is not installed. Run: composer require barryvdh/laravel-dompdf');
        }

        $site = $enrollment->course->site;
        $accent = $site->theme['color_accent'] ?? '#ff6b5b';
        $heading = $site->theme['color_heading'] ?? '#0f172a';

        $html = view('pdf.certificate', [
            'site' => $site, 'enrollment' => $enrollment,
            'student' => $enrollment->customer?->name ?? 'Student',
            'course' => $enrollment->course?->title ?? '',
            'number' => $enrollment->certificate_number ?: ('CERT-'.strtoupper(Str::substr($enrollment->id, 0, 8))),
            'date' => ($enrollment->completed_at ?? now())->format('j F Y'),
            'accent' => $accent, 'heading' => $heading,
        ])->render();

        return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->download('certificate-'.Str::kebab($enrollment->course->title ?? 'course').'.pdf');
    }
}
