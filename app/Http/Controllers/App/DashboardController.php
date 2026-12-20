<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Course;
use App\Models\Site;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\StudioItem;
use App\Services\Ai\CreditLedger;
use Illuminate\Http\Request;

/** The home of the user dashboard: a quick count of what the person has built. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $sites = Site::where('user_id', $user->id)->withCount('pages')->orderByDesc('created_at')->get();
        $siteIds = $sites->pluck('id');

        $published = $sites->filter(fn (Site $s) => $s->isPublished())->count();

        $studio = StudioItem::where('user_id', $user->id)->where('status', 'done');
        $studioTotal = (clone $studio)->count();

        return view('app.dashboard', [
            'sites' => $sites,
            'stats' => [
                'sites' => $sites->count(),
                'published' => $published,
                'drafts' => $sites->count() - $published,
                'pages' => (int) $sites->sum('pages_count'),
            ],
            'studio' => [
                'total' => $studioTotal,
                'videos' => (clone $studio)->where('output_kind', 'video')->count(),
                'flyers' => (clone $studio)->where('output_kind', 'image')->count(),
                'copy' => (clone $studio)->where('output_kind', 'text')->count(),
            ],
            'business' => [
                'products' => $siteIds->isEmpty() ? 0 : StoreProduct::whereIn('site_id', $siteIds)->count(),
                'courses' => $siteIds->isEmpty() ? 0 : Course::whereIn('site_id', $siteIds)->count(),
                'services' => $siteIds->isEmpty() ? 0 : BookingService::whereIn('site_id', $siteIds)->count(),
                'orders' => $siteIds->isEmpty() ? 0 : StoreOrder::whereIn('site_id', $siteIds)->whereIn('status', ['paid', 'fulfilled'])->count(),
                'bookings' => $siteIds->isEmpty() ? 0 : Booking::whereIn('site_id', $siteIds)->count(),
            ],
            'credits' => CreditLedger::summary($user),
        ]);
    }
}
