<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Sites\SitePublisher;
use Illuminate\Http\Request;

/** Admin > Websites: every customer site, with pause and delete. */
class WebsiteAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('websites.view');

        $q = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $sites = Site::query()->with('user')->withCount('pages')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('slug', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when(in_array($status, ['draft', 'published', 'suspended'], true), fn ($w) => $w->where('admin_status', $status === 'suspended' ? 'suspended' : 'active')->when($status !== 'suspended', fn ($y) => $y->where('status', $status)))
            ->orderByDesc('updated_at')->paginate(30)->withQueryString();

        return view('admin.websites.index', ['sites' => $sites, 'q' => $q, 'status' => $status]);
    }

    public function suspend(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->authorize('websites.suspend');

        $publisher->suspend($site);
        AuditLogger::log('site.admin_suspended', $site, ['status' => 'active'], ['status' => 'suspended']);

        return back()->with('status', $site->name.' is offline for its owner.');
    }

    public function resume(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->authorize('websites.suspend');

        $publisher->resume($site);
        AuditLogger::log('site.admin_resumed', $site, ['status' => 'suspended'], ['status' => 'active']);

        return back()->with('status', $site->name.' is back online.');
    }

    public function destroy(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->authorize('websites.delete');

        $data = $request->validate(['confirm_slug' => ['required', 'string']]);

        if ($data['confirm_slug'] !== $site->slug) {
            return back()->with('error', 'Type the site address exactly to confirm the delete.');
        }

        $name = $site->name;
        $publisher->unpublish($site);
        $site->pages()->delete();
        $site->domains->each->delete();
        $site->delete();

        AuditLogger::log('site.admin_deleted', null, [], ['name' => $name]);

        return redirect()->route('admin.websites.index')->with('status', $name.' was deleted.');
    }
}
