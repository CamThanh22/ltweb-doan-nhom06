<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        Listing::expire();
        $items = DB::table('listing_favorites as f')
            ->join('listings as l', 'l.id', '=', 'f.listing_id')
            ->where('f.user_id', $request->user()->id)
            ->whereIn('l.status', ['live', 'held', 'sold', 'expired'])
            ->orderByDesc('f.created_at')->orderByDesc('f.listing_id')
            ->paginate(12, ['l.id', 'l.title', 'l.price', 'l.status']);

        return view('favorites', compact('items'));
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        Listing::expire();
        DB::transaction(function () use ($request, $id) {
            $listing = DB::table('listings')->lockForUpdate()->find($id);
            abort_unless($listing && in_array($listing->status, ['live', 'held', 'sold'], true), 404);

            DB::table('listing_favorites')->insertOrIgnore([
                'user_id' => $request->user()->id,
                'listing_id' => $id,
            ]);
        });

        return back()->with('notice', 'Đã lưu tin vào mục Yêu thích.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        DB::table('listing_favorites')->where('user_id', $request->user()->id)
            ->where('listing_id', $id)->delete();

        return back()->with('notice', 'Đã bỏ lưu tin.');
    }
}
