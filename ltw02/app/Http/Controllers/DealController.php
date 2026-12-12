<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class DealController extends Controller
{
    private function deals(int $user)
    {
        return DB::table('purchase_requests as p')->join('listings as l', 'l.id', '=', 'p.listing_id')
            ->join('users as u', 'u.id', '=', 'p.buyer_id')
            ->where(fn ($q) => $q->where('p.buyer_id', $user)->orWhere('l.user_id', $user))
            ->select('p.*', 'l.title', 'l.status as listing_status', 'l.user_id as seller_id', 'u.name as buyer')
            ->addSelect(['unread' => DB::table('messages')->selectRaw('count(*)')
                ->whereColumn('purchase_request_id', 'p.id')->where('user_id', '<>', $user)->whereNull('read_at')]);
    }

    public function index(Request $r)
    {
        return view('deals', ['deals' => $this->deals($r->user()->id)->latest('p.id')->paginate(12)]);
    }

    public function start(Request $r, int $id)
    {
        $user = $r->user()->id;
        $deal = DB::transaction(function () use ($id, $user) {
            $item = DB::table('listings')->lockForUpdate()->find($id);
            abort_unless($item, 404);
            abort_if($item->user_id === $user, 403);
            abort_unless($item->status === 'live' && $item->expires_at > now()->toDateTimeString(), 409);
            $existing = DB::table('purchase_requests')->where('listing_id', $id)->where('buyer_id', $user)->value('id');
            if ($existing) {
                return $existing;
            }
            $deal = DB::table('purchase_requests')->insertGetId([
                'listing_id' => $id, 'buyer_id' => $user, 'status' => 'pending',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('messages')->insert(['purchase_request_id' => $deal, 'user_id' => $user,
                'body' => $item->price ? 'Mình muốn mua món này.' : 'Mình muốn xin nhận món này.']);
            return $deal;
        });
        return $r->expectsJson() ? response()->json(['id' => $deal], 200) : redirect()->route('deal.show', $deal);
    }

    private function deal(Request $r, int $id)
    {
        $deal = $this->deals($r->user()->id)->where('p.id', $id)->first();
        abort_unless($deal, 404);
        return $deal;
    }

    public function show(Request $r, int $id)
    {
        $deal = $this->deal($r, $id);
        $after = $r->validate(['after' => 'nullable|integer|min:0'])['after'] ?? 0;
        $messages = DB::table('messages as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.purchase_request_id', $id)->where('m.id', '>', $after)->orderBy('m.id')
            ->get(['m.*', 'u.name']);
        DB::table('messages')->whereIn('id', $messages->pluck('id'))->where('user_id', '<>', $r->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);
        if ($r->expectsJson()) {
            return response()->json(['messages' => $messages]);
        }
        $reviewed = DB::table('reviews')->where('purchase_request_id', $id)->exists();
        return view('deal', compact('deal', 'messages', 'reviewed'));
    }

    public function change(Request $r, int $id, string $action)
    {
        $deal = $this->deal($r, $id);
        DB::transaction(function () use ($r, $id, $action, $deal) {
            $listing = DB::table('listings')->lockForUpdate()->find($deal->listing_id);
            $request = DB::table('purchase_requests')->lockForUpdate()->find($id);
            abort_unless($listing && $request, 404);
            $seller = $listing->user_id === $r->user()->id;
            $requests = DB::table('purchase_requests')->where('id', $id);
            $listings = DB::table('listings')->where('id', $listing->id);
            $active = in_array($listing->status, ['live', 'held'], true);
            switch ($action) {
                case 'accept':
                    abort_unless($seller, 403);
                    abort_unless($request->status === 'pending' && $listing->status === 'live'
                        && $listing->expires_at > now()->toDateTimeString(), 409);
                    $changed = $listings->where('status', 'live')->where('expires_at', '>', now())
                        ->update(['status' => 'held', 'updated_at' => now()]);
                    abort_unless($changed === 1, 409);
                    $requests->update(['status' => 'accepted', 'updated_at' => now()]);
                    DB::table('purchase_requests')->where('listing_id', $listing->id)->where('status', 'pending')
                        ->update(['status' => 'declined', 'updated_at' => now()]);
                    break;
                case 'message':
                    abort_unless($active && in_array($request->status, ['pending', 'accepted'], true), 409);
                    $data = $r->validate(['body' => 'required|string|max:500']);
                    DB::table('messages')->insert(['purchase_request_id' => $id, 'user_id' => $r->user()->id, ...$data]);
                    break;
                case 'meeting':
                    abort_unless($listing->status === 'held' && $request->status === 'accepted', 409);
                    $data = $r->validate(['meeting_at' => 'required|date|after:now', 'meeting_place' => 'required|string|max:120']);
                    $data['meeting_at'] = Carbon::parse($data['meeting_at'])->toDateTimeString();
                    $requests->update([...$data, 'updated_at' => now()]);
                    DB::table('messages')->insert(['purchase_request_id' => $id, 'user_id' => $r->user()->id,
                        'body' => 'Đã cập nhật lịch hẹn.']);
                    break;
                case 'complete':
                    abort_unless($seller, 403);
                    abort_unless($listing->status === 'held' && $request->status === 'accepted' && $request->meeting_at, 409);
                    $listings->update(['status' => 'sold', 'updated_at' => now()]);
                    $requests->update(['status' => 'done', 'updated_at' => now()]);
                    break;
                case 'review':
                    abort_unless(!$seller && $request->status === 'done', 403);
                    $data = $r->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:500']);
                    DB::table('reviews')->insertOrIgnore(['purchase_request_id' => $id, ...$data]);
                    break;
                default:
                    abort(404);
            }
        });
        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('notice', 'Đã lưu thay đổi.');
    }
}
