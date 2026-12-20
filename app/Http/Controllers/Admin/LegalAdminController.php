<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Services\AuditLogger;
use App\Services\Legal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LegalAdminController extends Controller
{
    public function index()
    {
        $this->authorize('legal.view');

        return view('admin.legal.index', [
            'docs' => LegalDocument::orderBy('sort_order')->get(),
            'versions' => LegalDocumentVersion::orderByDesc('version')->get()->groupBy('document_id'),
            'accepted' => DB::table('legal_acceptances')->selectRaw('version_id, count(*) c')->groupBy('version_id')->pluck('c', 'version_id'),
        ]);
    }

    public function edit(LegalDocument $document)
    {
        $this->authorize('legal.view');
        $latest = LegalDocumentVersion::where('document_id', $document->id)->orderByDesc('version')->first();

        return view('admin.legal.edit', ['doc' => $document, 'latest' => $latest, 'versions' => LegalDocumentVersion::where('document_id', $document->id)->orderByDesc('version')->get()]);
    }

    public function store(Request $request, LegalDocument $document)
    {
        $this->authorize('legal.edit');
        $data = $request->validate(['body' => ['required', 'string', 'max:200000'], 'note' => ['nullable', 'string', 'max:250']]);

        $next = (int) LegalDocumentVersion::where('document_id', $document->id)->max('version') + 1;
        $version = LegalDocumentVersion::create([
            'document_id' => $document->id, 'version' => $next, 'body' => Legal::clean($data['body']), 'status' => 'draft',
            'created_by' => auth('admin')->id(), 'note' => $data['note'] ?? null,
        ]);

        AuditLogger::log('legal.draft_saved', $document, [], ['version' => $next]);

        return redirect()->route('admin.legal.edit', $document)->with('status', "Version {$version->version} saved as a draft. It is not live until you publish it.");
    }

    public function publish(LegalDocument $document, LegalDocumentVersion $version)
    {
        $this->authorize('legal.publish');
        abort_unless($version->document_id === $document->id, 404);

        $before = $document->current_version_id;
        $version->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $document->forceFill(['current_version_id' => $version->id])->save();
        AuditLogger::log('legal.published', $document, ['version_id' => $before], ['version_id' => $version->id]);

        return back()->with('status', "Version {$version->version} is now live.");
    }
}
