<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CartController extends Controller
{
    private function key(Request $request): string
    {
        return 'carts.'.$request->user()->id;
    }

    public function index(Request $request): View
    {
        $ids = $request->session()->get($this->key($request), []);
        $items = DB::table('listings')
            ->whereIn('id', $ids)
            ->where('user_id', '<>', $request->user()->id)
            ->whereIn('status', ['live', 'held', 'sold', 'expired'])
            ->get(['id', 'title', 'price', 'status', 'expires_at'])
            ->keyBy('id');

        return view('cart', compact('ids', 'items'));
    }

    public function add(Request $request, int $id): RedirectResponse
    {
        $available = DB::table('listings')->where('id', $id)
            ->where('user_id', '<>', $request->user()->id)
            ->where('status', 'live')->where('expires_at', '>', now())->exists();

        if (!$available) {
            return back()->withErrors(['cart' => 'Món này hiện không thể thêm vào giỏ.']);
        }

        $key = $this->key($request);
        $ids = $request->session()->get($key, []);
        if (!in_array($id, $ids, true)) {
            $request->session()->put($key, [...$ids, $id]);
        }

        return back()->with('notice', 'Món đồ đã có trong giỏ.');
    }

    public function remove(Request $request, int $id): RedirectResponse
    {
        $key = $this->key($request);
        $ids = $request->session()->get($key, []);
        $request->session()->put($key, array_values(array_filter($ids, fn (int $itemId) => $itemId !== $id)));

        return redirect()->route('cart.index')->with('notice', 'Đã bỏ món khỏi giỏ.');
    }
}
