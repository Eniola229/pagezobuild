<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Models\Site;
use Illuminate\Http\Request;

/** The seller's review moderation: nothing shows publicly until approved here. */
class ReviewController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        return view('app.sites.reviews.index', [
            'site' => $site,
            'reviews' => $site->hasMany(ProductReview::class)->with('product')->latest()->paginate(30),
        ]);
    }

    public function status(Request $request, Site $site, ProductReview $review)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $review);

        $data = $request->validate(['status' => ['required', 'in:pending,published,rejected']]);
        $review->forceFill(['status' => $data['status']])->save();

        return back()->with('status', 'Review '.($data['status'] === 'published' ? 'published' : $data['status']).'.');
    }

    public function destroy(Request $request, Site $site, ProductReview $review)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $review);
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}
