<?php
namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MarketController extends Controller
{
    private function catalog(): array
    {
        return ['categories' => DB::table('categories')->orderBy('name')->get(),
            'areas' => DB::table('areas')->orderBy('name')->get()];
    }

    private function listings()
    {
        return DB::table('listings as l')->join('categories as c', 'c.id', '=', 'l.category_id')
            ->join('areas as a', 'a.id', '=', 'l.area_id')->select('l.*', 'c.name as category', 'a.name as area')
            ->addSelect(['image' => DB::table('listing_images')->select('path')
                ->whereColumn('listing_id', 'l.id')->orderBy('id')->limit(1)]);
    }

    public function index(Request $r)
    {
        Listing::expire();
        $filters = $r->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|integer',
            'area' => 'nullable|integer', 'max' => 'nullable|integer|min:0', 'sort' => 'nullable|in:new,cheap,high']);
        $q = $this->listings()->where('l.status', 'live')
            ->when($r->filled('category'), fn ($b) => $b->where('l.category_id', $filters['category']))
            ->when($r->filled('area'), fn ($b) => $b->where('l.area_id', $filters['area']))
            ->when($r->filled('max'), fn ($b) => $b->where('l.price', '<=', $filters['max']));
        if ($r->filled('q')) {
            $term = '%'.Str::lower(Str::ascii($filters['q'], 'vi')).'%';
            $q->where('l.search_title', 'like', $term);
        }
        match ($r->input('sort')) {
            'cheap' => $q->orderBy('l.price'),
            'high' => $q->orderByDesc('l.price'),
            default => $q->orderByDesc('l.created_at'),
        };
        $items = $q->orderByDesc('l.id')->paginate(12)->withQueryString();
        return ($r->expectsJson() || $r->is('api/*')) ? response()->json($items) : view('market', [
            'items' => $items,
            'savedIds' => $r->user() && !$r->user()->admin && !$r->user()->locked
                ? DB::table('listing_favorites')->where('user_id', $r->user()->id)
                    ->whereIn('listing_id', $items->pluck('id'))->pluck('listing_id')->all()
                : [],
            ...$this->catalog(),
        ]);
    }

    public function show(Request $r, int $id)
    {
        Listing::expire();
        $item = $this->listings()->where('l.id', $id)->first();
        abort_unless($item && (in_array($item->status, ['live', 'held', 'sold'], true)
            || $r->user()?->id === $item->user_id || $r->user()?->admin), 404);
        $images = DB::table('listing_images')->where('listing_id', $id)->pluck('path');
        return ($r->expectsJson() || $r->is('api/*')) ? response()->json(['item' => $item, 'images' => $images])
            : view('listing', [
                'item' => $item,
                'images' => $images,
                'saved' => $r->user() && !$r->user()->admin && !$r->user()->locked
                    && DB::table('listing_favorites')->where('user_id', $r->user()->id)
                        ->where('listing_id', $id)->exists(),
            ]);
    }

    public function mine(Request $r)
    {
        Listing::expire();
        $items = $this->listings()->where('l.user_id', $r->user()->id)->latest('l.id')->paginate(12);
        return view('market', ['items' => $items, 'mine' => true]);
    }

    public function form(Request $r, ?int $id = null)
    {
        $item = $id ? DB::table('listings')->when(!$r->user()->admin, fn ($q) => $q->where('user_id', $r->user()->id))->find($id) : null;
        abort_if($id && !$item, 404);
        return view('post', ['item' => $item, ...$this->catalog()]);
    }

    public function save(Request $r, ?int $id = null)
    {
        $data = $r->validate([
            'title' => 'required|string|max:100', 'description' => 'required|string|max:2000',
            'condition' => 'required|in:Mới,Như mới,Đã dùng', 'price' => 'required|integer|min:0|max:999999999',
            'category_id' => 'required|exists:categories,id', 'area_id' => 'required|exists:areas,id',
            'images' => 'nullable|array|max:4', 'images.*' => 'file|image|mimes:jpeg,png,webp|max:1024',
        ]);
        unset($data['images']);
        $paths = [];
        try {
            foreach ($r->file('images', []) as $image) {
                $path = $image->store('listings', 'public');
                abort_unless($path, 500);
                $paths[] = $path;
            }
            [$id, $old] = DB::transaction(function () use ($r, $id, $data, $paths) {
                $record = [...$data, 'search_title' => Str::lower(Str::ascii($data['title'], 'vi')),
                    'status' => 'pending', 'reason' => null, 'expires_at' => null, 'updated_at' => now()];
                $old = [];
                if ($id) {
                    $item = DB::table('listings')->lockForUpdate()->find($id);
                    abort_unless($item && ($item->user_id === $r->user()->id || $r->user()->admin), 403);
                    abort_unless(in_array($item->status, ['pending', 'live', 'rejected', 'expired'], true), 409);
                    DB::table('listings')->where('id', $id)->update($record);
                    if ($paths) {
                        $old = DB::table('listing_images')->where('listing_id', $id)->pluck('path')->all();
                        DB::table('listing_images')->where('listing_id', $id)->delete();
                    }
                } else {
                    $id = DB::table('listings')->insertGetId([...$record, 'user_id' => $r->user()->id, 'created_at' => now()]);
                }
                foreach ($paths as $path) {
                    DB::table('listing_images')->insert(['listing_id' => $id, 'path' => $path]);
                }
                return [$id, $old];
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($paths);
            throw $error;
        }
        Storage::disk('public')->delete($old);
        return redirect()->route('listing.show', $id)->with('notice', 'Đã gửi tin chờ duyệt.');
    }

    public function renew(Request $r, int $id)
    {
        Listing::expire();
        abort_unless(DB::table('listings')->where('id', $id)->where('user_id', $r->user()->id)
            ->where('status', 'expired')->update(['status' => 'pending', 'expires_at' => null, 'updated_at' => now()]), 409);
        return back()->with('notice', 'Đã gửi tin gia hạn để duyệt lại.');
    }

    public function report(Request $r, int $id)
    {
        $data = $r->validate(['reason' => 'required|string|max:500']);
        $item = DB::table('listings')->find($id);
        abort_unless($item && $item->status === 'live' && $item->user_id !== $r->user()->id, 403);
        DB::table('reports')->insertOrIgnore(['listing_id' => $id, 'user_id' => $r->user()->id, ...$data]);
        return back()->with('notice', 'Đã ghi nhận báo cáo của bạn.');
    }

    public function profile(int $id)
    {
        $person = DB::table('users')->select('id', 'name')->find($id);
        abort_unless($person, 404);
        $reviews = DB::table('reviews as v')->join('purchase_requests as p', 'p.id', '=', 'v.purchase_request_id')
            ->join('listings as l', 'l.id', '=', 'p.listing_id')->where('l.user_id', $id)->select('v.*')->paginate(12);
        return view('profile', compact('person', 'reviews'));
    }
}
